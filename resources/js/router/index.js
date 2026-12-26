import { createRouter, createWebHistory } from 'vue-router';
import HomePage from '../pages/HomePage.vue';
import { useStore } from '../store/useStore';

const routes = [
    { path: '/', alias: ['/ar', '/ar/'], name: 'home', component: HomePage, meta: { title: 'NUTRITION SHOP — Strength Starts Here | Original Supplements Egypt', titleAr: 'نيوترشن شوب مصر — مكملات غذائية أصلية 100% بأفضل سعر' } },
    { path: '/shop', alias: ['/ar/shop'], name: 'shop', component: () => import('../pages/ShopPage.vue'), meta: { title: 'Shop All Supplements in Egypt | NUTRITION SHOP', titleAr: 'تصفح كل المكملات الغذائية الأصلية في مصر | NUTRITION SHOP' } },
    { path: '/categories', alias: ['/ar/categories'], name: 'categories', component: () => import('../pages/CategoriesPage.vue'), meta: { title: 'All Supplement Categories | NUTRITION SHOP Egypt', titleAr: 'جميع تصنيفات المكملات الغذائية في مصر | NUTRITION SHOP' } },
    { path: '/categories/:slug', alias: ['/ar/categories/:slug'], name: 'category-detail', component: () => import('../pages/CategoryDetailPage.vue'), meta: { title: 'Category | NUTRITION SHOP Egypt' } },
    { path: '/product/:slug', alias: ['/ar/product/:slug'], name: 'product-detail', component: () => import('../pages/ProductDetailPage.vue'), meta: { title: 'Supplement Details | NUTRITION SHOP Egypt' } },
    { path: '/brands', alias: ['/ar/brands'], name: 'brands', component: () => import('../pages/BrandsPage.vue'), meta: { title: 'Authentic Supplement Brands in Egypt | NUTRITION SHOP', titleAr: 'البراندات الأصلية للمكملات في مصر | NUTRITION SHOP' } },
    { path: '/brands/:slug', alias: ['/ar/brands/:slug'], name: 'brand-detail', component: () => import('../pages/BrandDetailPage.vue'), meta: { title: 'Brand | NUTRITION SHOP Egypt' } },
    { path: '/guides', alias: ['/ar/guides'], name: 'guides', component: () => import('../pages/GuidesPage.vue'), meta: { title: 'Egypt Supplement Buying Guides (2026) | NUTRITION SHOP', titleAr: 'أدلة شراء ومقارنة المكملات في مصر 2026 | NUTRITION SHOP' } },
    { path: '/guides/:slug', alias: ['/ar/guides/:slug'], name: 'guide-detail', component: () => import('../pages/GuideDetailPage.vue'), meta: { title: 'Buying Guide | NUTRITION SHOP Egypt' } },
    { path: '/calculator', alias: ['/ar/calculator'], name: 'calculator', component: () => import('../pages/CalculatorPage.vue'), meta: { title: 'Daily Protein, Calorie & Creatine Calculator | NUTRITION SHOP Egypt', titleAr: 'حاسبة البروتين والسعرات والكرياتين اليومية | NUTRITION SHOP مصر' } },
    { path: '/stack-builder', alias: ['/ar/stack-builder'], name: 'stack-builder', component: () => import('../pages/StackBuilderPage.vue'), meta: { title: 'Build Your Custom Supplement Stack (-10%) | NUTRITION SHOP', titleAr: 'صمّم كورس المكملات الخاص بك بخصم 10% | NUTRITION SHOP' } },
    { path: '/checkout', alias: ['/ar/checkout'], name: 'checkout', component: () => import('../pages/CheckoutPage.vue'), meta: { title: 'Express Checkout | NUTRITION SHOP Egypt', titleAr: 'إتمام الطلب والدفع | NUTRITION SHOP مصر' } },
    { path: '/checkout/success/:orderNumber', alias: ['/ar/checkout/success/:orderNumber'], name: 'checkout-success', component: () => import('../pages/OrderSuccessPage.vue'), meta: { title: 'Order Confirmed | NUTRITION SHOP Egypt', titleAr: 'تم تأكيد طلبك بنجاح | NUTRITION SHOP مصر' } },
    { path: '/track-order', alias: ['/ar/track-order'], name: 'track-order', component: () => import('../pages/TrackOrderPage.vue'), meta: { title: 'Track Your Order | NUTRITION SHOP Egypt', titleAr: 'تتبع طلبك | NUTRITION SHOP مصر' } },
    { path: '/wishlist', alias: ['/ar/wishlist'], name: 'wishlist', component: () => import('../pages/WishlistPage.vue'), meta: { title: 'Saved Wishlist | NUTRITION SHOP', titleAr: 'المفضلة | NUTRITION SHOP' } },
    { path: '/contact', alias: ['/ar/contact'], name: 'contact', component: () => import('../pages/AboutContactPage.vue'), meta: { title: '24/7 Support & Authenticity Guarantee | NUTRITION SHOP Egypt', titleAr: 'الدعم الفني 24/7 وضمان الأصالة 100% | NUTRITION SHOP مصر' } },
    { path: '/return-policy', alias: ['/ar/return-policy', '/refund-policy'], name: 'return-policy', component: () => import('../pages/AboutContactPage.vue'), meta: { title: '14-Day Return, Exchange & Refund Policy | NUTRITION SHOP Egypt', titleAr: 'سياسة الاسترجاع والاستبدال (14 يوماً) | NUTRITION SHOP مصر' } },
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

    // Track SPA virtual page views for GA4 / GTM / Meta Pixel
    if (typeof window !== 'undefined') {
        if (typeof window.gtag === 'function') {
            window.gtag('event', 'page_view', {
                page_path: to.fullPath,
                page_title: document.title,
                page_location: window.location.href,
            });
        }
        if (Array.isArray(window.dataLayer)) {
            window.dataLayer.push({
                event: 'virtual_page_view',
                page_path: to.fullPath,
                page_title: document.title,
            });
        }
        if (typeof window.fbq === 'function') {
            window.fbq('track', 'PageView');
        }
    }
});

export default router;
