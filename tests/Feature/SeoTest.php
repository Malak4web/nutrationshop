<?php

namespace Tests\Feature;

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

    public function test_homepage_includes_google_site_verification_meta_tag(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('<meta name="google-site-verification" content="oipyOOT23iouFv0rjl6QiECd3IFCJZevGoqHu1ekqs0" />', false);
    }

    public function test_product_page_includes_complete_merchant_listings_json_ld(): void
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
        $this->assertStringContainsString('"description":', $content);
    }

    public function test_legacy_product_slugs_and_add_to_cart_queries_redirect_301(): void
    {
        $this->get('/product/nitro-mass-gainer?add-to-cart=10284')
            ->assertRedirect('/product/global-pharma-nitro-mass-gainer-7-kg')
            ->assertStatus(301);

        $this->get('/product/azgard-whey-isolate-2-270-kg-70-servings')
            ->assertRedirect('/product/azgard-whey-isolate-227-kg-70-servings')
            ->assertStatus(301);

        $this->get('/product/zoomlabs-omega-3-epa-dha-30-servings-90-pearls?add-to-cart=223')
            ->assertRedirect('/product/zoomlabs-omega-3-epa-dha-90-pearls-30-serv')
            ->assertStatus(301);

        $this->get('/product/kevin-levrone-gold-iso-2-kg-66-servings?add-to-cart=999')
            ->assertRedirect('/product/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertStatus(301);
    }

    public function test_discontinued_legacy_products_redirect_301_to_closest_category(): void
    {
        $this->get('/product/bad-ass-creatine-300-gm-flavored')
            ->assertRedirect('/categories/creatine')
            ->assertStatus(301);

        $this->get('/product/muscle-add-beta-alanine-3200-mg-30-serv-96-g')
            ->assertRedirect('/categories/amino')
            ->assertStatus(301);

        $this->get('/product/meditech-mk-677-50-tablet-x-25mg-ibutrmoren')
            ->assertRedirect('/categories/sarms')
            ->assertStatus(301);
    }

    public function test_legacy_categories_tags_sitemaps_and_public_prefix_redirect_301(): void
    {
        $this->get('/product-category/fat-burner')
            ->assertRedirect('/categories/fat-burner')
            ->assertStatus(301);

        $this->get('/product-category/whey-protein/page/2')
            ->assertRedirect('/categories/whey-protein')
            ->assertStatus(301);

        $this->get('/product-tag/omega-3?per_row=3&shop_view=list')
            ->assertRedirect('/categories/vitamins')
            ->assertStatus(301);

        $this->get('/compare')
            ->assertRedirect('/shop')
            ->assertStatus(301);

        $this->get('/public/product/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertRedirect('/product/kevin-levrone-gold-iso-2-kg-66-servings')
            ->assertStatus(301);

        $this->get('/sitemapindex.xml')
            ->assertRedirect('/sitemap.xml')
            ->assertStatus(301);

        $this->get('/sitemap.rss')
            ->assertRedirect('/sitemap.xml')
            ->assertStatus(301);
    }

    public function test_dead_wordpress_paths_return_410_and_unknown_routes_return_404(): void
    {
        $this->get('/wp-content/uploads/test.jpg')
            ->assertStatus(410)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/trust.php?sitemap.xml')
            ->assertStatus(410);

        $this->get('/nonexistent-random-page-xyz')
            ->assertStatus(404)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get('/wishlist')
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
