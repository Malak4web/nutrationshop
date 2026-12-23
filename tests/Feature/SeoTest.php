<?php

namespace Tests\Feature;

use App\Models\Category;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(CatalogSeeder::class);
    }

    public function test_homepage_includes_google_verification_online_store_schema_hreflang_and_ssr_html(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('<meta name="google-site-verification" content="oipyOOT23iouFv0rjl6QiECd3IFCJZevGoqHu1ekqs0" />', $content);
        $this->assertStringContainsString('"@type":"OnlineStore"', $content);
        $this->assertStringContainsString('hreflang="ar-EG"', $content);
        $this->assertStringContainsString('hreflang="en-EG"', $content);
        $this->assertStringContainsString('hreflang="x-default"', $content);
        $this->assertStringContainsString('rel="alternate" type="text/plain" title="LLMs.txt"', $content);
        $this->assertStringContainsString('/categories/whey-protein', $content);
        $this->assertStringContainsString('/brands/kevin-levrone', $content);
        $this->assertStringContainsString('/guides/best-whey-protein-egypt', $content);
    }

    public function test_arabic_bilingual_routes_render_rtl_and_reciprocal_hreflang(): void
    {
        $response = $this->get('/ar/product/kevin-levrone-gold-iso-2-kg-66-servings');

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('<html lang="ar" dir="rtl">', $content);
        $this->assertStringContainsString('og:locale" content="ar_EG"', $content);
        $this->assertStringContainsString('/ar/product/kevin-levrone-gold-iso-2-kg-66-servings', $content);
        $this->assertStringContainsString('الأسئلة الشائعة', $content);
    }

    public function test_product_page_includes_complete_merchant_listings_reviews_and_faq_json_ld(): void
    {
        $response = $this->get('/product/kevin-levrone-gold-iso-2-kg-66-servings');

        $response->assertStatus(200);
        $content = $response->getContent();
        $this->assertStringContainsString('"priceCurrency":"EGP"', $content);
        $this->assertStringContainsString('"hasMerchantReturnPolicy"', $content);
        $this->assertStringContainsString('"shippingDetails"', $content);
        $this->assertStringContainsString('"priceValidUntil"', $content);
        $this->assertStringContainsString('"mpn":"NS-11106"', $content);
        $this->assertStringContainsString('"brand":{"@type":"Brand","name":"Kevin Levrone"}', $content);
        $this->assertStringContainsString('"@type":"Review"', $content);
        $this->assertStringContainsString('"@type":"FAQPage"', $content);
    }

    public function test_brands_and_guides_ssr_pages_and_api_endpoints_work(): void
    {
        $this->get('/brands')
            ->assertStatus(200)
            ->assertSee('/brands/kevin-levrone', false);

        $this->get('/brands/kevin-levrone')
            ->assertStatus(200)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Kevin Levrone', false);

        $this->get('/guides')
            ->assertStatus(200)
            ->assertSee('/guides/sarms-mk677-guide-egypt', false);

        $this->get('/guides/sarms-mk677-guide-egypt')
            ->assertStatus(200)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('Quick Answer:', false);

        $this->getJson('/api/store/brands')
            ->assertOk()
            ->assertJsonStructure(['brands' => [['name', 'slug', 'products_count', 'min_price']]]);

        $this->getJson('/api/store/brands/kevin-levrone')
            ->assertOk()
            ->assertJsonPath('brand.slug', 'kevin-levrone');

        $this->getJson('/api/store/guides/best-whey-protein-egypt')
            ->assertOk()
            ->assertJsonPath('guide.slug', 'best-whey-protein-egypt');

        $this->getJson('/api/store/categories/creatine/seo')
            ->assertOk()
            ->assertJsonStructure(['faqs', 'related_guide']);
    }

    public function test_customer_can_submit_verified_product_review(): void
    {
        $this->postJson('/api/store/products/kevin-levrone-gold-iso-2-kg-66-servings/reviews', [
            'author_name' => 'Omar Hassan',
            'city' => 'Alexandria',
            'rating' => 5,
            'title' => 'Top original WPI',
            'body' => 'Arrived factory-sealed next day to Alexandria, mixes cleanly with zero bloating.',
        ])->assertCreated()
            ->assertJsonPath('review.author_name', 'Omar Hassan');

        $this->getJson('/api/store/products/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertOk()
            ->assertJsonFragment(['author_name' => 'Omar Hassan']);
    }

    public function test_llms_txt_google_merchant_feed_and_bilingual_sitemap(): void
    {
        $this->get('/llms.txt')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# NUTRITION SHOP Egypt', false)
            ->assertSee('/llms-full.txt', false);

        $this->get('/llms-full.txt')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Kevin Levrone Gold Iso', false)
            ->assertSee('EGP', false);

        $this->get('/feeds/google-merchant.xml')
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('xmlns:g="http://base.google.com/ns/1.0"', false)
            ->assertSee('<g:price>', false)
            ->assertSee('<g:country>EG</g:country>', false);

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('xmlns:xhtml="http://www.w3.org/1999/xhtml"', false)
            ->assertSee('/brands/kevin-levrone', false)
            ->assertSee('/guides/best-whey-protein-egypt', false)
            ->assertSee('/ar/product/kevin-levrone-gold-iso-2-kg-66-servings', false);
    }

    public function test_legacy_redirects_410_gone_and_404_still_work(): void
    {
        $this->get('/product/nitro-mass-gainer?add-to-cart=10284')
            ->assertRedirect('/product/global-pharma-nitro-mass-gainer-7-kg')
            ->assertStatus(301);

        $this->get('/product/bad-ass-creatine-300-gm-flavored')
            ->assertRedirect('/categories/creatine')
            ->assertStatus(301);

        $this->get('/product-tag/omega-3?per_row=3&shop_view=list')
            ->assertRedirect('/categories/vitamins')
            ->assertStatus(301);

        $this->get('/public/product/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertRedirect('/product/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertStatus(301);

        $this->get('/wp-content/uploads/test.jpg')
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/nonexistent-random-page-xyz')
            ->assertStatus(404)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_empty_categories_are_noindexed_and_calculator_and_mk677_guide_render(): void
    {
        Category::query()->create([
            'name' => 'Empty Test Category',
            'name_ar' => 'قسم تجريبي فارغ',
            'slug' => 'empty-test-category',
            'sort_order' => 99,
        ]);

        $this->get('/categories/empty-test-category')
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, follow')
            ->assertSee('content="noindex, follow"', false);

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertDontSee('/categories/empty-test-category', false)
            ->assertSee('/calculator', false)
            ->assertSee('/ar/calculator', false)
            ->assertSee('/guides/mk-677-egypt-price-guide', false);

        $this->get('/calculator')
            ->assertStatus(200)
            ->assertSee('"@type":"WebApplication"', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->get('/ar/calculator')
            ->assertStatus(200)
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('"@type":"WebApplication"', false);

        $this->get('/guides/mk-677-egypt-price-guide')
            ->assertStatus(200)
            ->assertSee('"@type":"Article"', false)
            ->assertSee('MK-677', false);

        $this->get('/ar/product/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertStatus(200)
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('واي بروتين أيزوليت فائق النقاء', false)
            ->assertSee('<th>البراند</th>', false)
            ->assertSee('سياسة الاسترجاع', false);

        $this->getJson('/api/store/products/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertOk()
            ->assertJsonStructure([
                'product' => [
                    'display_short_description_ar',
                    'display_description_ar',
                    'display_highlights_ar',
                ],
            ]);
    }
}
