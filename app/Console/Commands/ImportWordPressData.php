<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ImportWordPressData extends Command
{
    protected $signature = 'store:import-wordpress';

    protected $description = 'Import all real WordPress/WooCommerce customers, orders, order items, and extra products into MySQL.';

    public function handle(): int
    {
        $exportFile = database_path('data/wp_export/store_export.json');
        if (! file_exists($exportFile)) {
            $this->error("Missing export file: {$exportFile}");

            return self::FAILURE;
        }

        $storeRaw = json_decode(file_get_contents($exportFile), true);
        $storeData = $storeRaw['value'] ?? $storeRaw;

        // 1. Remove placeholder demo order so 100% of orders are real client data
        Order::query()->where('order_number', 'NS-849201')->delete();

        // 2. Import additional published products from products_p1.json & products_p2.json
        $extraProductsCount = $this->importAdditionalProducts();
        $this->info("Additional WordPress products synced: {$extraProductsCount}");

        // 3. Import Customers from wc-analytics + enrich from orders
        $wpCustomers = $storeData['customers'] ?? [];
        $wpOrders = $storeData['orders'] ?? [];

        $customerByKey = [];
        $importedCustomers = 0;

        foreach ($wpCustomers as $c) {
            $name = trim((string) ($c['name'] ?? trim(($c['first_name'] ?? '').' '.($c['last_name'] ?? ''))));
            if ($name === '') {
                $name = 'Customer #'.($c['id'] ?? 'Guest');
            }
            $email = trim((string) ($c['email'] ?? ''));

            $customer = Customer::query()->updateOrCreate(
                ['wp_customer_id' => $c['id']],
                [
                    'name' => $name,
                    'email' => $email !== '' ? $email : null,
                    'governorate' => $c['state'] ?: null,
                    'city' => $c['city'] ?: null,
                    'is_registered' => ! empty($c['user_id']),
                    'orders_count' => (int) ($c['orders_count'] ?? 0),
                    'total_spent' => (float) ($c['total_spend'] ?? 0),
                    'last_order_at' => ! empty($c['date_last_order']) ? Carbon::parse($c['date_last_order']) : null,
                ]
            );

            if ($email !== '') {
                $customerByKey['email:'.strtolower($email)] = $customer;
            }
            $customerByKey['name:'.mb_strtolower($name)] = $customer;
            if (! empty($c['user_id'])) {
                $customerByKey['user:'.$c['user_id']] = $customer;
            }
            $importedCustomers++;
        }

        // 4. Import ALL 92 Real Orders & Line Items
        $productsByWpId = Product::query()->whereNotNull('wp_id')->get()->keyBy('wp_id');
        $importedOrders = 0;

        foreach ($wpOrders as $o) {
            $billing = $o['billing'] ?? [];
            $meta = $o['meta'] ?? [];

            $fullName = trim(($billing['first_name'] ?? '').' '.($billing['last_name'] ?? ''));
            if ($fullName === '') {
                $fullName = 'Guest Customer';
            }
            $phone = trim((string) ($billing['phone'] ?? ''));
            $email = trim((string) ($billing['email'] ?? ''));
            $gov = trim((string) ($meta['city'] ?? $billing['state'] ?? $billing['city'] ?? 'Egypt'));
            if ($gov === '') {
                $gov = 'Egypt';
            }
            $address = trim((string) ($billing['address_1'] ?? ''));
            if ($address === '') {
                $address = $gov;
            }

            // Match or create customer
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
                    'email' => $email !== '' ? $email : null,
                    'phone' => $phone !== '' ? $phone : null,
                    'governorate' => $gov,
                    'city' => $gov,
                    'address' => $address,
                    'is_registered' => ! empty($o['customer_id']),
                    'orders_count' => 0,
                    'total_spent' => 0,
                ]);
                if ($phone !== '') {
                    $customerByKey['phone:'.$phone] = $customer;
                }
                $customerByKey['name:'.mb_strtolower($fullName)] = $customer;
            } else {
                // Enrich customer with phone & address from their real order
                $updates = [];
                if (! $customer->phone && $phone !== '') {
                    $updates['phone'] = $phone;
                }
                if (! $customer->governorate && $gov !== '') {
                    $updates['governorate'] = $gov;
                }
                if (! $customer->city && $gov !== '') {
                    $updates['city'] = $gov;
                }
                if (! $customer->address && $address !== '') {
                    $updates['address'] = $address;
                }
                if (! empty($updates)) {
                    $customer->update($updates);
                }
            }

            $status = match ($o['status'] ?? 'pending') {
                'completed' => 'delivered',
                'processing' => 'confirmed',
                'cancelled', 'refunded', 'failed' => 'cancelled',
                default => 'pending',
            };

            $pm = match ($o['payment_method'] ?? 'cod') {
                'cod' => 'cod',
                default => 'cod',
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
                    'customer_email' => $email !== '' ? $email : null,
                    'governorate' => $gov,
                    'city' => $gov,
                    'address' => $address,
                    'notes' => ! empty($o['customer_note']) ? $o['customer_note'] : null,
                    'payment_method' => $pm,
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

            $importedOrders++;
        }

        // Recalculate accurate customer totals from real orders
        foreach (Customer::with('orders')->get() as $cust) {
            if ($cust->orders->count() > 0) {
                $nonCancelled = $cust->orders->where('status', '!=', 'cancelled');
                $cust->update([
                    'orders_count' => $cust->orders->count(),
                    'total_spent' => round((float) $nonCancelled->sum('total'), 2),
                    'last_order_at' => $cust->orders->max('created_at'),
                ]);
            }
        }

        $this->info("Imported {$importedCustomers} real WordPress customers and {$importedOrders} real historical orders!");

        return self::SUCCESS;
    }

    private function importAdditionalProducts(): int
    {
        $files = [
            database_path('data/wp_export/products_p1.json'),
            database_path('data/wp_export/products_p2.json'),
        ];

        $categories = Category::all()->keyBy('slug');
        $fallbackCat = $categories->get('whey-protein') ?? Category::first();
        $added = 0;

        foreach ($files as $file) {
            if (! file_exists($file)) {
                continue;
            }
            $raw = json_decode(file_get_contents($file), true);
            $items = $raw['value']['products'] ?? [];

            foreach ($items as $p) {
                $wpId = $p['id'] ?? null;
                $name = trim((string) ($p['name'] ?? ''));
                if (! $wpId || $name === '' || ($p['status'] ?? '') !== 'publish') {
                    continue;
                }
                if (str_contains(strtolower($name), 'yith_wapo')) {
                    continue;
                }
                if (Product::query()->where('wp_id', $wpId)->exists()) {
                    continue;
                }

                $price = (float) ($p['price'] ?? $p['regular_price'] ?? 0);
                if ($price <= 0) {
                    continue;
                }
                $regular = (float) ($p['regular_price'] ?: $price);
                $sale = ! empty($p['sale_price']) && (float) $p['sale_price'] < $regular
                    ? (float) $p['sale_price']
                    : null;
                $discount = $sale ? (int) round((($regular - $sale) / $regular) * 100) : 0;

                // Match category by name/slug
                $catName = strtolower((string) ($p['categories'][0] ?? ''));
                $cat = $categories->first(fn ($c) => str_contains(strtolower($c->name), $catName) || str_contains($catName, str_replace('-', ' ', $c->slug))) ?? $fallbackCat;

                $baseSlug = Str::slug($name);
                $slug = $baseSlug;
                $n = 1;
                while (Product::query()->where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$n}";
                    $n++;
                }

                $inStock = ($p['stock_status'] ?? 'instock') === 'instock';

                Product::query()->create([
                    'wp_id' => $wpId,
                    'category_id' => $cat->id,
                    'name' => $name,
                    'slug' => $slug,
                    'brand' => explode(' ', $name)[0] ?: 'Nutrition Shop',
                    'regular_price' => $regular,
                    'sale_price' => $sale,
                    'price' => $sale ?? $price,
                    'discount_percent' => $discount,
                    'short_description' => $name,
                    'description' => $name,
                    'primary_image' => $cat->display_image ?? '/images/brand/logo.png',
                    'gallery' => [['local' => $cat->display_image ?? '/images/brand/logo.png', 'remote' => $cat->display_image ?? '/images/brand/logo.png']],
                    'highlights' => ['100% Authentic Sealed', 'Fast Egypt Delivery'],
                    'stock' => $inStock ? 15 : 0,
                    'is_featured' => false,
                    'is_bestseller' => false,
                    'is_active' => $inStock,
                ]);
                $added++;
            }
        }

        return $added;
    }
}
