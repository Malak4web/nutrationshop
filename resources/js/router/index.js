import { createRouter, createWebHistory } from 'vue-router';
import HomePage from '../pages/HomePage.vue';
import ShopPage from '../pages/ShopPage.vue';
import CategoriesPage from '../pages/CategoriesPage.vue';
import CategoryDetailPage from '../pages/CategoryDetailPage.vue';
import ProductDetailPage from '../pages/ProductDetailPage.vue';
import StackBuilderPage from '../pages/StackBuilderPage.vue';
import TrackOrderPage from '../pages/TrackOrderPage.vue';
import WishlistPage from '../pages/WishlistPage.vue';
import AboutContactPage from '../pages/AboutContactPage.vue';
import AdminPage from '../pages/AdminPage.vue';

const routes = [
    { path: '/', name: 'home', component: HomePage, meta: { title: 'NUTRITION SHOP — Strength Starts Here | Original Supplements Egypt' } },
    { path: '/shop', name: 'shop', component: ShopPage, meta: { title: 'Shop All Supplements in Egypt | NUTRITION SHOP' } },
    { path: '/categories', name: 'categories', component: CategoriesPage, meta: { title: 'All Supplement Categories | NUTRITION SHOP Egypt' } },
    { path: '/categories/:slug', name: 'category-detail', component: CategoryDetailPage, meta: { title: 'Category | NUTRITION SHOP Egypt' } },
    { path: '/product/:slug', name: 'product-detail', component: ProductDetailPage, meta: { title: 'Supplement Details | NUTRITION SHOP Egypt' } },
    { path: '/stack-builder', name: 'stack-builder', component: StackBuilderPage, meta: { title: 'Build Your Custom Supplement Stack (-10%) | NUTRITION SHOP' } },
    { path: '/track-order', name: 'track-order', component: TrackOrderPage, meta: { title: 'Track Your Order | NUTRITION SHOP Egypt' } },
    { path: '/wishlist', name: 'wishlist', component: WishlistPage, meta: { title: 'Saved Wishlist | NUTRITION SHOP' } },
    { path: '/contact', name: 'contact', component: AboutContactPage, meta: { title: '24/7 Support & Authenticity Guarantee | NUTRITION SHOP Egypt' } },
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
