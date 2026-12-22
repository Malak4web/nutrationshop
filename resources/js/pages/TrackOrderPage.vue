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

const { formatPrice } = useStore();

const orderNumber = ref('');
const loading = ref(false);
const errorMsg = ref('');
const order = ref(null);

const steps = [
    { key: 'pending', label: 'Order Received', icon: Clock },
    { key: 'confirmed', label: 'Confirmed & Packed', icon: CheckCircle2 },
    { key: 'shipped', label: 'Out for Delivery', icon: Truck },
    { key: 'delivered', label: 'Delivered', icon: Home },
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
            errorMsg.value = `No order found matching "${code}". Please double-check your order number.`;
            return;
        }
        const data = await res.json();
        order.value = data.order;
    } catch {
        errorMsg.value = 'Network error while looking up your order.';
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div>
        <section class="hero-mesh text-white py-12">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center space-y-4">
                <h1 class="font-display font-extrabold text-4xl sm:text-6xl uppercase tracking-tight">
                    Track Your <span class="text-[#FE831C]">Egypt Delivery</span>
                </h1>
                <p class="text-sm sm:text-base text-slate-300 max-w-xl mx-auto">
                    Enter your Nutrition Shop order number (e.g. <button type="button" @click="lookupOrder('NS-11155')" class="underline text-[#FE831C] font-bold cursor-pointer">NS-11155</button>) to check real-time fulfillment status directly from MySQL.
                </p>

                <form @submit.prevent="lookupOrder()" class="max-w-lg mx-auto flex gap-2.5 pt-2">
                    <div class="relative flex-1">
                        <Search class="w-4.5 h-4.5 text-slate-400 absolute start-4 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="orderNumber"
                            required
                            type="text"
                            placeholder="Enter order # (e.g. NS-11155)"
                            class="w-full h-12 ps-11 pe-4 rounded-xl bg-white text-[#0D0F13] font-bold text-sm uppercase focus:outline-none focus:ring-2 focus:ring-[#FE831C]"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="loading"
                        class="h-12 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center gap-2 cursor-pointer shrink-0"
                    >
                        <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
                        <span>Track</span>
                    </button>
                </form>
            </div>
        </section>

        <section class="max-w-4xl mx-auto px-4 sm:px-6 py-12">
            <div
                v-if="errorMsg"
                class="p-5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-semibold flex items-center gap-3"
            >
                <AlertCircle class="w-5 h-5 shrink-0" />
                <span>{{ errorMsg }}</span>
            </div>

            <div v-if="order" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-8 shadow-sm">
                <!-- Header -->
                <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-100">
                    <div>
                        <div class="text-xs font-bold uppercase text-[#5C6370]">Order Number</div>
                        <div class="font-display font-extrabold text-3xl text-[#0D0F13] tabular-nums">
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
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div
                        v-for="(s, idx) in steps"
                        :key="s.key"
                        class="p-4 rounded-2xl border text-center transition-all"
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
                        <div class="text-xs font-bold">{{ s.label }}</div>
                    </div>
                </div>

                <!-- Customer & Items -->
                <div class="grid sm:grid-cols-2 gap-6">
                    <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-2 text-xs">
                        <div class="font-extrabold uppercase text-[#0D0F13] mb-2">Delivery Details</div>
                        <div class="flex justify-between"><span class="text-slate-500">Recipient</span><span class="font-bold">{{ order.customer_name }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Phone</span><span class="font-bold tabular-nums">{{ order.customer_phone }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Destination</span><span class="font-bold">{{ order.city }}, {{ order.governorate }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Payment</span><span class="font-bold uppercase">{{ order.payment_method }}</span></div>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-2 text-xs">
                        <div class="font-extrabold uppercase text-[#0D0F13] mb-2">Payment Summary</div>
                        <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-bold tabular-nums">{{ formatPrice(order.subtotal) }}</span></div>
                        <div v-if="order.discount_amount > 0" class="flex justify-between text-emerald-600 font-bold">
                            <span>Discount ({{ order.coupon_code }})</span>
                            <span class="tabular-nums">-{{ formatPrice(order.discount_amount) }}</span>
                        </div>
                        <div class="flex justify-between"><span class="text-slate-500">Shipping</span><span class="font-bold">{{ order.shipping_fee === 0 ? 'FREE' : formatPrice(order.shipping_fee) }}</span></div>
                        <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-extrabold text-[#0D0F13]">
                            <span>Total</span>
                            <span class="text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Order Line Items -->
                <div class="space-y-2.5">
                    <div class="text-xs font-extrabold uppercase text-[#5C6370]">Ordered Supplements</div>
                    <div
                        v-for="item in order.items"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200"
                    >
                        <div class="flex items-center gap-3">
                            <img :src="item.product_image" class="w-12 h-12 rounded-lg bg-[#F6F7F9] object-contain p-1" />
                            <div>
                                <div class="text-xs font-bold text-[#0D0F13]">{{ item.product_name }}</div>
                                <div class="text-[11px] text-[#5C6370] tabular-nums">Qty: {{ item.quantity }} × {{ formatPrice(item.unit_price) }}</div>
                            </div>
                        </div>
                        <div class="font-extrabold text-sm text-[#0D0F13] tabular-nums">
                            {{ formatPrice(item.line_total) }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
