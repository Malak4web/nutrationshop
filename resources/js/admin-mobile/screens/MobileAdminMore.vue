<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import {
    ShieldCheck,
    UserCog,
    LayoutGrid,
    Sliders,
    Tag,
    Star,
    Users,
    History,
    Settings,
    Truck,
    ExternalLink,
    LogOut,
    ChevronRight,
} from 'lucide-vue-next';
import { useAdminStore } from '../../admin/useAdminStore';

const emit = defineEmits(['open-sub']);

const { adminState, t, canAny, logout } = useAdminStore();

const sections = computed(() => {
    const raw = [
        {
            title: t('الصلاحيات والفريق', 'Access & Team'),
            items: [
                { id: 'roles', label: t('الأدوار والصلاحيات (RBAC)', 'Roles & Permissions'), icon: ShieldCheck, color: 'bg-[#FE831C]/15 text-[#FE831C]', count: adminState.roles.length, perm: ['roles.view'] },
                { id: 'team', label: t('الفريق وحسابات الموظفين', 'Team & Staff'), icon: UserCog, color: 'bg-[#E1EBFF] text-[#1C61E7]', count: adminState.team.length, perm: ['admins.view'] },
                { id: 'activity', label: t('سجل النشاطات', 'Activity Audit Log'), icon: History, color: 'bg-slate-100 text-slate-700', perm: ['activity.view'] },
            ],
        },
        {
            title: t('إدارة المتجر والتسويق', 'Catalog & Marketing'),
            items: [
                { id: 'attributes', label: t('خصائص المنتجات (داينمك)', 'Dynamic Attributes'), icon: Sliders, color: 'bg-orange-100 text-[#FE831C]', count: adminState.attributes.length, perm: ['products.view', 'categories.view'] },
                { id: 'categories', label: t('التصنيفات', 'Categories'), icon: LayoutGrid, color: 'bg-emerald-100 text-emerald-700', count: adminState.categories.length, perm: ['categories.view', 'products.view'] },
                { id: 'coupons', label: t('أكواد الخصم', 'Promo Codes'), icon: Tag, color: 'bg-amber-100 text-amber-700', count: adminState.coupons.length, perm: ['coupons.view'] },
                { id: 'reviews', label: t('تقييمات المنتجات', 'Product Reviews'), icon: Star, color: 'bg-purple-100 text-purple-700', count: adminState.reviews.length, perm: ['reviews.view'] },
                { id: 'subscribers', label: t('مشتركي نادي VIP', 'VIP Club Subscribers'), icon: Users, color: 'bg-sky-100 text-sky-700', count: adminState.subscribers.length, perm: ['subscribers.view'] },
            ],
        },
        {
            title: t('الإعدادات', 'Configuration'),
            items: [
                { id: 'shipping', label: t('الشحن والمحافظات وطرق الدفع', 'Shipping Zones & Payments'), icon: Truck, color: 'bg-orange-100 text-[#FE831C]', perm: ['settings.view'] },
                { id: 'settings', label: t('إعدادات المتجر وكلمة المرور', 'Store Settings & Password'), icon: Settings, color: 'bg-slate-200 text-[#0D0F13]', perm: ['settings.view', 'dashboard.view'] },
            ],
        },
    ];

    return raw
        .map((g) => ({ ...g, items: g.items.filter((i) => canAny(i.perm)) }))
        .filter((g) => g.items.length > 0);
});
</script>

<template>
    <div class="px-4 py-4 space-y-5">
        <!-- Admin Identity Card -->
        <div class="rounded-3xl bg-[#0D0F13] text-white p-4 flex items-center gap-3.5 shadow-lg">
            <div class="w-12 h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-display font-extrabold text-xl flex items-center justify-center shrink-0">
                {{ (adminState.admin?.name || 'A').charAt(0).toUpperCase() }}
            </div>
            <div class="min-w-0 flex-1">
                <div class="font-extrabold text-sm truncate">{{ adminState.admin?.name }}</div>
                <div class="text-[11px] text-slate-400 truncate" dir="ltr">{{ adminState.admin?.email }}</div>
                <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-white/10 text-[#FE831C] text-[10px] font-extrabold">
                    {{ adminState.admin?.role?.name }}
                </span>
            </div>
        </div>

        <!-- Grouped iOS-Style Menu Lists -->
        <div v-for="group in sections" :key="group.title" class="space-y-2">
            <div class="text-[11px] font-extrabold uppercase text-slate-500 px-1">{{ group.title }}</div>
            <div class="bg-white rounded-3xl border border-slate-200/80 divide-y divide-slate-100 overflow-hidden">
                <button
                    v-for="item in group.items"
                    :key="item.id"
                    type="button"
                    @click="emit('open-sub', item.id)"
                    class="w-full p-3.5 flex items-center justify-between gap-3 active:bg-slate-50 transition-colors"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0" :class="item.color">
                            <component :is="item.icon" class="w-4.5 h-4.5" />
                        </div>
                        <span class="font-bold text-xs text-[#0D0F13] truncate">{{ item.label }}</span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span v-if="item.count !== undefined" class="px-2 py-0.5 rounded-full bg-[#F3F5F8] text-slate-600 text-[10px] font-extrabold tabular-nums">
                            {{ item.count }}
                        </span>
                        <ChevronRight class="w-4 h-4 text-slate-400 rtl:rotate-180" />
                    </div>
                </button>
            </div>
        </div>

        <!-- Storefront & Sign Out -->
        <div class="grid grid-cols-2 gap-2.5 pt-1">
            <RouterLink
                to="/"
                class="h-12 rounded-2xl bg-white border border-slate-200 text-[#0D0F13] font-extrabold text-xs flex items-center justify-center gap-2"
            >
                <ExternalLink class="w-4 h-4 text-[#FE831C]" />
                <span>{{ t('فتح المتجر', 'Open Store') }}</span>
            </RouterLink>
            <button
                type="button"
                @click="logout"
                class="h-12 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 font-extrabold text-xs flex items-center justify-center gap-2"
            >
                <LogOut class="w-4 h-4" />
                <span>{{ t('تسجيل الخروج', 'Sign Out') }}</span>
            </button>
        </div>
    </div>
</template>
