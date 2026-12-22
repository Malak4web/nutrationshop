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
import CalculatorPage from '../pages/CalculatorPage.vue';
import StackBuilderPage from '../pages/StackBuilderPage.vue';
import TrackOrderPage from '../pages/TrackOrderPage.vue';
import WishlistPage from '../pages/WishlistPage.vue';
import AboutContactPage from '../pages/AboutContactPage.vue';
import { useStore } from '../store/useStore';

const routes = [
    { path: '/', alias: ['/ar', '/ar/'], name: 'home', component: HomePage, meta: { title: 'NUTRITION SHOP — Strength Starts Here | Original Supplements Egypt', titleAr: 'نيوترشن شوب مصر — مكملات غذائية أصلية 100% بأفضل سعر' } },
    { path: '/shop', alias: ['/ar/shop'], name: 'shop', component: ShopPage, meta: { title: 'Shop All Supplements in Egypt | NUTRITION SHOP', titleAr: 'تصفح كل المكملات الغذائية الأصلية في مصر | NUTRITION SHOP' } },
    { path: '/categories', alias: ['/ar/categories'], name: 'categories', component: CategoriesPage, meta: { title: 'All Supplement Categories | NUTRITION SHOP Egypt', titleAr: 'جميع تصنيفات المكملات الغذائية في مصر | NUTRITION SHOP' } },
    { path: '/categories/:slug', alias: ['/ar/categories/:slug'], name: 'category-detail', component: CategoryDetailPage, meta: { title: 'Category | NUTRITION SHOP Egypt' } },
    { path: '/product/:slug', alias: ['/ar/product/:slug'], name: 'product-detail', component: ProductDetailPage, meta: { title: 'Supplement Details | NUTRITION SHOP Egypt' } },
    { path: '/brands', alias: ['/ar/brands'], name: 'brands', component: BrandsPage, meta: { title: 'Authentic Supplement Brands in Egypt | NUTRITION SHOP', titleAr: 'البراندات الأصلية للمكملات في مصر | NUTRITION SHOP' } },
    { path: '/brands/:slug', alias: ['/ar/brands/:slug'], name: 'brand-detail', component: BrandDetailPage, meta: { title: 'Brand | NUTRITION SHOP Egypt' } },
    { path: '/guides', alias: ['/ar/guides'], name: 'guides', component: GuidesPage, meta: { title: 'Egypt Supplement Buying Guides (2026) | NUTRITION SHOP', titleAr: 'أدلة شراء ومقارنة المكملات في مصر 2026 | NUTRITION SHOP' } },
    { path: '/guides/:slug', alias: ['/ar/guides/:slug'], name: 'guide-detail', component: GuideDetailPage, meta: { title: 'Buying Guide | NUTRITION SHOP Egypt' } },
    { path: '/calculator', alias: ['/ar/calculator'], name: 'calculator', component: CalculatorPage, meta: { title: 'Daily Protein, Calorie & Creatine Calculator | NUTRITION SHOP Egypt', titleAr: 'حاسبة البروتين والسعرات والكرياتين اليومية | NUTRITION SHOP مصر' } },
    { path: '/stack-builder', alias: ['/ar/stack-builder'], name: 'stack-builder', component: StackBuilderPage, meta: { title: 'Build Your Custom Supplement Stack (-10%) | NUTRITION SHOP', titleAr: 'صمّم كورس المكملات الخاص بك بخصم 10% | NUTRITION SHOP' } },
    { path: '/track-order', alias: ['/ar/track-order'], name: 'track-order', component: TrackOrderPage, meta: { title: 'Track Your Order | NUTRITION SHOP Egypt', titleAr: 'تتبع طلبك | NUTRITION SHOP مصر' } },
    { path: '/wishlist', alias: ['/ar/wishlist'], name: 'wishlist', component: WishlistPage, meta: { title: 'Saved Wishlist | NUTRITION SHOP', titleAr: 'المفضلة | NUTRITION SHOP' } },
    { path: '/contact', alias: ['/ar/contact'], name: 'contact', component: AboutContactPage, meta: { title: '24/7 Support & Authenticity Guarantee | NUTRITION SHOP Egypt', titleAr: 'الدعم الفني 24/7 وضمان الأصالة 100% | NUTRITION SHOP مصر' } },
    { path: '/return-policy', alias: ['/ar/return-policy', '/refund-policy'], name: 'return-policy', component: AboutContactPage, meta: { title: '14-Day Return, Exchange & Refund Policy | NUTRITION SHOP Egypt', titleAr: 'سياسة الاسترجاع والاستبدال (14 يوماً) | NUTRITION SHOP مصر' } },
    {
        path: '/admin',
        name: 'admin',
        component: () => import('../pages/AdminPage.vue'),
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
    const { state, setLang } = useStore();
    const isArPath = to.path === '/ar' || to.path.startsWith('/ar/');
    if (isArPath && state.lang !== 'ar') {
        setLang('ar');
    }

    if (state.lang === 'ar' && to.meta?.titleAr) {
        document.title = to.meta.titleAr;
    } else if (to.meta?.title) {
        document.title = to.meta.title;
    }
});

export default router;
