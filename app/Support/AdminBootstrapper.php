<?php

namespace App\Support;

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\Hash;

final class AdminBootstrapper
{
    /**
     * Ensure default roles and the initial Super Admin account exist.
     * Safe to invoke multiple times (idempotent).
     */
    public static function ensureInitialized(): void
    {
        $superRole = null;

        foreach (AdminPermissions::defaultRoles() as $roleData) {
            $role = AdminRole::query()->firstOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                    'permissions' => $roleData['permissions'],
                    'is_system' => $roleData['is_system'],
                ]
            );

            if ($roleData['slug'] === 'super-admin') {
                $superRole = $role;
            }
        }

        if ($superRole && AdminUser::query()->count() === 0) {
            AdminUser::query()->create([
                'admin_role_id' => $superRole->id,
                'name' => 'Nutrition Shop Director',
                'email' => 'admin@nutritionshop4me.com',
                'phone' => '+20 122 828 8658',
                'password' => Hash::make('Strength@2026'),
                'is_active' => true,
            ]);
        }
    }

    /**
     * Backfill and recalculate customers from all existing orders so no customer is ever missing.
     *
     * @return array{created: int, updated: int, linked_orders: int}
     */
    public static function syncCustomersFromOrders(): array
    {
        $created = 0;
        $updated = 0;
        $linkedOrders = 0;

        $unlinkedOrders = Order::query()
            ->whereNull('customer_id')
            ->orderBy('created_at')
            ->get();

        foreach ($unlinkedOrders as $order) {
            $phone = trim((string) ($order->customer_phone ?? ''));
            $email = trim((string) ($order->customer_email ?? ''));
            $name = trim((string) ($order->customer_name ?? '')) ?: 'Guest Customer';

            $customer = null;
            if ($phone !== '' && $phone !== 'N/A') {
                $customer = Customer::query()->where('phone', $phone)->first();
            }
            if (! $customer && $email !== '') {
                $customer = Customer::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
            }

            if (! $customer) {
                $customer = Customer::query()->create([
                    'name' => $name,
                    'email' => $email !== '' ? $email : null,
                    'phone' => ($phone !== '' && $phone !== 'N/A') ? $phone : null,
                    'governorate' => $order->governorate ?: 'Egypt',
                    'city' => $order->city ?: $order->governorate ?: 'Egypt',
                    'address' => $order->address ?: '',
                    'is_registered' => false,
                    'source' => $order->wp_order_id ? 'wordpress' : 'storefront',
                    'orders_count' => 0,
                    'total_spent' => 0,
                ]);
                $created++;
            } else {
                $patch = [];
                if (! $customer->phone && $phone !== '' && $phone !== 'N/A') {
                    $patch['phone'] = $phone;
                }
                if (! $customer->email && $email !== '') {
                    $patch['email'] = $email;
                }
                if (! $customer->governorate && $order->governorate) {
                    $patch['governorate'] = $order->governorate;
                }
                if (! $customer->city && $order->city) {
                    $patch['city'] = $order->city;
                }
                if (! $customer->address && $order->address) {
                    $patch['address'] = $order->address;
                }
                if (! empty($patch)) {
                    $customer->update($patch);
                    $updated++;
                }
            }

            $order->update(['customer_id' => $customer->id]);
            $linkedOrders++;
        }

        // Recalculate accurate totals for every customer who has linked orders
        Customer::query()->with('orders')->chunkById(100, function ($customers) use (&$updated) {
            foreach ($customers as $cust) {
                if ($cust->orders->isEmpty()) {
                    continue;
                }

                $nonCancelled = $cust->orders->where('status', '!=', 'cancelled');
                $count = $cust->orders->count();
                $spent = round((float) $nonCancelled->sum('total'), 2);
                $lastOrderAt = $cust->orders->max('created_at');

                if (
                    (int) $cust->orders_count !== $count
                    || round((float) $cust->total_spent, 2) !== $spent
                    || (string) $cust->last_order_at !== (string) $lastOrderAt
                ) {
                    $cust->update([
                        'orders_count' => $count,
                        'total_spent' => $spent,
                        'last_order_at' => $lastOrderAt,
                    ]);
                    $updated++;
                }
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'linked_orders' => $linkedOrders,
        ];
    }
}
