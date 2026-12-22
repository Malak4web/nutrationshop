<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminPortalTest extends TestCase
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

        $res->assertStatus(200)
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('admin.role.slug', 'super-admin');

        return (string) $res->json('token');
    }

    public function test_admin_endpoints_require_authentication_and_logout_revokes_token(): void
    {
        $this->getJson('/api/admin/overview')->assertStatus(401);
        $this->getJson('/api/admin/roles')->assertStatus(401);

        $token = $this->signInAsSuperAdmin();

        $this->withToken($token)
            ->getJson('/api/admin/me')
            ->assertStatus(200)
            ->assertJsonPath('admin.email', 'admin@nutritionshop4me.com');

        $this->withToken($token)
            ->postJson('/api/admin/logout')
            ->assertStatus(200);

        $this->withToken($token)
            ->getJson('/api/admin/me')
            ->assertStatus(401);
    }

    public function test_rbac_roles_and_granular_permissions_are_enforced_strictly(): void
    {
        $superToken = $this->signInAsSuperAdmin();

        // 1. Create a restricted custom role (only orders.view & orders.update_status)
        $roleRes = $this->withToken($superToken)->postJson('/api/admin/roles', [
            'name' => 'Dispatch Clerk',
            'description' => 'Handles order status only',
            'permissions' => ['orders.view', 'orders.update_status'],
        ]);
        $roleRes->assertStatus(201);
        $roleId = $roleRes->json('role.id');

        // 2. Create a staff account with this role
        $staffRes = $this->withToken($superToken)->postJson('/api/admin/team', [
            'name' => 'Omar Dispatch',
            'email' => 'omar@nutritionshop4me.com',
            'phone' => '01099887766',
            'admin_role_id' => $roleId,
            'password' => 'Dispatch@2026',
            'is_active' => true,
        ]);
        $staffRes->assertStatus(201);

        // 3. Sign in as the restricted staff member
        $loginRes = $this->postJson('/api/admin/login', [
            'email' => 'omar@nutritionshop4me.com',
            'password' => 'Dispatch@2026',
        ]);
        $loginRes->assertStatus(200)
            ->assertJsonPath('admin.role.name', 'Dispatch Clerk');
        $staffToken = (string) $loginRes->json('token');

        // 4. Allowed action: update order status
        $order = Order::query()->firstOrFail();
        $this->withToken($staffToken)
            ->patchJson("/api/admin/orders/{$order->id}/status", ['status' => 'shipped'])
            ->assertStatus(200)
            ->assertJsonPath('order.status', 'shipped');

        // 5. Forbidden actions: cannot create products, cannot manage roles, cannot update settings
        $cat = Category::query()->firstOrFail();
        $this->withToken($staffToken)
            ->postJson('/api/admin/products', [
                'name' => 'Unauthorized Whey',
                'brand' => 'Test',
                'category_id' => $cat->id,
                'regular_price' => 1200,
                'stock' => 5,
            ])
            ->assertStatus(403);

        $this->withToken($staffToken)
            ->postJson('/api/admin/roles', [
                'name' => 'Rogue Role',
                'permissions' => ['*'],
            ])
            ->assertStatus(403);

        $this->withToken($staffToken)
            ->patchJson('/api/admin/settings', ['flat_shipping_fee' => 10])
            ->assertStatus(403);

        // 6. Super Admin role cannot be deleted
        $superRole = AdminRole::query()->where('slug', 'super-admin')->firstOrFail();
        $this->withToken($superToken)
            ->deleteJson("/api/admin/roles/{$superRole->id}")
            ->assertStatus(422);
    }

    public function test_product_image_upload_and_clipboard_paste_work_end_to_end(): void
    {
        $token = $this->signInAsSuperAdmin();
        $createdFiles = [];

        try {
            // 1. Multipart file upload
            $file = UploadedFile::fake()->image('whey-pack.png', 100, 100);
            $uploadRes = $this->withToken($token)->post('/api/admin/uploads/image', [
                'file' => $file,
            ], ['Accept' => 'application/json']);

            $uploadRes->assertStatus(201);
            $uploadedUrl = (string) $uploadRes->json('url');
            $this->assertStringStartsWith('/images/uploads/', $uploadedUrl);
            $uploadedPath = public_path(ltrim($uploadedUrl, '/'));
            $this->assertFileExists($uploadedPath);
            $createdFiles[] = $uploadedPath;

            // 2. Clipboard base64 paste (valid 1x1 PNG)
            $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
            $pasteRes = $this->withToken($token)->postJson('/api/admin/uploads/image', [
                'data_url' => "data:image/png;base64,{$pngBase64}",
            ]);

            $pasteRes->assertStatus(201);
            $pastedUrl = (string) $pasteRes->json('url');
            $this->assertStringStartsWith('/images/uploads/', $pastedUrl);
            $pastedPath = public_path(ltrim($pastedUrl, '/'));
            $this->assertFileExists($pastedPath);
            $createdFiles[] = $pastedPath;

            // 3. Create product with uploaded + pasted gallery
            $cat = Category::query()->firstOrFail();
            $prodRes = $this->withToken($token)->postJson('/api/admin/products', [
                'name' => 'Pro Isolate Test Edition',
                'brand' => 'Nutrition Lab',
                'category_id' => $cat->id,
                'regular_price' => 3000,
                'sale_price' => 2400,
                'stock' => 15,
                'primary_image' => $uploadedUrl,
                'gallery' => [$uploadedUrl, $pastedUrl],
                'is_featured' => true,
            ]);

            $prodRes->assertStatus(201)
                ->assertJsonPath('product.discount_percent', 20)
                ->assertJsonPath('product.display_image', $uploadedUrl);

            $product = Product::query()->findOrFail($prodRes->json('product.id'));
            $this->assertCount(2, $product->display_gallery);
        } finally {
            foreach ($createdFiles as $path) {
                if (file_exists($path)) {
                    @unlink($path);
                }
            }
        }
    }

    public function test_customers_crm_sync_wordpress_json_import_csv_import_and_settings(): void
    {
        $token = $this->signInAsSuperAdmin();

        // 1. Sync ensures seeded order NS-849201 creates a linked customer
        $this->withToken($token)
            ->postJson('/api/admin/customers/sync-orders')
            ->assertStatus(200);

        $this->assertTrue(Customer::query()->where('phone', '+20 101 554 2219')->exists());

        // 2. Import WordPress JSON export payload
        $wpPayload = json_encode([
            'customers' => [
                [
                    'id' => 501,
                    'name' => 'Karim Hassan',
                    'email' => 'karim@example.com',
                    'phone' => '01012345678',
                    'state' => 'Cairo',
                    'city' => 'Maadi',
                    'orders_count' => 1,
                    'total_spend' => 2800,
                ],
            ],
            'orders' => [
                [
                    'id' => 9001,
                    'number' => '9001',
                    'status' => 'completed',
                    'total' => 2800,
                    'subtotal' => 2800,
                    'billing' => [
                        'first_name' => 'Karim',
                        'last_name' => 'Hassan',
                        'phone' => '01012345678',
                        'email' => 'karim@example.com',
                        'city' => 'Maadi',
                        'state' => 'Cairo',
                        'address_1' => 'Street 9 Maadi',
                    ],
                    'line_items' => [
                        ['name' => 'Gold Iso 2kg', 'quantity' => 1, 'total' => 2800, 'price' => 2800],
                    ],
                ],
            ],
        ]);

        $jsonFile = UploadedFile::fake()->createWithContent('store_export.json', $wpPayload);
        $this->withToken($token)
            ->post('/api/admin/customers/import', ['file' => $jsonFile], ['Accept' => 'application/json'])
            ->assertStatus(200)
            ->assertJsonPath('imported_customers', 1)
            ->assertJsonPath('imported_orders', 1);

        $karim = Customer::query()->where('wp_customer_id', 501)->firstOrFail();
        $this->assertEquals(2800.0, $karim->total_spent);

        // 3. Import CSV customer file
        $csvContent = "name,phone,email,governorate,city,address\nSara Ali,01122334455,sara@example.com,Alexandria,Smouha,12 Victor Emmanuel St\n";
        $csvFile = UploadedFile::fake()->createWithContent('clients.csv', $csvContent);
        $this->withToken($token)
            ->post('/api/admin/customers/import', ['file' => $csvFile], ['Accept' => 'application/json'])
            ->assertStatus(200)
            ->assertJsonPath('imported_customers', 1);

        $this->assertTrue(Customer::query()->where('phone', '01122334455')->exists());

        // 4. Update CRM tags & notes
        $this->withToken($token)
            ->patchJson("/api/admin/customers/{$karim->id}", [
                'tags' => ['VIP', 'Coach'],
                'notes' => 'Prefers morning delivery',
            ])
            ->assertStatus(200)
            ->assertJsonPath('customer.notes', 'Prefers morning delivery');

        // 5. Update Store Settings and confirm Storefront bootstrap reflects them
        $this->withToken($token)
            ->patchJson('/api/admin/settings', [
                'flat_shipping_fee' => 90,
                'free_shipping_threshold' => 3000,
            ])
            ->assertStatus(200);

        $this->getJson('/api/store/bootstrap')
            ->assertStatus(200)
            ->assertJsonPath('store.flat_shipping_fee', 90)
            ->assertJsonPath('store.free_shipping_threshold', 3000);
    }
}
