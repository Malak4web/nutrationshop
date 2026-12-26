<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Support\OrderEmailNotifier;
use App\Support\ShippingConfig;
use App\Support\WhatsAppNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function uploadPaymentProof(Request $request): JsonResponse
    {
        $folder = 'images/uploads/payments/'.now()->format('Y-m');
        $targetDir = public_path($folder);
        File::ensureDirectoryExists($targetDir);

        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:6144'],
            ]);

            $file = $request->file('file');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }

            $filename = 'proof-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ext;
            $file->move($targetDir, $filename);

            return response()->json([
                'url' => '/'.$folder.'/'.$filename,
                'filename' => $filename,
            ], 201);
        }

        if ($request->filled('data_url')) {
            $request->validate([
                'data_url' => ['required', 'string', 'max:10000000'],
            ]);

            $dataUrl = (string) $request->input('data_url');
            if (! preg_match('/^data:image\/(png|jpe?g|webp|gif);base64,(.+)$/i', $dataUrl, $matches)) {
                return response()->json([
                    'message' => 'Invalid receipt image format.',
                ], 422);
            }

            $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
            $binary = base64_decode($matches[2], true);

            if ($binary === false || strlen($binary) > 6 * 1024 * 1024 || @getimagesizefromstring($binary) === false) {
                return response()->json([
                    'message' => 'Uploaded image is invalid or exceeds 6MB.',
                ], 422);
            }

            $filename = 'proof-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ext;
            file_put_contents($targetDir.DIRECTORY_SEPARATOR.$filename, $binary);

            return response()->json([
                'url' => '/'.$folder.'/'.$filename,
                'filename' => $filename,
            ], 201);
        }

        return response()->json([
            'message' => 'Please upload a payment receipt image.',
        ], 422);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:120'],
            'governorate' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:400'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:cod,instapay,vodafone_cash,whatsapp'],
            'payment_proof_image' => ['nullable', 'string', 'max:500'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'items.*.selected_options' => ['nullable', 'array'],
        ]);

        $settings = StoreSetting::allResolved();
        $shippingRule = ShippingConfig::resolveForGovernorate($data['governorate'], $settings);

        if (! $shippingRule['is_active']) {
            return response()->json([
                'message' => 'Shipping is currently unavailable for the selected governorate.',
                'errors' => [
                    'governorate' => ['Shipping is currently unavailable for the selected governorate.'],
                ],
            ], 422);
        }

        if (! in_array($data['payment_method'], $shippingRule['payment_methods'], true)) {
            return response()->json([
                'message' => 'The selected payment method is not available for this governorate.',
                'errors' => [
                    'payment_method' => ['The selected payment method is not available for this governorate.'],
                ],
            ], 422);
        }

        $order = DB::transaction(function () use ($data, $settings, $shippingRule) {
            $productIds = collect($data['items'])->pluck('product_id')->unique();
            $products = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');

            $subtotal = 0;
            $lineItems = [];

            foreach ($data['items'] as $entry) {
                $product = $products->get($entry['product_id']);
                if (! $product) {
                    continue;
                }

                $qty = (int) $entry['quantity'];
                $resolvedOptions = [];
                $optionsPriceDelta = 0.0;

                // Match selected dynamic options against product's configured options for authoritative pricing
                $incomingOpts = $entry['selected_options'] ?? [];
                $productGroups = is_array($product->options) ? $product->options : [];

                if (is_array($incomingOpts) && count($incomingOpts) > 0) {
                    foreach ($incomingOpts as $sel) {
                        if (! is_array($sel)) {
                            continue;
                        }
                        $selName = trim((string) ($sel['name'] ?? ''));
                        $selVal = trim((string) ($sel['value'] ?? ''));
                        if ($selName === '' || $selVal === '') {
                            continue;
                        }

                        $matchedDelta = 0.0;
                        $matchedNameAr = $sel['name_ar'] ?? null;
                        $matchedValAr = $sel['value_ar'] ?? null;
                        $matchedColor = $sel['color'] ?? null;

                        foreach ($productGroups as $group) {
                            if (
                                strcasecmp((string) ($group['name'] ?? ''), $selName) === 0
                                || (! empty($sel['attribute_id']) && ($group['attribute_id'] ?? null) == $sel['attribute_id'])
                            ) {
                                $matchedNameAr = $group['name_ar'] ?? $matchedNameAr;
                                foreach ($group['values'] ?? [] as $v) {
                                    if (strcasecmp((string) ($v['label'] ?? ''), $selVal) === 0) {
                                        $matchedDelta = (float) ($v['price_delta'] ?? 0);
                                        $matchedValAr = $v['label_ar'] ?? $matchedValAr;
                                        $matchedColor = $v['color'] ?? $matchedColor;
                                        break;
                                    }
                                }
                                break;
                            }
                        }

                        $optionsPriceDelta += $matchedDelta;
                        $resolvedOptions[] = [
                            'name' => $selName,
                            'name_ar' => $matchedNameAr,
                            'value' => $selVal,
                            'value_ar' => $matchedValAr,
                            'color' => $matchedColor,
                            'price_delta' => $matchedDelta,
                        ];
                    }
                }

                $unitPrice = max(1.0, round((float) $product->price + $optionsPriceDelta, 2));
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->display_image,
                    'selected_options' => ! empty($resolvedOptions) ? $resolvedOptions : null,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ];

                if ($product->stock >= $qty) {
                    $product->decrement('stock', $qty);
                }
            }

            $discountAmount = 0;
            $appliedCode = null;

            if (! empty($data['coupon_code'])) {
                $coupon = Coupon::query()
                    ->whereRaw('UPPER(code) = ?', [strtoupper(trim($data['coupon_code']))])
                    ->where('is_active', true)
                    ->first();

                $couponValid = $coupon
                    && $subtotal >= $coupon->min_order_amount
                    && (! $coupon->expires_at || ! $coupon->expires_at->isPast())
                    && (! $coupon->max_uses || $coupon->used_count < $coupon->max_uses);

                if ($couponValid) {
                    $appliedCode = $coupon->code;
                    $discountAmount = $coupon->type === 'percent'
                        ? round($subtotal * ($coupon->value / 100), 2)
                        : min($coupon->value, $subtotal);
                    $coupon->increment('used_count');
                }
            }

            $freeShakerThreshold = (float) $settings['free_shaker_threshold'];
            $governorateShippingFee = (float) $shippingRule['shipping_fee'];
            $totalItemQty = (int) collect($lineItems)->sum('quantity');

            $afterDiscount = max(0, $subtotal - $discountAmount);
            $qualifiesFreeShipping = ShippingConfig::qualifiesForFreeShipping($afterDiscount, $totalItemQty, $settings);
            $shippingFee = $qualifiesFreeShipping ? 0 : $governorateShippingFee;
            $total = round($afterDiscount + $shippingFee, 2);
            $freeShaker = $afterDiscount >= $freeShakerThreshold;

            $customer = Customer::query()
                ->where('phone', trim($data['customer_phone']))
                ->when(! empty($data['customer_email']), fn ($q) => $q->orWhere('email', trim($data['customer_email'])))
                ->first();

            if ($customer) {
                $customer->update([
                    'name' => $data['customer_name'],
                    'governorate' => $data['governorate'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'orders_count' => $customer->orders_count + 1,
                    'total_spent' => round($customer->total_spent + $total, 2),
                    'last_order_at' => now(),
                ]);
            } else {
                $customer = Customer::query()->create([
                    'name' => $data['customer_name'],
                    'email' => $data['customer_email'] ?? null,
                    'phone' => trim($data['customer_phone']),
                    'governorate' => $data['governorate'],
                    'city' => $data['city'],
                    'address' => $data['address'],
                    'is_registered' => false,
                    'source' => 'storefront',
                    'orders_count' => 1,
                    'total_spent' => $total,
                    'last_order_at' => now(),
                ]);
            }

            $isTransferPayment = in_array($data['payment_method'], ['instapay', 'vodafone_cash'], true);
            $paymentStatus = $isTransferPayment && ! empty($data['payment_proof_image'])
                ? 'under_review'
                : 'pending';

            $order = Order::query()->create([
                'customer_id' => $customer->id,
                'order_number' => 'NS-'.strtoupper(Str::random(6)),
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'governorate' => $data['governorate'],
                'city' => $data['city'],
                'address' => $data['address'],
                'notes' => $data['notes'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_proof_image' => ! empty($data['payment_proof_image']) ? trim($data['payment_proof_image']) : null,
                'payment_reference' => ! empty($data['payment_reference']) ? trim($data['payment_reference']) : null,
                'payment_status' => $paymentStatus,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'coupon_code' => $appliedCode,
                'free_shaker_included' => $freeShaker,
            ]);

            $order->items()->createMany($lineItems);

            return $order->load('items');
        });

        // Dispatch Admin WhatsApp & Email notifications
        $notifyResult = WhatsAppNotifier::notifyNewOrder($order);
        $emailResult = OrderEmailNotifier::notifyNewOrder($order);

        return response()->json([
            'order' => $order->fresh('items'),
            'whatsapp_notified' => $notifyResult['sent'],
            'email_notified' => $emailResult['sent'],
            'admin_whatsapp_url' => $notifyResult['wa_url'],
            'message' => 'Order placed successfully! Our Cairo team will confirm shortly.',
        ], 201);
    }

    public function show(string $orderNumber): JsonResponse
    {
        $clean = strtoupper(trim($orderNumber));
        $alt = str_starts_with($clean, 'NS-') ? $clean : 'NS-'.$clean;

        $order = Order::query()
            ->with('items')
            ->where('order_number', $clean)
            ->orWhere('order_number', $alt)
            ->firstOrFail();

        return response()->json(['order' => $order]);
    }
}
