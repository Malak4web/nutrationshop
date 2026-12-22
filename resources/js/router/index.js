import { createRouter, createWebHistory } from 'vue-router';
import HomePage from '../pages/HomePage.vue';
import ShopPage from '../pages/ShopPage.vue';
import CategoriesPage from '../pages/CategoriesPage.vue';
import CategoryDetailPage from '../pages/CategoryDetailPage.vue';
import ProductDetailPage from '../pages/ProductDetailPage.vue';
import BrandsPage from '../pages/BrandsPage.vue';
import BrandDetailPage from '../pages/BrandDetailPage.vue';
import GuidesPage from '../pages/GuidesPage.vue';
import GuideDetailPage from '../pages/GuideDetailPage.vue';
import StackBuilderPage from '../pages/StackBuilderPage.vue';
import TrackOrderPage from '../pages/TrackOrderPage.vue';
import WishlistPage from '../pages/WishlistPage.vue';
import AboutContactPage from '../pages/AboutContactPage.vue';
import AdminPage from '../pages/AdminPage.vue';

const routes = [
    { path: '/', alias: ['/ar', '/ar/'], name: 'home', component: HomePage, meta: { title: 'NUTRITION SHOP — Strength Starts Here | Original Supplements Egypt' } },
    { path: '/shop', alias: ['/ar/shop'], name: 'shop', component: ShopPage, meta: { title: 'Shop All Supplements in Egypt | NUTRITION SHOP' } },
    { path: '/categories', alias: ['/ar/categories'], name: 'categories', component: CategoriesPage, meta: { title: 'All Supplement Categories | NUTRITION SHOP Egypt' } },
    { path: '/categories/:slug', alias: ['/ar/categories/:slug'], name: 'category-detail', component: CategoryDetailPage, meta: { title: 'Category | NUTRITION SHOP Egypt' } },
    { path: '/product/:slug', alias: ['/ar/product/:slug'], name: 'product-detail', component: ProductDetailPage, meta: { title: 'Supplement Details | NUTRITION SHOP Egypt' } },
    { path: '/brands', alias: ['/ar/brands'], name: 'brands', component: BrandsPage, meta: { title: 'Authentic Supplement Brands in Egypt | NUTRITION SHOP' } },
    { path: '/brands/:slug', alias: ['/ar/brands/:slug'], name: 'brand-detail', component: BrandDetailPage, meta: { title: 'Brand | NUTRITION SHOP Egypt' } },
    { path: '/guides', alias: ['/ar/guides'], name: 'guides', component: GuidesPage, meta: { title: 'Egypt Supplement Buying Guides (2026) | NUTRITION SHOP' } },
    { path: '/guides/:slug', alias: ['/ar/guides/:slug'], name: 'guide-detail', component: GuideDetailPage, meta: { title: 'Buying Guide | NUTRITION SHOP Egypt' } },
    { path: '/stack-builder', alias: ['/ar/stack-builder'], name: 'stack-builder', component: StackBuilderPage, meta: { title: 'Build Your Custom Supplement Stack (-10%) | NUTRITION SHOP' } },
    { path: '/track-order', alias: ['/ar/track-order'], name: 'track-order', component: TrackOrderPage, meta: { title: 'Track Your Order | NUTRITION SHOP Egypt' } },
    { path: '/wishlist', alias: ['/ar/wishlist'], name: 'wishlist', component: WishlistPage, meta: { title: 'Saved Wishlist | NUTRITION SHOP' } },
    { path: '/contact', alias: ['/ar/contact'], name: 'contact', component: AboutContactPage, meta: { title: '24/7 Support & Authenticity Guarantee | NUTRITION SHOP Egypt' } },
    { path: '/return-policy', alias: ['/ar/return-policy', '/refund-policy'], name: 'return-policy', component: AboutContactPage, meta: { title: '14-Day Return, Exchange & Refund Policy | NUTRITION SHOP Egypt' } },
    {
        path: '/admin',
        name: 'admin',
        component: AdminPage,
        meta: { layout: 'admin', title: 'Admin Portal — NUTRITION SHOP' },
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior() {
        return { top: 0, behavior: 'smooth' };
    },
});

router.afterEach((to) => {
    if (to.meta?.title) {
        document.title = to.meta.title;
    }
});

export default router;
