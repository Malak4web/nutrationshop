<script setup>
import { computed } from 'vue';
import {
    TrendingUp,
    ShoppingBag,
    Clock,
    Package,
    AlertTriangle,
    UserCheck,
    CheckCircle2,
    BarChart3,
    MapPin,
    Activity,
    ArrowUpRight,
    Star,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const emit = defineEmits(['navigate']);

const { adminState, formatPrice, t, can } = useAdminStore();

const trend = computed(() => adminState.analytics?.trend || []);
const maxRevenue = computed(() => Math.max(1, ...trend.value.map((d) => Number(d.revenue || 0))));

const lowStockItems = computed(() =>
    (adminState.products || []).filter((p) => p.stock <= 8).slice(0, 6)
);

const statusCounts = computed(() => {
    const sb = adminState.analytics?.status_breakdown || {};
    const total = Math.max(1, Number(adminState.kpis?.total_orders || 0));
    return [
        { key: 'pending', label: t('قيد الانتظار', 'Pending'), count: sb.pending || 0, pct: Math.round(((sb.pending || 0) / total) * 100), color: 'bg-amber-400' },
        { key: 'confirmed', label: t('مؤكد', 'Confirmed'), count: sb.confirmed || 0, pct: Math.round(((sb.confirmed || 0) / total) * 100), color: 'bg-blue-500' },
        { key: 'shipped', label: t('تم الشحن', 'Shipped'), count: sb.shipped || 0, pct: Math.round(((sb.shipped || 0) / total) * 100), color: 'bg-indigo-500' },
        { key: 'delivered', label: t('تم التوصيل', 'Delivered'), count: sb.delivered || 0, pct: Math.round(((sb.delivered || 0) / total) * 100), color: 'bg-emerald-500' },
        { key: 'cancelled', label: t('ملغي', 'Cancelled'), count: sb.cancelled || 0, pct: Math.round(((sb.cancelled || 0) / total) * 100), color: 'bg-rose-400' },
    ];
});
</script>

<template>
    <div class="space-y-6">
        <!-- Executive KPI Grid -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">{{ t('إجمالي الإيرادات', 'Total Revenue') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center">
                        <TrendingUp class="w-4 h-4" />
                    </div>
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ formatPrice(adminState.kpis.total_revenue) }}
                </div>
                <div class="text-[11px] text-emerald-600 font-bold mt-1 tabular-nums">
                    {{ t('اليوم:', 'Today:') }} {{ formatPrice(adminState.kpis.today_revenue) }}
                </div>
            </div>

            <div
                @click="can('orders.view') && emit('navigate', 'orders')"
                class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs cursor-pointer hover:border-[#1C61E7]/50 transition-colors"
            >
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">{{ t('الطلبات', 'Orders') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-[#1C61E7]/12 text-[#1C61E7] flex items-center justify-center">
                        <ShoppingBag class="w-4 h-4" />
                    </div>
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ adminState.kpis.total_orders || 0 }}
                </div>
                <div class="text-[11px] text-amber-600 font-bold mt-1 flex items-center gap-1">
                    <Clock class="w-3 h-3" />
                    <span>{{ adminState.kpis.pending_orders || 0 }} {{ t('قيد المراجعة', 'pending') }}</span>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">{{ t('متوسط الطلب', 'Avg Order Value') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/12 text-emerald-600 flex items-center justify-center">
                        <CheckCircle2 class="w-4 h-4" />
                    </div>
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ formatPrice(adminState.kpis.avg_order_value) }}
                </div>
                <div class="text-[11px] text-slate-500 font-bold mt-1 tabular-nums">
                    {{ t('نسبة التوصيل:', 'Fulfillment:') }} {{ adminState.kpis.fulfillment_rate || 0 }}%
                </div>
            </div>

            <div
                @click="can('customers.view') && emit('navigate', 'customers')"
                class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs cursor-pointer hover:border-[#FE831C]/50 transition-colors"
            >
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">{{ t('العملاء', 'Customers') }}</span>
                    <div class="w-8 h-8 rounded-xl bg-purple-500/12 text-purple-600 flex items-center justify-center">
                        <UserCheck class="w-4 h-4" />
                    </div>
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ adminState.kpis.total_customers || 0 }}
                </div>
                <div class="text-[11px] text-slate-500 font-bold mt-1 tabular-nums">
                    {{ adminState.kpis.repeat_customers || 0 }} {{ t('عملاء متكررين', 'repeat buyers') }}
                </div>
            </div>
        </div>

        <!-- Secondary Operational Strip -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <button
                type="button"
                @click="can('products.view') && emit('navigate', 'products')"
                class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex items-center justify-between text-start hover:border-slate-400 cursor-pointer transition-colors"
            >
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('المنتجات النشطة', 'Active Products') }}</div>
                    <div class="font-extrabold text-lg text-[#0D0F13] tabular-nums">{{ adminState.kpis.active_products || 0 }} / {{ adminState.kpis.total_products || 0 }}</div>
                </div>
                <Package class="w-5 h-5 text-emerald-600" />
            </button>

            <button
                type="button"
                @click="can('products.view') && emit('navigate', 'products')"
                class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex items-center justify-between text-start hover:border-rose-300 cursor-pointer transition-colors"
            >
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('مخزون منخفض', 'Low Stock') }}</div>
                    <div class="font-extrabold text-lg text-rose-600 tabular-nums">{{ adminState.kpis.low_stock_products || 0 }}</div>
                </div>
                <AlertTriangle class="w-5 h-5 text-rose-500" />
            </button>

            <button
                type="button"
                @click="can('reviews.view') && emit('navigate', 'reviews')"
                class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex items-center justify-between text-start hover:border-slate-400 cursor-pointer transition-colors"
            >
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('التقييمات', 'Reviews') }}</div>
                    <div class="font-extrabold text-lg text-[#0D0F13] tabular-nums">{{ adminState.kpis.reviews_count || 0 }}</div>
                </div>
                <Star class="w-5 h-5 text-amber-500" />
            </button>

            <button
                type="button"
                @click="can('subscribers.view') && emit('navigate', 'subscribers')"
                class="bg-white rounded-xl border border-slate-200 px-4 py-3 flex items-center justify-between text-start hover:border-slate-400 cursor-pointer transition-colors"
            >
                <div>
                    <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('مشتركي VIP', 'VIP Club') }}</div>
                    <div class="font-extrabold text-lg text-[#0D0F13] tabular-nums">{{ adminState.kpis.subscribers_count || 0 }}</div>
                </div>
                <ArrowUpRight class="w-5 h-5 text-[#1C61E7]" />
            </button>
        </div>

        <!-- Sales Trend Chart + Order Pipeline -->
        <div class="grid lg:grid-cols-12 gap-5">
            <!-- 14-Day Revenue Chart -->
            <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-extrabold text-lg text-[#0D0F13] flex items-center gap-2">
                            <BarChart3 class="w-4 h-4 text-[#FE831C]" />
                            <span>{{ t('مبيعات آخر 14 يوم', '14-Day Revenue Trend') }}</span>
                        </h3>
                        <p class="text-[11px] text-slate-500">{{ t('توزيع الإيرادات والطلبات اليومية', 'Daily revenue and order volume') }}</p>
                    </div>
                </div>

                <div class="h-48 flex items-end gap-1.5 sm:gap-2 pt-6">
                    <div
                        v-for="day in trend"
                        :key="day.date"
                        class="flex-1 flex flex-col items-center gap-1.5 group relative"
                    >
                        <div class="opacity-0 group-hover:opacity-100 pointer-events-none transition-opacity absolute -top-11 z-10 bg-[#0D0F13] text-white text-[10px] font-bold px-2 py-1 rounded-lg whitespace-nowrap shadow-lg">
                            {{ day.label }}: {{ formatPrice(day.revenue) }} ({{ day.orders }})
                        </div>
                        <div class="w-full bg-[#F3F5F8] rounded-t-lg h-36 flex items-end overflow-hidden">
                            <div
                                class="w-full rounded-t-lg transition-all duration-300"
                                :class="day.revenue > 0 ? 'bg-gradient-to-t from-[#FE831C] to-[#FFB36B]' : 'bg-slate-200'"
                                :style="{ height: `${Math.max(4, Math.round((day.revenue / maxRevenue) * 100))}%` }"
                            />
                        </div>
                        <span class="text-[9px] font-bold text-slate-400 truncate max-w-full">{{ day.label.split(' ')[0] }}</span>
                    </div>
                </div>
            </div>

            <!-- Order Status Breakdown -->
            <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
                <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                    {{ t('توزيع حالات الطلبات', 'Order Pipeline') }}
                </h3>
                <div class="space-y-3">
                    <div v-for="s in statusCounts" :key="s.key" class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700">{{ s.label }}</span>
                            <span class="font-extrabold text-[#0D0F13] tabular-nums">{{ s.count }} ({{ s.pct }}%)</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all" :class="s.color" :style="{ width: `${s.pct}%` }" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Analytics Row: Top Products, Top Governorates, Low Stock & Activity -->
        <div class="grid lg:grid-cols-3 gap-5">
            <!-- Top Products -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-display font-extrabold text-base text-[#0D0F13]">
                    {{ t('الأكثر مبيعاً', 'Top Selling Products') }}
                </h3>
                <div v-if="!(adminState.analytics?.top_products?.length)" class="text-xs text-slate-400 py-6 text-center">
                    {{ t('لا توجد بيانات مبيعات بعد.', 'No sales data yet.') }}
                </div>
                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="(item, idx) in adminState.analytics.top_products"
                        :key="item.name"
                        class="py-2.5 flex items-center justify-between gap-2 text-xs"
                    >
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-5 h-5 rounded-md bg-[#0D0F13] text-[#FE831C] text-[10px] font-extrabold flex items-center justify-center shrink-0">
                                {{ idx + 1 }}
                            </span>
                            <span class="font-bold text-[#0D0F13] truncate">{{ item.name }}</span>
                        </div>
                        <div class="text-end shrink-0">
                            <div class="font-extrabold text-[#FE831C] tabular-nums">{{ item.units_sold }}×</div>
                            <div class="text-[10px] text-slate-400 tabular-nums">{{ formatPrice(item.revenue) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Governorates -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <h3 class="font-display font-extrabold text-base text-[#0D0F13] flex items-center gap-1.5">
                    <MapPin class="w-4 h-4 text-[#1C61E7]" />
                    <span>{{ t('أكثر المحافظات طلباً', 'Top Governorates') }}</span>
                </h3>
                <div v-if="!(adminState.analytics?.top_governorates?.length)" class="text-xs text-slate-400 py-6 text-center">
                    {{ t('لا توجد طلبات مسجلة بعد.', 'No governorate data yet.') }}
                </div>
                <div v-else class="divide-y divide-slate-100">
                    <div
                        v-for="gov in adminState.analytics.top_governorates"
                        :key="gov.governorate"
                        class="py-2.5 flex items-center justify-between text-xs"
                    >
                        <span class="font-bold text-[#0D0F13]">{{ gov.governorate }}</span>
                        <div class="text-end">
                            <span class="px-2 py-0.5 rounded-md bg-[#E1EBFF] text-[#1C61E7] font-extrabold text-[10px] tabular-nums">
                                {{ gov.orders_count }} {{ t('طلب', 'orders') }}
                            </span>
                            <div class="text-[10px] text-slate-500 mt-0.5 tabular-nums">{{ formatPrice(gov.revenue) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Low Stock Alerts + Activity -->
            <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-base text-[#0D0F13] flex items-center gap-1.5">
                        <Activity class="w-4 h-4 text-rose-500" />
                        <span>{{ t('تنبيهات المخزون والنشاط', 'Low Stock & Recent Activity') }}</span>
                    </h3>
                </div>
                <div v-if="lowStockItems.length" class="space-y-2">
                    <div
                        v-for="prod in lowStockItems.slice(0, 3)"
                        :key="prod.id"
                        class="p-2.5 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-between gap-2 text-xs"
                    >
                        <span class="font-bold text-rose-900 truncate">{{ prod.name }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-rose-600 text-white text-[10px] font-extrabold shrink-0 tabular-nums">
                            {{ prod.stock }} {{ t('متبقي', 'left') }}
                        </span>
                    </div>
                </div>
                <div class="divide-y divide-slate-100 pt-1">
                    <div
                        v-for="log in (adminState.activityLogs || []).slice(0, 4)"
                        :key="log.id"
                        class="py-2 text-[11px]"
                    >
                        <div class="font-bold text-[#0D0F13] line-clamp-1">{{ log.description }}</div>
                        <div class="text-[10px] text-slate-400">
                            {{ log.admin_name }} · {{ new Date(log.created_at).toLocaleString() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
