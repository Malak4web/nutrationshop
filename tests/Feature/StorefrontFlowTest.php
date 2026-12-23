<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    public function test_store_bootstrap_and_product_filters_work(): void
    {
        $this->getJson('/api/store/bootstrap')
            ->assertOk()
            ->assertJsonStructure(['store', 'attributes', 'categories', 'products', 'featured', 'brands', 'stats']);

        $this->getJson('/api/store/products?category=whey-protein&sort=price_asc')
            ->assertOk()
            ->assertJsonStructure(['products']);

        $this->getJson('/api/store/brands')
            ->assertOk()
            ->assertJsonStructure(['brands']);

        $this->getJson('/api/store/guides')
            ->assertOk()
            ->assertJsonStructure(['guides']);
    }

    public function test_stack_builder_and_vip_subscribe_work(): void
    {
        $this->getJson('/api/store/stack-builder?goal=lean-muscle&level=intermediate')
            ->assertOk()
            ->assertJsonPath('bundle_discount_percent', 10)
            ->assertJsonStructure(['items', 'regular_total', 'bundle_discount', 'bundle_total']);

        $this->postJson('/api/store/subscribe', [
            'contact' => '01099887766',
            'goal' => 'lean-muscle',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('promo_code', 'NS10');
    }

    public function test_coupon_validation_accepts_valid_and_rejects_invalid_codes(): void
    {
        $this->postJson('/api/store/coupons/validate', [
            'code' => 'NS10',
            'subtotal' => 2500,
        ])
            ->assertOk()
            ->assertJsonPath('valid', true);

        $this->postJson('/api/store/coupons/validate', [
            'code' => 'INVALIDCODE999',
            'subtotal' => 2500,
        ])
            ->assertStatus(422)
            ->assertJsonPath('valid', false);
    }

    public function test_customer_can_place_and_track_order_and_submit_review(): void
    {
        $product = Product::query()->where('is_active', true)->firstOrFail();

        $orderRes = $this->postJson('/api/orders', [
            'customer_name' => 'Ahmed Hassan',
            'customer_phone' => '01012345678',
            'customer_email' => 'ahmed@example.com',
            'governorate' => 'Cairo',
            'city' => 'Nasr City',
            'address' => '15 Abbas El Akkad St',
            'payment_method' => 'instapay',
            'payment_reference' => 'IP-987654',
            'coupon_code' => 'NS10',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ],
            ],
        ])->assertCreated();

        $orderNumber = $orderRes->json('order.order_number');
        $this->assertNotEmpty($orderNumber);

        $this->getJson('/api/orders/'.$orderNumber)
            ->assertOk()
            ->assertJsonPath('order.order_number', $orderNumber)
            ->assertJsonPath('order.payment_method', 'instapay');

        $this->postJson('/api/store/products/'.$product->slug.'/reviews', [
            'author_name' => 'Ahmed Hassan',
            'rating' => 5,
            'body' => 'Original sealed product and fast delivery in Cairo.',
        ])->assertCreated();
    }
}
