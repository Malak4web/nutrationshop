<script setup>
import { ref } from 'vue';
import {
    Search,
    PackageCheck,
    Clock,
    CheckCircle2,
    Truck,
    Home,
    AlertCircle,
    Loader2,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, formatPrice } = useStore();

const orderNumber = ref('');
const loading = ref(false);
const errorMsg = ref('');
const order = ref(null);

const steps = [
    { key: 'pending', labelEn: 'Order Received', labelAr: 'تم استلام الطلب', icon: Clock },
    { key: 'confirmed', labelEn: 'Confirmed & Packed', labelAr: 'تم التأكيد والتجهيز', icon: CheckCircle2 },
    { key: 'shipped', labelEn: 'Out for Delivery', labelAr: 'خرج للتوصيل', icon: Truck },
    { key: 'delivered', labelEn: 'Delivered', labelAr: 'تم التسليم', icon: Home },
];

const statusRank = { pending: 0, confirmed: 1, shipped: 2, delivered: 3, cancelled: -1 };

const lookupOrder = async (overrideCode = null) => {
    const code = (overrideCode || orderNumber.value).trim().toUpperCase();
    if (!code) return;
    orderNumber.value = code;
    loading.value = true;
    errorMsg.value = '';
    order.value = null;

    try {
        const res = await fetch(`/api/orders/${encodeURIComponent(code)}`);
        if (!res.ok) {
            errorMsg.value = state.lang === 'ar'
                ? `لم يتم العثور على طلب برقم "${code}". تأكد من رقم الطلب وحاول مرة أخرى.`
                : `No order found matching "${code}". Please double-check your order number.`;
            return;
        }
        const data = await res.json();
        order.value = data.order;
    } catch {
        errorMsg.value = state.lang === 'ar'
            ? 'حدث خطأ في الاتصال أثناء البحث عن الطلب.'
            : 'Network error while looking up your order.';
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div>
        <section class="hero-mesh text-white py-10 sm:py-12">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center space-y-4">
                <h1 class="font-display font-extrabold text-3xl sm:text-6xl uppercase tracking-tight">
                    <template v-if="state.lang === 'ar'">
                        تتبع شحنتك <span class="text-[#FE831C]">في مصر</span>
                    </template>
                    <template v-else>
                        Track Your <span class="text-[#FE831C]">Egypt Delivery</span>
                    </template>
                </h1>
                <p class="text-sm sm:text-base text-slate-300 max-w-xl mx-auto leading-relaxed">
                    <template v-if="state.lang === 'ar'">
                        أدخل رقم طلبك في Nutrition Shop (مثال: <button type="button" dir="ltr" @click="lookupOrder('NS-11155')" class="underline text-[#FE831C] font-bold cursor-pointer">NS-11155</button>) لمعرفة حالة التوصيل لحظياً.
                    </template>
                    <template v-else>
                        Enter your Nutrition Shop order number (e.g. <button type="button" @click="lookupOrder('NS-11155')" class="underline text-[#FE831C] font-bold cursor-pointer">NS-11155</button>) to check real-time fulfillment status directly from MySQL.
                    </template>
                </p>

                <form @submit.prevent="lookupOrder()" class="max-w-lg mx-auto flex gap-2.5 pt-2">
                    <div class="relative flex-1">
                        <Search class="w-4.5 h-4.5 text-slate-400 absolute start-4 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="orderNumber"
                            required
                            type="text"
                            :placeholder="state.lang === 'ar' ? 'رقم الطلب (مثال: NS-11155)' : 'Enter order # (e.g. NS-11155)'"
                            class="w-full h-12 ps-11 pe-4 rounded-xl bg-white text-[#0D0F13] font-bold text-sm uppercase focus:outline-none focus:ring-2 focus:ring-[#FE831C]"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="loading"
                        class="h-12 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center gap-2 cursor-pointer shrink-0"
                    >
                        <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
                        <span>{{ state.lang === 'ar' ? 'تتبع' : 'Track' }}</span>
                    </button>
                </form>
            </div>
        </section>

        <section class="max-w-4xl mx-auto px-4 sm:px-6 py-10 sm:py-12">
            <div
                v-if="errorMsg"
                class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold flex items-center gap-3"
            >
                <AlertCircle class="w-5 h-5 shrink-0" />
                <span>{{ errorMsg }}</span>
            </div>

            <div v-if="order" class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-8 space-y-7 shadow-sm">
                <!-- Header -->
                <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-slate-100">
                    <div>
                        <div class="text-xs font-bold uppercase text-[#5C6370]">
                            {{ state.lang === 'ar' ? 'رقم الطلب' : 'Order Number' }}
                        </div>
                        <div dir="ltr" class="font-display font-extrabold text-3xl text-[#0D0F13] tabular-nums">
                            {{ order.order_number }}
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-[#E1EBFF] text-[#1C61E7] text-xs font-extrabold uppercase">
                            <PackageCheck class="w-4 h-4" />
                            {{ order.status }}
                        </span>
                    </div>
                </div>

                <!-- 4-Step Visual Timeline -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                    <div
                        v-for="(s, idx) in steps"
                        :key="s.key"
                        class="p-3.5 sm:p-4 rounded-2xl border text-center transition-all"
                        :class="
                            statusRank[order.status] >= idx
                                ? 'bg-[#FE831C]/10 border-[#FE831C] text-[#0D0F13]'
                                : 'bg-[#F6F7F9] border-slate-200 text-slate-400'
                        "
                    >
                        <component
                            :is="s.icon"
                            class="w-6 h-6 mx-auto mb-2"
                            :class="statusRank[order.status] >= idx ? 'text-[#FE831C]' : 'text-slate-400'"
                        />
                        <div class="text-xs font-bold">{{ state.lang === 'ar' ? s.labelAr : s.labelEn }}</div>
                    </div>
                </div>

                <!-- Customer & Items -->
                <div class="grid sm:grid-cols-2 gap-4 sm:gap-6">
                    <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-2 text-xs">
                        <div class="font-extrabold uppercase text-[#0D0F13] mb-2">
                            {{ state.lang === 'ar' ? 'بيانات التوصيل' : 'Delivery Details' }}
                        </div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">{{ state.lang === 'ar' ? 'العميل' : 'Recipient' }}</span><span class="font-bold">{{ order.customer_name }}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">{{ state.lang === 'ar' ? 'الهاتف' : 'Phone' }}</span><span dir="ltr" class="font-bold tabular-nums">{{ order.customer_phone }}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">{{ state.lang === 'ar' ? 'المحافظة' : 'Destination' }}</span><span class="font-bold">{{ order.governorate }}</span></div>
                        <div class="flex justify-between gap-2"><span class="text-slate-500">{{ state.lang === 'ar' ? 'الدفع' : 'Payment' }}</span><span class="font-bold uppercase">{{ order.payment_method }}</span></div>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-2 text-xs">
                        <div class="font-extrabold uppercase text-[#0D0F13] mb-2">
                            {{ state.lang === 'ar' ? 'ملخص الحساب' : 'Payment Summary' }}
                        </div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ state.lang === 'ar' ? 'المجموع' : 'Subtotal' }}</span><span class="font-bold tabular-nums">{{ formatPrice(order.subtotal) }}</span></div>
                        <div v-if="order.discount_amount > 0" class="flex justify-between text-emerald-600 font-bold">
                            <span>{{ state.lang === 'ar' ? 'الخصم' : 'Discount' }} ({{ order.coupon_code }})</span>
                            <span dir="ltr" class="tabular-nums">-{{ formatPrice(order.discount_amount) }}</span>
                        </div>
                        <div class="flex justify-between"><span class="text-slate-500">{{ state.lang === 'ar' ? 'الشحن' : 'Shipping' }}</span><span class="font-bold">{{ order.shipping_fee === 0 ? (state.lang === 'ar' ? 'مجاني' : 'FREE') : formatPrice(order.shipping_fee) }}</span></div>
                        <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-extrabold text-[#0D0F13]">
                            <span>{{ state.lang === 'ar' ? 'الإجمالي' : 'Total' }}</span>
                            <span class="text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Order Line Items -->
                <div class="space-y-2.5">
                    <div class="text-xs font-extrabold uppercase text-[#5C6370]">
                        {{ state.lang === 'ar' ? 'المنتجات المطلوبة' : 'Ordered Supplements' }}
                    </div>
                    <div
                        v-for="item in order.items"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <img :src="item.product_image" class="w-12 h-12 rounded-lg bg-[#F6F7F9] object-contain p-1 shrink-0" />
                            <div class="min-w-0">
                                <div dir="ltr" class="text-xs font-bold text-[#0D0F13] truncate">{{ item.product_name }}</div>
                                <div class="text-[11px] text-[#5C6370] tabular-nums">
                                    {{ state.lang === 'ar' ? 'الكمية' : 'Qty' }}: {{ item.quantity }} × {{ formatPrice(item.unit_price) }}
                                </div>
                            </div>
                        </div>
                        <div class="font-extrabold text-sm text-[#0D0F13] tabular-nums shrink-0">
                            {{ formatPrice(item.line_total) }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
