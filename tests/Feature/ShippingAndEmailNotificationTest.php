<?php

namespace Tests\Feature;

use App\Mail\NewOrderAdminNotification;
use App\Models\Product;
use App\Support\ShippingConfig;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShippingAndEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function signInAsSuperAdmin(): string
    {
        $res = $this->postJson('/api/admin/login', [
            'email' => 'admin@nutritionshop4me.com',
            'password' => 'Strength@2026',
        ]);

        $res->assertStatus(200);

        return (string) $res->json('token');
    }

    public function test_admin_can_configure_shipping_zones_governorate_overrides_and_regional_payment_methods(): void
    {
        $token = $this->signInAsSuperAdmin();

        $config = ShippingConfig::resolve();

        // Customize 4 regional zone rates & payment methods
        $zones = collect($config['zones'])->map(function (array $zone) {
            return match ($zone['key']) {
                'cairo' => [...$zone, 'shipping_fee' => 50, 'payment_methods' => ['cod', 'instapay', 'vodafone_cash', 'whatsapp']],
                'giza' => [...$zone, 'shipping_fee' => 60, 'payment_methods' => ['cod', 'instapay']],
                'delta' => [...$zone, 'shipping_fee' => 90, 'payment_methods' => ['cod', 'instapay', 'vodafone_cash']],
                'upper_egypt' => [...$zone, 'shipping_fee' => 130, 'payment_methods' => ['instapay', 'vodafone_cash']],
                default => $zone,
            };
        })->all();

        // Customize Alexandria specifically inside Delta (custom fee 70 + cod only)
        $governorates = collect($config['governorates'])->map(function (array $gov) {
            if ($gov['name_en'] === 'Alexandria') {
                return [
                    ...$gov,
                    'custom_shipping_fee' => 70,
                    'custom_payment_methods' => ['cod', 'instapay'],
                ];
            }

            return $gov;
        })->all();

        $saveRes = $this->withToken($token)->patchJson('/api/admin/shipping', [
            'free_shipping_threshold' => 5000,
            'zones' => $zones,
            'governorates' => $governorates,
        ]);

        $saveRes->assertStatus(200)
            ->assertJsonPath('settings.free_shipping_threshold', '5000');

        // Verify bootstrap payload exposes resolved governorate fees & payment methods
        $bootstrapRes = $this->getJson('/api/store/bootstrap');
        $bootstrapRes->assertStatus(200);

        $govs = collect($bootstrapRes->json('shipping.governorates'))->keyBy('name_en');
        $this->assertEquals(50, $govs['Cairo']['effective_shipping_fee']);
        $this->assertEquals(60, $govs['Giza']['effective_shipping_fee']);
        $this->assertEquals(90, $govs['Dakahlia']['effective_shipping_fee']);
        $this->assertEquals(70, $govs['Alexandria']['effective_shipping_fee']);
        $this->assertEquals(130, $govs['Aswan']['effective_shipping_fee']);
        $this->assertEquals(['instapay', 'vodafone_cash'], $govs['Aswan']['effective_payment_methods']);

        // Pick a product priced below free shipping threshold (5000)
        $product = Product::query()->where('is_active', true)->where('price', '<', 2000)->firstOrFail();

        // 1. Order in Aswan with COD should be REJECTED (Upper Egypt only allows instapay & vodafone_cash)
        $this->postJson('/api/orders', [
            'customer_name' => 'Ahmed Aswan',
            'customer_phone' => '01011223344',
            'governorate' => 'Aswan',
            'city' => 'Aswan City',
            'address' => 'Corniche St 10',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['payment_method']);

        // 2. Order in Aswan with InstaPay succeeds with 130 EGP shipping fee
        $aswanOrder = $this->postJson('/api/orders', [
            'customer_name' => 'Ahmed Aswan',
            'customer_phone' => '01011223344',
            'governorate' => 'Aswan',
            'city' => 'Aswan City',
            'address' => 'Corniche St 10',
            'payment_method' => 'instapay',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $aswanOrder->assertStatus(201);
        $this->assertEquals(130.0, (float) $aswanOrder->json('order.shipping_fee'));

        // 3. Order in Alexandria uses custom governorate override (70 EGP instead of Delta's 90 EGP)
        $alexOrder = $this->postJson('/api/orders', [
            'customer_name' => 'Mona Alex',
            'customer_phone' => '01055667788',
            'governorate' => 'Alexandria',
            'city' => 'Smouha',
            'address' => 'Fawzy Moaz St',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $alexOrder->assertStatus(201);
        $this->assertEquals(70.0, (float) $alexOrder->json('order.shipping_fee'));
    }

    public function test_new_order_dispatches_email_notifications_to_configured_recipients(): void
    {
        Mail::fake();

        $token = $this->signInAsSuperAdmin();

        $this->withToken($token)->patchJson('/api/admin/settings', [
            'admin_email_notify_enabled' => '1',
            'admin_email_notify_recipients' => 'orders@nutritionshop4me.com, owner@nutritionshop4me.com',
        ])->assertStatus(200);

        $product = Product::query()->where('is_active', true)->firstOrFail();

        $res = $this->postJson('/api/orders', [
            'customer_name' => 'Karim Cairo',
            'customer_phone' => '01099887766',
            'governorate' => 'Cairo',
            'city' => 'Nasr City',
            'address' => 'Abbas El Akkad 22',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('email_notified', true);

        Mail::assertSent(NewOrderAdminNotification::class, function (NewOrderAdminNotification $mail) use ($res) {
            return $mail->hasTo('orders@nutritionshop4me.com')
                && $mail->hasTo('owner@nutritionshop4me.com')
                && $mail->order->order_number === $res->json('order.order_number');
        });
    }

    public function test_admin_can_send_test_email_notification(): void
    {
        Mail::fake();
        $token = $this->signInAsSuperAdmin();

        $res = $this->withToken($token)->postJson('/api/admin/settings/test-email', [
            'recipients' => 'alerts@nutritionshop4me.com, team@nutritionshop4me.com',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('sent', true)
            ->assertJsonCount(2, 'recipients');
    }

    public function test_free_shipping_offers_work_by_order_amount_or_minimum_item_quantity(): void
    {
        $token = $this->signInAsSuperAdmin();
        $config = ShippingConfig::resolve();

        // Enable both offers: free shipping >= 5000 EGP OR >= 3 items
        $this->withToken($token)->patchJson('/api/admin/shipping', [
            'free_shipping_by_amount_enabled' => true,
            'free_shipping_threshold' => 5000,
            'free_shipping_by_qty_enabled' => true,
            'free_shipping_min_qty' => 3,
            'zones' => $config['zones'],
            'governorates' => $config['governorates'],
        ])->assertStatus(200);

        $this->getJson('/api/store/bootstrap')
            ->assertStatus(200)
            ->assertJsonPath('store.free_shipping_by_amount_enabled', true)
            ->assertJsonPath('store.free_shipping_by_qty_enabled', true)
            ->assertJsonPath('store.free_shipping_min_qty', 3);

        // Pick a product priced under 1000 so 3 items < 5000 EGP
        $cheapProduct = Product::query()->where('is_active', true)->where('price', '<', 1000)->firstOrFail();

        // 1. Order with 2 items (< 3 items AND < 5000 EGP) -> pays Cairo shipping fee (60 EGP)
        $paidRes = $this->postJson('/api/orders', [
            'customer_name' => 'Two Items',
            'customer_phone' => '01012345601',
            'governorate' => 'Cairo',
            'city' => 'Maadi',
            'address' => 'St 9',
            'payment_method' => 'cod',
            'items' => [['product_id' => $cheapProduct->id, 'quantity' => 2]],
        ])->assertStatus(201);
        $this->assertEquals(60.0, (float) $paidRes->json('order.shipping_fee'));

        // 2. Order with 3 items (>= 3 items, even though total < 5000 EGP) -> FREE shipping!
        $freeByQtyRes = $this->postJson('/api/orders', [
            'customer_name' => 'Three Items',
            'customer_phone' => '01012345602',
            'governorate' => 'Cairo',
            'city' => 'Maadi',
            'address' => 'St 9',
            'payment_method' => 'cod',
            'items' => [['product_id' => $cheapProduct->id, 'quantity' => 3]],
        ])->assertStatus(201);
        $this->assertEquals(0.0, (float) $freeByQtyRes->json('order.shipping_fee'));

        // 3. Disable both offers -> even 3 items pays Cairo shipping fee (60 EGP)
        $this->withToken($token)->patchJson('/api/admin/shipping', [
            'free_shipping_by_amount_enabled' => false,
            'free_shipping_threshold' => 5000,
            'free_shipping_by_qty_enabled' => false,
            'free_shipping_min_qty' => 3,
            'zones' => $config['zones'],
            'governorates' => $config['governorates'],
        ])->assertStatus(200);

        $disabledRes = $this->postJson('/api/orders', [
            'customer_name' => 'No Offer',
            'customer_phone' => '01012345603',
            'governorate' => 'Cairo',
            'city' => 'Maadi',
            'address' => 'St 9',
            'payment_method' => 'cod',
            'items' => [['product_id' => $cheapProduct->id, 'quantity' => 3]],
        ])->assertStatus(201);
        $this->assertEquals(60.0, (float) $disabledRes->json('order.shipping_fee'));
    }

    public function test_standalone_checkout_and_thank_you_pages_render_directly_for_tracking(): void
    {
        $this->get('/checkout')
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/ar/checkout')
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/checkout/success/NS-TRACK1')
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
