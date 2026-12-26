<script setup>
import { ref, computed } from 'vue';
import {
    LayoutDashboard,
    ShoppingBag,
    Package,
    UserCheck,
    Grid,
    ChevronLeft,
    Globe,
    RefreshCw,
} from 'lucide-vue-next';
import { useAdminStore } from '../admin/useAdminStore';
import MobileAdminHome from './screens/MobileAdminHome.vue';
import MobileAdminOrders from './screens/MobileAdminOrders.vue';
import MobileAdminProducts from './screens/MobileAdminProducts.vue';
import MobileAdminCustomers from './screens/MobileAdminCustomers.vue';
import MobileAdminMore from './screens/MobileAdminMore.vue';
import AdminCategoriesTab from '../admin/tabs/AdminCategoriesTab.vue';
import AdminAttributesTab from '../admin/tabs/AdminAttributesTab.vue';
import AdminCouponsTab from '../admin/tabs/AdminCouponsTab.vue';
import AdminReviewsTab from '../admin/tabs/AdminReviewsTab.vue';
import AdminSubscribersTab from '../admin/tabs/AdminSubscribersTab.vue';
import AdminRolesTab from '../admin/tabs/AdminRolesTab.vue';
import AdminTeamTab from '../admin/tabs/AdminTeamTab.vue';
import AdminActivityTab from '../admin/tabs/AdminActivityTab.vue';
import AdminShippingTab from '../admin/tabs/AdminShippingTab.vue';
import AdminSettingsTab from '../admin/tabs/AdminSettingsTab.vue';

const { adminState, storeState, t, can, loadOverview, toggleLang } = useAdminStore();

const primaryTabs = ['overview', 'orders', 'products', 'customers', 'more'];
const productsScreenRef = ref(null);

const isSubScreen = computed(() => !primaryTabs.includes(adminState.activeSection));

const headerTitle = computed(() => {
    switch (adminState.activeSection) {
        case 'overview': return t('لوحة الإدارة', 'Admin Hub');
        case 'orders': return t('الطلبات', 'Orders');
        case 'products': return t('المنتجات والمخزون', 'Products');
        case 'customers': return t('العملاء (CRM)', 'Customers');
        case 'more': return t('المزيد والإعدادات', 'More & Tools');
        case 'attributes': return t('خصائص المنتجات', 'Dynamic Attributes');
        case 'categories': return t('التصنيفات', 'Categories');
        case 'coupons': return t('أكواد الخصم', 'Promo Codes');
        case 'reviews': return t('التقييمات', 'Reviews');
        case 'subscribers': return t('نادي VIP', 'VIP Club');
        case 'roles': return t('الأدوار والصلاحيات', 'Roles & RBAC');
        case 'team': return t('الفريق والموظفين', 'Team & Staff');
        case 'activity': return t('سجل النشاطات', 'Activity Log');
        case 'shipping': return t('الشحن والمحافظات', 'Shipping & Zones');
        case 'settings': return t('إعدادات المتجر', 'Store Settings');
        default: return t('لوحة الإدارة', 'Admin');
    }
});

const handleQuickAddProduct = () => {
    adminState.activeSection = 'products';
    setTimeout(() => {
        productsScreenRef.value?.openCreate?.();
    }, 60);
};
</script>

<template>
    <div class="min-h-screen bg-[#F3F5F8] text-[#0D0F13] flex flex-col">
        <!-- NATIVE MOBILE ADMIN TOP APP BAR -->
        <header class="sticky top-0 z-30 bg-white/94 backdrop-blur-xl border-b border-slate-200/80 px-4 h-15 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <button
                    v-if="isSubScreen"
                    type="button"
                    @click="adminState.activeSection = 'more'"
                    class="w-9 h-9 rounded-full bg-[#F3F5F8] text-[#0D0F13] flex items-center justify-center active:scale-90 shrink-0"
                    aria-label="Back"
                >
                    <ChevronLeft class="w-5 h-5 rtl:rotate-180" />
                </button>
                <img
                    v-else
                    :src="storeState.store.logo"
                    alt="Admin"
                    class="w-9 h-9 rounded-xl bg-[#0D0F13] p-1 object-contain shrink-0"
                />
                <div class="min-w-0 leading-tight">
                    <h1 class="font-display font-extrabold text-base text-[#0D0F13] truncate">
                        {{ headerTitle }}
                    </h1>
                    <div v-if="!isSubScreen" class="text-[10px] font-bold text-[#FE831C] truncate">
                        {{ adminState.admin?.role?.name || 'Admin App' }}
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="loadOverview"
                    class="w-9 h-9 rounded-full bg-[#F3F5F8] text-[#0D0F13] flex items-center justify-center active:scale-90"
                    :aria-label="t('تحديث', 'Refresh')"
                >
                    <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': adminState.loading }" />
                </button>
                <button
                    type="button"
                    @click="toggleLang"
                    class="h-9 px-2.5 rounded-full bg-[#E1EBFF] text-[#1C61E7] text-[11px] font-extrabold flex items-center gap-1 active:scale-90"
                >
                    <Globe class="w-3.5 h-3.5" />
                    <span>{{ storeState.lang === 'en' ? 'عربي' : 'EN' }}</span>
                </button>
            </div>
        </header>

        <!-- MOBILE SCREEN CONTENT -->
        <main class="flex-1 pb-26">
            <MobileAdminHome
                v-if="adminState.activeSection === 'overview'"
                @navigate="adminState.activeSection = $event"
                @quick-add-product="handleQuickAddProduct"
            />
            <MobileAdminOrders v-else-if="adminState.activeSection === 'orders'" />
            <MobileAdminProducts v-else-if="adminState.activeSection === 'products'" ref="productsScreenRef" />
            <MobileAdminCustomers v-else-if="adminState.activeSection === 'customers'" />
            <MobileAdminMore v-else-if="adminState.activeSection === 'more'" @open-sub="adminState.activeSection = $event" />

            <!-- Dedicated Sub-Screens Wrapper (Touch-Padded) -->
            <div v-else class="px-4 py-4">
                <AdminAttributesTab v-if="adminState.activeSection === 'attributes'" />
                <AdminCategoriesTab v-else-if="adminState.activeSection === 'categories'" />
                <AdminCouponsTab v-else-if="adminState.activeSection === 'coupons'" />
                <AdminReviewsTab v-else-if="adminState.activeSection === 'reviews'" />
                <AdminSubscribersTab v-else-if="adminState.activeSection === 'subscribers'" />
                <AdminRolesTab v-else-if="adminState.activeSection === 'roles'" />
                <AdminTeamTab v-else-if="adminState.activeSection === 'team'" />
                <AdminActivityTab v-else-if="adminState.activeSection === 'activity'" />
                <AdminShippingTab v-else-if="adminState.activeSection === 'shipping'" />
                <AdminSettingsTab v-else-if="adminState.activeSection === 'settings'" />
            </div>
        </main>

        <!-- FLOATING NATIVE ADMIN APP BOTTOM DOCK (5 Primary Tabs) -->
        <nav
            aria-label="Mobile Admin Navigation"
            class="fixed bottom-3 inset-x-3 z-40 bg-[#0D0F13]/96 backdrop-blur-xl rounded-[26px] border border-white/12 shadow-[0_14px_36px_rgba(13,15,19,0.45)] px-1.5 py-2"
        >
            <div class="grid grid-cols-5 items-center">
                <button
                    type="button"
                    @click="adminState.activeSection = 'overview'"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all"
                    :class="adminState.activeSection === 'overview' ? 'bg-white/12 text-[#FE831C]' : 'text-slate-400'"
                >
                    <LayoutDashboard class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ t('الرئيسية', 'Home') }}</span>
                </button>

                <button
                    type="button"
                    :disabled="!can('orders.view')"
                    @click="can('orders.view') && (adminState.activeSection = 'orders')"
                    class="relative flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all disabled:opacity-35"
                    :class="adminState.activeSection === 'orders' ? 'bg-white/12 text-[#FE831C]' : 'text-slate-400'"
                >
                    <div class="relative">
                        <ShoppingBag class="w-5 h-5" />
                        <span
                            v-if="adminState.kpis.pending_orders > 0"
                            class="absolute -top-1.5 -end-2 min-w-4 h-4 px-1 rounded-full bg-amber-400 text-[#0D0F13] text-[9px] font-extrabold flex items-center justify-center tabular-nums"
                        >
                            {{ adminState.kpis.pending_orders }}
                        </span>
                    </div>
                    <span class="text-[10px] font-bold">{{ t('الطلبات', 'Orders') }}</span>
                </button>

                <button
                    type="button"
                    :disabled="!can('products.view')"
                    @click="can('products.view') && (adminState.activeSection = 'products')"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all disabled:opacity-35"
                    :class="adminState.activeSection === 'products' ? 'bg-white/12 text-[#FE831C]' : 'text-slate-400'"
                >
                    <Package class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ t('المنتجات', 'Items') }}</span>
                </button>

                <button
                    type="button"
                    :disabled="!can('customers.view')"
                    @click="can('customers.view') && (adminState.activeSection = 'customers')"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all disabled:opacity-35"
                    :class="adminState.activeSection === 'customers' ? 'bg-white/12 text-[#FE831C]' : 'text-slate-400'"
                >
                    <UserCheck class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ t('العملاء', 'CRM') }}</span>
                </button>

                <button
                    type="button"
                    @click="adminState.activeSection = 'more'"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all"
                    :class="adminState.activeSection === 'more' || isSubScreen ? 'bg-[#FE831C] text-[#0D0F13]' : 'text-slate-400'"
                >
                    <Grid class="w-5 h-5" />
                    <span class="text-[10px] font-extrabold">{{ t('المزيد', 'More') }}</span>
                </button>
            </div>
        </nav>
    </div>
</template>
