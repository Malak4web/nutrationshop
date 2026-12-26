<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import {
    LayoutDashboard,
    ShoppingBag,
    UserCheck,
    Package,
    LayoutGrid,
    Sliders,
    Tag,
    Star,
    Users,
    ShieldCheck,
    UserCog,
    History,
    Settings,
    Truck,
    RefreshCw,
    ExternalLink,
    LogOut,
    Globe,
    Plus,
} from 'lucide-vue-next';
import { useAdminStore } from './useAdminStore';
import AdminOverviewTab from './tabs/AdminOverviewTab.vue';
import AdminOrdersTab from './tabs/AdminOrdersTab.vue';
import AdminProductsTab from './tabs/AdminProductsTab.vue';
import AdminCategoriesTab from './tabs/AdminCategoriesTab.vue';
import AdminAttributesTab from './tabs/AdminAttributesTab.vue';
import AdminCustomersTab from './tabs/AdminCustomersTab.vue';
import AdminCouponsTab from './tabs/AdminCouponsTab.vue';
import AdminReviewsTab from './tabs/AdminReviewsTab.vue';
import AdminSubscribersTab from './tabs/AdminSubscribersTab.vue';
import AdminRolesTab from './tabs/AdminRolesTab.vue';
import AdminTeamTab from './tabs/AdminTeamTab.vue';
import AdminActivityTab from './tabs/AdminActivityTab.vue';
import AdminShippingTab from './tabs/AdminShippingTab.vue';
import AdminSettingsTab from './tabs/AdminSettingsTab.vue';

const { adminState, storeState, t, can, canAny, loadOverview, logout, toggleLang } = useAdminStore();

const productsTabRef = ref(null);

const navGroups = computed(() => {
    const groups = [
        {
            title: t('الرئيسية', 'Core'),
            items: [
                { id: 'overview', label: t('نظرة عامة', 'Overview'), icon: LayoutDashboard, perm: ['dashboard.view'] },
            ],
        },
        {
            title: t('المبيعات والعملاء', 'Sales & CRM'),
            items: [
                { id: 'orders', label: t('الطلبات', 'Orders'), icon: ShoppingBag, badge: adminState.kpis.pending_orders || 0, badgeTone: 'amber', perm: ['orders.view'] },
                { id: 'customers', label: t('العملاء (CRM)', 'Customers'), icon: UserCheck, badge: adminState.customers.length, perm: ['customers.view'] },
                { id: 'reviews', label: t('التقييمات', 'Reviews'), icon: Star, badge: adminState.reviews.length, perm: ['reviews.view'] },
            ],
        },
        {
            title: t('الكتالوج والمخزون', 'Catalog'),
            items: [
                { id: 'products', label: t('المنتجات', 'Products'), icon: Package, badge: adminState.products.length, perm: ['products.view'] },
                { id: 'attributes', label: t('خصائص المنتجات', 'Attributes'), icon: Sliders, badge: adminState.attributes.length, perm: ['products.view', 'categories.view'] },
                { id: 'categories', label: t('التصنيفات', 'Categories'), icon: LayoutGrid, badge: adminState.categories.length, perm: ['categories.view', 'products.view'] },
            ],
        },
        {
            title: t('التسويق', 'Marketing'),
            items: [
                { id: 'coupons', label: t('أكواد الخصم', 'Promo Codes'), icon: Tag, badge: adminState.coupons.length, perm: ['coupons.view'] },
                { id: 'subscribers', label: t('نادي VIP', 'VIP Club'), icon: Users, badge: adminState.subscribers.length, perm: ['subscribers.view'] },
            ],
        },
        {
            title: t('الصلاحيات والنظام', 'Security & System'),
            items: [
                { id: 'roles', label: t('الأدوار والصلاحيات', 'Roles & Permissions'), icon: ShieldCheck, badge: adminState.roles.length, perm: ['roles.view'] },
                { id: 'team', label: t('الفريق والموظفين', 'Team & Staff'), icon: UserCog, badge: adminState.team.length, perm: ['admins.view'] },
                { id: 'activity', label: t('سجل النشاطات', 'Activity Log'), icon: History, perm: ['activity.view'] },
                { id: 'shipping', label: t('الشحن والمحافظات', 'Shipping & Zones'), icon: Truck, perm: ['settings.view'] },
                { id: 'settings', label: t('إعدادات المتجر', 'Store Settings'), icon: Settings, perm: ['settings.view', 'dashboard.view'] },
            ],
        },
    ];

    return groups
        .map((g) => ({
            ...g,
            items: g.items.filter((it) => canAny(it.perm)),
        }))
        .filter((g) => g.items.length > 0);
});

const currentTitle = computed(() => {
    for (const g of navGroups.value) {
        const hit = g.items.find((i) => i.id === adminState.activeSection);
        if (hit) return hit.label;
    }
    return t('لوحة التحكم', 'Dashboard');
});

const quickAddProduct = () => {
    adminState.activeSection = 'products';
    setTimeout(() => {
        productsTabRef.value?.openCreate?.();
    }, 60);
};
</script>

<template>
    <div class="min-h-screen bg-[#F3F5F8] flex">
        <!-- Enterprise Dark Sidebar -->
        <aside class="w-68 bg-[#0D0F13] text-white flex flex-col justify-between p-4 shrink-0 sticky top-0 h-screen overflow-y-auto">
            <div class="space-y-5">
                <!-- Brand -->
                <div class="flex items-center gap-2.5 pb-4 border-b border-white/10">
                    <img :src="storeState.store.logo" class="h-10 w-10 bg-white rounded-xl p-1 object-contain" />
                    <div class="min-w-0">
                        <div class="font-display font-extrabold text-base leading-none truncate">
                            NUTRITION <span class="text-[#FE831C]">ADMIN</span>
                        </div>
                        <div class="text-[10px] text-slate-400 uppercase tracking-widest mt-1">
                            {{ adminState.admin?.role?.name || 'Command Center' }}
                        </div>
                    </div>
                </div>

                <!-- Permission-Filtered Nav Groups -->
                <nav class="space-y-4">
                    <div v-for="group in navGroups" :key="group.title" class="space-y-1">
                        <div class="px-3 text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                            {{ group.title }}
                        </div>
                        <button
                            v-for="item in group.items"
                            :key="item.id"
                            type="button"
                            @click="adminState.activeSection = item.id"
                            class="w-full px-3 py-2.5 rounded-xl text-xs font-bold flex items-center justify-between gap-2 cursor-pointer transition-all"
                            :class="
                                adminState.activeSection === item.id
                                    ? 'bg-[#FE831C] text-[#0D0F13] shadow-lg shadow-[#FE831C]/20'
                                    : 'text-slate-300 hover:bg-white/8 hover:text-white'
                            "
                        >
                            <span class="flex items-center gap-2.5 truncate">
                                <component :is="item.icon" class="w-4 h-4 shrink-0" />
                                <span class="truncate">{{ item.label }}</span>
                            </span>
                            <span
                                v-if="item.badge"
                                class="px-1.5 py-0.5 rounded-md text-[10px] font-extrabold tabular-nums"
                                :class="
                                    adminState.activeSection === item.id
                                        ? 'bg-[#0D0F13]/20 text-[#0D0F13]'
                                        : item.badgeTone === 'amber'
                                            ? 'bg-amber-500 text-[#0D0F13]'
                                            : 'bg-white/10 text-slate-300'
                                "
                            >
                                {{ item.badge }}
                            </span>
                        </button>
                    </div>
                </nav>
            </div>

            <!-- Sidebar Footer -->
            <div class="space-y-2 pt-4 border-t border-white/10 mt-6">
                <div class="px-3 py-2 rounded-xl bg-white/6 text-[11px]">
                    <div class="font-extrabold text-white truncate">{{ adminState.admin?.name }}</div>
                    <div class="text-[10px] text-slate-400 truncate" dir="ltr">{{ adminState.admin?.email }}</div>
                </div>
                <RouterLink
                    to="/"
                    class="w-full px-3 py-2.5 rounded-xl bg-white/8 hover:bg-white/15 text-xs font-bold flex items-center gap-2.5 text-slate-200 transition-colors"
                >
                    <ExternalLink class="w-4 h-4 text-[#FE831C]" />
                    <span>{{ t('عرض المتجر', 'Open Storefront') }}</span>
                </RouterLink>
                <button
                    type="button"
                    @click="logout"
                    class="w-full px-3 py-2.5 rounded-xl hover:bg-rose-500/20 text-rose-400 text-xs font-bold flex items-center gap-2.5 cursor-pointer transition-colors"
                >
                    <LogOut class="w-4 h-4" />
                    <span>{{ t('تسجيل الخروج', 'Sign Out') }}</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Command Bar -->
            <header class="sticky top-0 z-20 bg-white/92 backdrop-blur-xl border-b border-slate-200 px-6 h-16 flex items-center justify-between gap-4">
                <div>
                    <h1 class="font-display font-extrabold text-xl text-[#0D0F13]">{{ currentTitle }}</h1>
                </div>
                <div class="flex items-center gap-2.5">
                    <button
                        v-if="can('products.create')"
                        type="button"
                        @click="quickAddProduct"
                        class="h-9 px-3.5 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
                    >
                        <Plus class="w-4 h-4" />
                        <span>{{ t('منتج جديد', 'Add Product') }}</span>
                    </button>
                    <button
                        type="button"
                        @click="toggleLang"
                        class="h-9 px-3 rounded-xl bg-[#E1EBFF] text-[#1C61E7] text-xs font-extrabold flex items-center gap-1.5 cursor-pointer"
                    >
                        <Globe class="w-3.5 h-3.5" />
                        <span>{{ storeState.lang === 'en' ? 'عربي' : 'EN' }}</span>
                    </button>
                    <button
                        type="button"
                        @click="loadOverview"
                        class="h-9 px-3 rounded-xl bg-white border border-slate-200 hover:border-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
                    >
                        <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': adminState.loading }" />
                        <span>{{ t('تحديث', 'Refresh') }}</span>
                    </button>
                </div>
            </header>

            <!-- Active Tab Body -->
            <main class="flex-1 p-6 max-w-7xl w-full mx-auto">
                <AdminOverviewTab v-if="adminState.activeSection === 'overview'" @navigate="adminState.activeSection = $event" />
                <AdminOrdersTab v-else-if="adminState.activeSection === 'orders'" />
                <AdminProductsTab v-else-if="adminState.activeSection === 'products'" ref="productsTabRef" />
                <AdminAttributesTab v-else-if="adminState.activeSection === 'attributes'" />
                <AdminCategoriesTab v-else-if="adminState.activeSection === 'categories'" />
                <AdminCustomersTab v-else-if="adminState.activeSection === 'customers'" />
                <AdminCouponsTab v-else-if="adminState.activeSection === 'coupons'" />
                <AdminReviewsTab v-else-if="adminState.activeSection === 'reviews'" />
                <AdminSubscribersTab v-else-if="adminState.activeSection === 'subscribers'" />
                <AdminRolesTab v-else-if="adminState.activeSection === 'roles'" />
                <AdminTeamTab v-else-if="adminState.activeSection === 'team'" />
                <AdminActivityTab v-else-if="adminState.activeSection === 'activity'" />
                <AdminShippingTab v-else-if="adminState.activeSection === 'shipping'" />
                <AdminSettingsTab v-else-if="adminState.activeSection === 'settings'" />
            </main>
        </div>
    </div>
</template>
