<script setup>
import { onMounted, watch, defineAsyncComponent } from 'vue';
import { useViewport } from '../composables/useViewport';
import { useAdminStore } from '../admin/useAdminStore';
import AdminLoginScreen from '../admin/components/AdminLoginScreen.vue';

const DesktopAdminShell = defineAsyncComponent(() => import('../admin/DesktopAdminShell.vue'));
const MobileAdminAppShell = defineAsyncComponent(() => import('../admin-mobile/MobileAdminAppShell.vue'));

const { isMobile } = useViewport();
const { adminState, isAuthed, loadOverview, can } = useAdminStore();

const ensureValidSection = () => {
    if (!adminState.admin) return;
    if (adminState.activeSection === 'overview' && !can('dashboard.view')) {
        const order = [
            ['orders', 'orders.view'],
            ['products', 'products.view'],
            ['customers', 'customers.view'],
            ['categories', 'categories.view'],
            ['coupons', 'coupons.view'],
            ['reviews', 'reviews.view'],
            ['roles', 'roles.view'],
            ['team', 'admins.view'],
            ['settings', 'settings.view'],
        ];
        const firstAllowed = order.find(([, perm]) => can(perm));
        if (firstAllowed) {
            adminState.activeSection = firstAllowed[0];
        }
    }
};

watch(
    () => adminState.admin,
    () => ensureValidSection(),
    { immediate: true }
);

onMounted(() => {
    if (isAuthed.value && !adminState.bootstrapped) {
        loadOverview();
    }
});
</script>

<template>
    <!-- 1. SECURE ADMIN LOGIN GATE -->
    <AdminLoginScreen v-if="!isAuthed" />

    <!-- 2. COMPLETELY INDEPENDENT NATIVE MOBILE ADMIN APP (< 768px) -->
    <MobileAdminAppShell v-else-if="isMobile" />

    <!-- 3. ENTERPRISE DESKTOP ADMIN PORTAL (>= 768px) -->
    <DesktopAdminShell v-else />
</template>
