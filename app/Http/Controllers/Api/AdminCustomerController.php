<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\LogsAdminActivity;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Support\AdminBootstrapper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCustomerController extends Controller
{
    use LogsAdminActivity;

    public function show(Customer $customer): JsonResponse
    {
        $customer->load(['orders' => fn ($q) => $q->with('items')->latest('created_at')]);

        return response()->json(['customer' => $customer]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'governorate' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:400'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
        ]);

        $customer = Customer::query()->create([
            'name' => trim($data['name']),
            'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
            'email' => ! empty($data['email']) ? strtolower(trim($data['email'])) : null,
            'governorate' => $data['governorate'] ?? 'Cairo',
            'city' => $data['city'] ?? null,
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
            'tags' => $data['tags'] ?? [],
            'is_registered' => false,
            'source' => 'manual',
            'orders_count' => 0,
            'total_spent' => 0,
        ]);

        $this->recordActivity($request, 'customer.created', "Added customer \"{$customer->name}\"", 'customer', $customer->id);

        return response()->json(['customer' => $customer], 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'governorate' => ['nullable', 'string', 'max:80'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:400'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
        ]);

        $customer->update($data);

        $this->recordActivity($request, 'customer.updated', "Updated CRM profile for \"{$customer->name}\"", 'customer', $customer->id);

        return response()->json([
            'customer' => $customer->fresh()->load(['orders' => fn ($q) => $q->with('items')->latest('created_at')]),
        ]);
    }

    public function destroy(Request $request, Customer $customer): JsonResponse
    {
        $name = $customer->name;
        $id = $customer->id;
        Order::query()->where('customer_id', $customer->id)->update(['customer_id' => null]);
        $customer->delete();

        $this->recordActivity($request, 'customer.deleted', "Deleted customer \"{$name}\"", 'customer', $id);

        return response()->json(['deleted' => true]);
    }

    public function syncFromOrders(Request $request): JsonResponse
    {
        $summary = AdminBootstrapper::syncCustomersFromOrders();

        $this->recordActivity(
            $request,
            'customer.synced',
            "Synced customers from orders (created: {$summary['created']}, updated: {$summary['updated']}, linked: {$summary['linked_orders']})",
            'customer',
            null,
            $summary,
        );

        return response()->json([
            'summary' => $summary,
            'customers' => Customer::query()->orderByDesc('total_spent')->orderByDesc('orders_count')->get(),
        ]);
    }

    /**
     * Import customers & historical orders from WordPress store_export.json or standard CSV file.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:15360'],
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $content = file_get_contents($file->getRealPath());

        if ($content === false || trim($content) === '') {
            return response()->json(['message' => 'Uploaded file is empty.'], 422);
        }

        if ($ext === 'json' || str_starts_with(ltrim($content), '{') || str_starts_with(ltrim($content), '[')) {
            $result = $this->importJsonPayload($content);
        } else {
            $result = $this->importCsvPayload($content);
        }

        if ($result['error']) {
            return response()->json(['message' => $result['error']], 422);
        }

        AdminBootstrapper::syncCustomersFromOrders();

        $this->recordActivity(
            $request,
            'customer.imported',
            "Imported {$result['customers']} customers and {$result['orders']} orders from {$file->getClientOriginalName()}",
            'customer',
            null,
            $result,
        );

        return response()->json([
            'imported_customers' => $result['customers'],
            'imported_orders' => $result['orders'],
            'customers' => Customer::query()->orderByDesc('total_spent')->orderByDesc('orders_count')->get(),
        ]);
    }

    /**
     * @return array{customers: int, orders: int, error: ?string}
     */
    private function importJsonPayload(string $content): array
    {
        $raw = json_decode($content, true);
        if (! is_array($raw)) {
            return ['customers' => 0, 'orders' => 0, 'error' => 'Invalid JSON file format.'];
        }

        $data = $raw['value'] ?? $raw;
        $wpCustomers = $data['customers'] ?? (array_is_list($data) ? $data : []);
        $wpOrders = $data['orders'] ?? [];

        $customerByKey = [];
        $customersCount = 0;

        foreach ($wpCustomers as $c) {
            if (! is_array($c)) {
                continue;
            }
            $name = trim((string) ($c['name'] ?? trim(($c['first_name'] ?? '').' '.($c['last_name'] ?? ''))));
            if ($name === '') {
                $name = 'Customer #'.($c['id'] ?? 'Imported');
            }
            $email = trim((string) ($c['email'] ?? ''));
            $phone = trim((string) ($c['phone'] ?? ($c['billing']['phone'] ?? '')));

            $lookup = ! empty($c['id'])
                ? ['wp_customer_id' => (int) $c['id']]
                : ($phone !== '' ? ['phone' => $phone] : ($email !== '' ? ['email' => strtolower($email)] : ['name' => $name]));

            $customer = Customer::query()->updateOrCreate(
                $lookup,
                [
                    'name' => $name,
                    'email' => $email !== '' ? strtolower($email) : null,
                    'phone' => $phone !== '' ? $phone : null,
                    'governorate' => $c['governorate'] ?? $c['state'] ?? null,
                    'city' => $c['city'] ?? null,
                    'address' => $c['address'] ?? ($c['billing']['address_1'] ?? null),
                    'is_registered' => ! empty($c['user_id']) || ! empty($c['is_registered']),
                    'source' => 'wordpress',
                    'orders_count' => (int) ($c['orders_count'] ?? 0),
                    'total_spent' => (float) ($c['total_spend'] ?? $c['total_spent'] ?? 0),
                    'last_order_at' => ! empty($c['date_last_order']) ? Carbon::parse($c['date_last_order']) : null,
                ]
            );

            if ($email !== '') {
                $customerByKey['email:'.strtolower($email)] = $customer;
            }
            if ($phone !== '') {
                $customerByKey['phone:'.$phone] = $customer;
            }
            if (! empty($c['user_id'])) {
                $customerByKey['user:'.$c['user_id']] = $customer;
            }
            $customerByKey['name:'.mb_strtolower($name)] = $customer;
            $customersCount++;
        }

        $productsByWpId = Product::query()->whereNotNull('wp_id')->get()->keyBy('wp_id');
        $ordersCount = 0;

        foreach ($wpOrders as $o) {
            if (! is_array($o) || empty($o['id'])) {
                continue;
            }

            $billing = $o['billing'] ?? [];
            $meta = $o['meta'] ?? [];
            $fullName = trim(($billing['first_name'] ?? '').' '.($billing['last_name'] ?? '')) ?: 'Guest Customer';
            $phone = trim((string) ($billing['phone'] ?? ''));
            $email = trim((string) ($billing['email'] ?? ''));
            $gov = trim((string) ($meta['city'] ?? $billing['state'] ?? $billing['city'] ?? 'Egypt')) ?: 'Egypt';
            $address = trim((string) ($billing['address_1'] ?? '')) ?: $gov;

            $customer = null;
            if (! empty($o['customer_id']) && isset($customerByKey['user:'.$o['customer_id']])) {
                $customer = $customerByKey['user:'.$o['customer_id']];
            } elseif ($email !== '' && isset($customerByKey['email:'.strtolower($email)])) {
                $customer = $customerByKey['email:'.strtolower($email)];
            } elseif ($phone !== '' && isset($customerByKey['phone:'.$phone])) {
                $customer = $customerByKey['phone:'.$phone];
            } elseif (isset($customerByKey['name:'.mb_strtolower($fullName)])) {
                $customer = $customerByKey['name:'.mb_strtolower($fullName)];
            }

            if (! $customer) {
                $customer = Customer::query()->create([
                    'name' => $fullName,
                    'email' => $email !== '' ? strtolower($email) : null,
                    'phone' => $phone !== '' ? $phone : null,
                    'governorate' => $gov,
                    'city' => $gov,
                    'address' => $address,
                    'is_registered' => ! empty($o['customer_id']),
                    'source' => 'wordpress',
                    'orders_count' => 0,
                    'total_spent' => 0,
                ]);
                if ($phone !== '') {
                    $customerByKey['phone:'.$phone] = $customer;
                }
                $customersCount++;
            } else {
                $patch = [];
                if (! $customer->phone && $phone !== '') {
                    $patch['phone'] = $phone;
                }
                if (! $customer->governorate && $gov !== '') {
                    $patch['governorate'] = $gov;
                }
                if (! $customer->address && $address !== '') {
                    $patch['address'] = $address;
                }
                if (! empty($patch)) {
                    $customer->update($patch);
                }
            }

            $status = match ($o['status'] ?? 'pending') {
                'completed' => 'delivered',
                'processing' => 'confirmed',
                'cancelled', 'refunded', 'failed' => 'cancelled',
                default => 'pending',
            };

            $orderDate = ! empty($o['date_created']) ? Carbon::parse($o['date_created']) : now();
            $orderNum = 'NS-'.($o['number'] ?? $o['id']);

            $order = Order::query()->updateOrCreate(
                ['wp_order_id' => $o['id']],
                [
                    'customer_id' => $customer->id,
                    'order_number' => $orderNum,
                    'customer_name' => $fullName,
                    'customer_phone' => $phone !== '' ? $phone : 'N/A',
                    'customer_email' => $email !== '' ? strtolower($email) : null,
                    'governorate' => $gov,
                    'city' => $gov,
                    'address' => $address,
                    'notes' => ! empty($o['customer_note']) ? $o['customer_note'] : null,
                    'payment_method' => 'cod',
                    'status' => $status,
                    'subtotal' => (float) ($o['subtotal'] ?? $o['total'] ?? 0),
                    'discount_amount' => (float) ($o['discount_total'] ?? 0),
                    'shipping_fee' => (float) ($o['shipping_total'] ?? 0),
                    'total' => (float) ($o['total'] ?? 0),
                    'coupon_code' => $o['coupon_lines'][0]['code'] ?? null,
                    'free_shaker_included' => ((float) ($o['total'] ?? 0)) >= 3500,
                    'created_at' => $orderDate,
                    'updated_at' => $orderDate,
                ]
            );

            $order->items()->delete();
            foreach ($o['line_items'] ?? [] as $li) {
                $matchedProd = $productsByWpId->get($li['product_id'] ?? null);
                $qty = max(1, (int) ($li['quantity'] ?? 1));
                $lineTotal = (float) ($li['total'] ?? $li['subtotal'] ?? 0);
                $unitPrice = (float) ($li['price'] ?? ($lineTotal / $qty));

                $order->items()->create([
                    'product_id' => $matchedProd?->id,
                    'product_name' => $li['name'] ?? 'Supplement',
                    'product_image' => $matchedProd?->display_image ?? '/images/brand/logo.png',
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal > 0 ? $lineTotal : round($unitPrice * $qty, 2),
                ]);
            }

            $ordersCount++;
        }

        return ['customers' => $customersCount, 'orders' => $ordersCount, 'error' => null];
    }

    /**
     * @return array{customers: int, orders: int, error: ?string}
     */
    private function importCsvPayload(string $content): array
    {
        $lines = preg_split("/\r\n|\n|\r/", trim($content));
        if (! $lines || count($lines) < 2) {
            return ['customers' => 0, 'orders' => 0, 'error' => 'CSV must contain a header row and at least one customer row.'];
        }

        $headerLine = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($headerLine));
        $imported = 0;

        for ($i = 1; $i < count($lines); $i++) {
            if (trim($lines[$i]) === '') {
                continue;
            }
            $row = str_getcsv($lines[$i]);
            $assoc = [];
            foreach ($headers as $idx => $key) {
                $assoc[$key] = trim((string) ($row[$idx] ?? ''));
            }

            $name = $assoc['name'] ?? $assoc['customer_name'] ?? trim(($assoc['first_name'] ?? '').' '.($assoc['last_name'] ?? ''));
            $phone = $assoc['phone'] ?? $assoc['customer_phone'] ?? $assoc['mobile'] ?? '';
            $email = $assoc['email'] ?? $assoc['customer_email'] ?? '';

            if ($name === '' && $phone === '' && $email === '') {
                continue;
            }

            $lookup = $phone !== ''
                ? ['phone' => $phone]
                : ($email !== '' ? ['email' => strtolower($email)] : ['name' => $name]);

            Customer::query()->updateOrCreate(
                $lookup,
                [
                    'name' => $name !== '' ? $name : ($phone ?: $email),
                    'email' => $email !== '' ? strtolower($email) : null,
                    'phone' => $phone !== '' ? $phone : null,
                    'governorate' => $assoc['governorate'] ?? $assoc['state'] ?? 'Egypt',
                    'city' => $assoc['city'] ?? null,
                    'address' => $assoc['address'] ?? null,
                    'notes' => $assoc['notes'] ?? null,
                    'source' => 'import',
                ]
            );
            $imported++;
        }

        return ['customers' => $imported, 'orders' => 0, 'error' => null];
    }
}
