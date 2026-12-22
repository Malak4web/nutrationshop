<script setup>
import { computed } from 'vue';
import {
    TrendingUp,
    ShoppingBag,
    Clock,
    AlertTriangle,
    UserCheck,
    Plus,
    ShieldCheck,
    RefreshCw,
    ChevronRight,
    Package,
} from 'lucide-vue-next';
import { useAdminStore } from '../../admin/useAdminStore';

const emit = defineEmits(['navigate', 'quick-add-product']);

const { adminState, formatPrice, t, can, syncCustomersFromOrders } = useAdminStore();

const trend = computed(() => (adminState.analytics?.trend || []).slice(-10));
const maxRev = computed(() => Math.max(1, ...trend.value.map((d) => Number(d.revenue || 0))));
const pendingOrders = computed(() => (adminState.orders || []).filter((o) => o.status === 'pending').slice(0, 4));
const lowStock = computed(() => (adminState.products || []).filter((p) => p.stock <= 8).slice(0, 4));
</script>

<template>
    <div class="px-4 py-4 space-y-4">
        <!-- Hero Dark Revenue Card -->
        <div class="rounded-[28px] bg-gradient-to-br from-[#0D0F13] via-[#151922] to-[#0D0F13] text-white p-5 shadow-xl relative overflow-hidden">
            <div class="absolute -top-10 -end-10 w-36 h-36 rounded-full bg-[#FE831C]/20 blur-2xl pointer-events-none" />
            <div class="flex items-start justify-between gap-2 relative">
                <div>
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                        {{ t('إجمالي إيرادات المتجر', 'Total Store Revenue') }}
                    </div>
                    <div class="font-display font-extrabold text-3xl text-white mt-1 tabular-nums">
                        {{ formatPrice(adminState.kpis.total_revenue) }}
                    </div>
                    <div class="inline-flex items-center gap-1.5 mt-2 px-2.5 py-1 rounded-full bg-emerald-500/15 text-emerald-400 text-[11px] font-extrabold tabular-nums">
                        <TrendingUp class="w-3.5 h-3.5" />
                        <span>{{ t('اليوم:', 'Today:') }} {{ formatPrice(adminState.kpis.today_revenue) }}</span>
                    </div>
                </div>
                <div class="px-2.5 py-1 rounded-full bg-white/10 text-[#FE831C] text-[10px] font-extrabold">
                    {{ adminState.admin?.role?.name }}
                </div>
            </div>

            <!-- Mini 10-Day Sparkline -->
            <div class="mt-5 h-16 flex items-end gap-1.5">
                <div v-for="day in trend" :key="day.date" class="flex-1 h-full flex items-end">
                    <div
                        class="w-full rounded-t-md transition-all"
                        :class="day.revenue > 0 ? 'bg-[#FE831C]' : 'bg-white/15'"
                        :style="{ height: `${Math.max(12, Math.round((day.revenue / maxRev) * 100))}%` }"
                    />
                </div>
            </div>

            <!-- 3 Mini Metrics -->
            <div class="grid grid-cols-3 gap-2 mt-4 pt-3.5 border-t border-white/10 text-center">
                <div>
                    <div class="text-[10px] text-slate-400">{{ t('الطلبات', 'Orders') }}</div>
                    <div class="font-extrabold text-base tabular-nums">{{ adminState.kpis.total_orders || 0 }}</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400">{{ t('متوسط الطلب', 'AOV') }}</div>
                    <div class="font-extrabold text-base tabular-nums">{{ formatPrice(adminState.kpis.avg_order_value) }}</div>
                </div>
                <div>
                    <div class="text-[10px] text-slate-400">{{ t('نسبة التسليم', 'Delivered') }}</div>
                    <div class="font-extrabold text-base text-emerald-400 tabular-nums">{{ adminState.kpis.fulfillment_rate || 0 }}%</div>
                </div>
            </div>
        </div>

        <!-- 2x2 Quick Stat Tiles -->
        <div class="grid grid-cols-2 gap-3">
            <button
                type="button"
                @click="can('orders.view') && emit('navigate', 'orders')"
                class="bg-white rounded-2xl p-4 border border-slate-200/80 text-start active:scale-[0.98] transition-transform"
            >
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center mb-2">
                    <Clock class="w-4.5 h-4.5" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ adminState.kpis.pending_orders || 0 }}</div>
                <div class="text-[11px] font-bold text-slate-500">{{ t('طلبات قيد الانتظار', 'Pending Orders') }}</div>
            </button>

            <button
                type="button"
                @click="can('products.view') && emit('navigate', 'products')"
                class="bg-white rounded-2xl p-4 border border-slate-200/80 text-start active:scale-[0.98] transition-transform"
            >
                <div class="w-9 h-9 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center mb-2">
                    <AlertTriangle class="w-4.5 h-4.5" />
                </div>
                <div class="font-display font-extrabold text-2xl text-rose-600 tabular-nums">{{ adminState.kpis.low_stock_products || 0 }}</div>
                <div class="text-[11px] font-bold text-slate-500">{{ t('مخزون منخفض', 'Low Stock Alerts') }}</div>
            </button>

            <button
                type="button"
                @click="can('customers.view') && emit('navigate', 'customers')"
                class="bg-white rounded-2xl p-4 border border-slate-200/80 text-start active:scale-[0.98] transition-transform"
            >
                <div class="w-9 h-9 rounded-xl bg-[#E1EBFF] text-[#1C61E7] flex items-center justify-center mb-2">
                    <UserCheck class="w-4.5 h-4.5" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ adminState.kpis.total_customers || 0 }}</div>
                <div class="text-[11px] font-bold text-slate-500">{{ t('عملاء المتجر', 'Total Customers') }}</div>
            </button>

            <button
                type="button"
                @click="can('products.view') && emit('navigate', 'products')"
                class="bg-white rounded-2xl p-4 border border-slate-200/80 text-start active:scale-[0.98] transition-transform"
            >
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-2">
                    <Package class="w-4.5 h-4.5" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ adminState.kpis.active_products || 0 }}</div>
                <div class="text-[11px] font-bold text-slate-500">{{ t('منتجات مفعّلة', 'Active Products') }}</div>
            </button>
        </div>

        <!-- Quick Actions Horizontal Strip -->
        <div class="space-y-2">
            <div class="text-xs font-extrabold text-slate-500 px-1">{{ t('إجراءات سريعة', 'Quick Actions') }}</div>
            <div class="grid grid-cols-3 gap-2.5">
                <button
                    v-if="can('products.create')"
                    type="button"
                    @click="emit('quick-add-product')"
                    class="bg-[#FE831C] text-[#0D0F13] rounded-2xl p-3 flex flex-col items-center gap-1.5 font-extrabold text-[11px] active:scale-95 transition-transform shadow-sm"
                >
                    <Plus class="w-5 h-5" />
                    <span>{{ t('منتج جديد', 'Add Product') }}</span>
                </button>
                <button
                    v-if="can('customers.import_export') || can('customers.manage')"
                    type="button"
                    @click="syncCustomersFromOrders"
                    class="bg-white border border-slate-200 text-[#0D0F13] rounded-2xl p-3 flex flex-col items-center gap-1.5 font-extrabold text-[11px] active:scale-95 transition-transform"
                >
                    <RefreshCw class="w-5 h-5 text-[#1C61E7]" />
                    <span>{{ t('مزامنة العملاء', 'Sync CRM') }}</span>
                </button>
                <button
                    v-if="can('roles.view')"
                    type="button"
                    @click="emit('navigate', 'roles')"
                    class="bg-white border border-slate-200 text-[#0D0F13] rounded-2xl p-3 flex flex-col items-center gap-1.5 font-extrabold text-[11px] active:scale-95 transition-transform"
                >
                    <ShieldCheck class="w-5 h-5 text-emerald-600" />
                    <span>{{ t('الصلاحيات', 'Permissions') }}</span>
                </button>
            </div>
        </div>

        <!-- Pending Orders Action Queue -->
        <div v-if="can('orders.view') && pendingOrders.length" class="space-y-2">
            <div class="flex items-center justify-between px-1">
                <span class="text-xs font-extrabold text-[#0D0F13] flex items-center gap-1.5">
                    <ShoppingBag class="w-4 h-4 text-amber-500" />
                    <span>{{ t('طلبات تحتاج تأكيد', 'Orders Needing Action') }}</span>
                </span>
                <button type="button" @click="emit('navigate', 'orders')" class="text-[11px] font-extrabold text-[#1C61E7]">
                    {{ t('عرض الكل', 'See All') }}
                </button>
            </div>
            <div class="space-y-2">
                <div
                    v-for="o in pendingOrders"
                    :key="o.id"
                    @click="emit('navigate', 'orders')"
                    class="bg-white rounded-2xl border border-slate-200 p-3.5 flex items-center justify-between gap-3 active:bg-slate-50"
                >
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-xs text-[#0D0F13]">{{ o.order_number }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-extrabold">PENDING</span>
                        </div>
                        <div class="text-xs font-bold text-slate-600 truncate mt-0.5">{{ o.customer_name }} · {{ o.governorate }}</div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <span class="font-extrabold text-xs text-[#FE831C] tabular-nums">{{ formatPrice(o.total) }}</span>
                        <ChevronRight class="w-4 h-4 text-slate-400 rtl:rotate-180" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Urgent Cards -->
        <div v-if="can('products.view') && lowStock.length" class="space-y-2">
            <div class="flex items-center justify-between px-1">
                <span class="text-xs font-extrabold text-rose-600 flex items-center gap-1.5">
                    <AlertTriangle class="w-4 h-4" />
                    <span>{{ t('منتجات أوشكت على النفاد', 'Low Stock Urgent') }}</span>
                </span>
                <button type="button" @click="emit('navigate', 'products')" class="text-[11px] font-extrabold text-[#1C61E7]">
                    {{ t('المخزون', 'Inventory') }}
                </button>
            </div>
            <div class="space-y-2">
                <div
                    v-for="p in lowStock"
                    :key="p.id"
                    @click="emit('navigate', 'products')"
                    class="bg-white rounded-2xl border border-rose-200 p-3 flex items-center gap-3"
                >
                    <img :src="p.display_image || '/images/brand/logo.png'" class="w-11 h-11 rounded-xl border border-slate-100 object-contain p-1 shrink-0" />
                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-xs text-[#0D0F13] truncate">{{ p.name }}</div>
                        <div class="text-[10px] text-slate-500">{{ p.brand }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-rose-600 text-white text-[11px] font-extrabold tabular-nums">
                        {{ p.stock }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
