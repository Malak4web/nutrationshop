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
}
