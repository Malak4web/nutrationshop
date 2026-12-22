<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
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
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $order = DB::transaction(function () use ($data) {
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
                $lineTotal = round($product->price * $qty, 2);
                $subtotal += $lineTotal;

                $lineItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->display_image,
                    'unit_price' => $product->price,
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

            $settings = StoreSetting::allResolved();
            $freeShippingThreshold = (float) $settings['free_shipping_threshold'];
            $freeShakerThreshold = (float) $settings['free_shaker_threshold'];
            $flatShippingFee = (float) $settings['flat_shipping_fee'];

            $afterDiscount = max(0, $subtotal - $discountAmount);
            $shippingFee = $afterDiscount >= $freeShippingThreshold ? 0 : $flatShippingFee;
            $total = round($afterDiscount + $shippingFee, 2);
            $freeShaker = $afterDiscount >= $freeShakerThreshold;

            // Create or update customer profile in MySQL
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
                    'orders_count' => 1,
                    'total_spent' => $total,
                    'last_order_at' => now(),
                ]);
            }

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

        return response()->json([
            'order' => $order,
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
