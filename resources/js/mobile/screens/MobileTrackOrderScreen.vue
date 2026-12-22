<script setup>
import { ref } from 'vue';
import { Search, Clock, CheckCircle2, Truck, Home, AlertCircle, Loader2 } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';

const { state, formatPrice } = useStore();

const orderNumber = ref('');
const loading = ref(false);
const errorMsg = ref('');
const order = ref(null);

const steps = [
    { key: 'pending', labelEn: 'Order Received', labelAr: 'تم استلام الطلب', icon: Clock },
    { key: 'confirmed', labelEn: 'Confirmed & Packed', labelAr: 'تم التأكيد والتجهيز', icon: CheckCircle2 },
    { key: 'shipped', labelEn: 'Out for Delivery', labelAr: 'خرج للتوصيل', icon: Truck },
    { key: 'delivered', labelEn: 'Delivered', labelAr: 'تم التسليم بنجاح', icon: Home },
];

const statusRank = { pending: 0, confirmed: 1, shipped: 2, delivered: 3, cancelled: -1 };

const lookup = async (codeArg = null) => {
    const code = (codeArg || orderNumber.value).trim().toUpperCase();
    if (!code) return;
    orderNumber.value = code;
    loading.value = true;
    errorMsg.value = '';
    order.value = null;
    try {
        const res = await fetch(`/api/orders/${encodeURIComponent(code)}`);
        if (!res.ok) {
            errorMsg.value = state.lang === 'ar' ? `لم نجد طلباً برقم ${code}` : `Order "${code}" not found.`;
            return;
        }
        const data = await res.json();
        order.value = data.order;
    } finally {
        loading.value = false;
    }
};
</script>

<template>
    <div class="p-4 space-y-4">
        <!-- Native Search Card -->
        <div class="rounded-[24px] bg-[#0D0F13] text-white p-5 space-y-3.5 shadow-lg">
            <h2 class="font-display font-extrabold text-xl">
                {{ state.lang === 'ar' ? 'تتبع شحنتك لحظياً' : 'Live Egypt Order Tracker' }}
            </h2>
            <p class="text-xs text-slate-300">
                {{ state.lang === 'ar' ? 'جرب برقم طلب حقيقي:' : 'Try a live order:' }}
                <button type="button" dir="ltr" @click="lookup('NS-11155')" class="ms-1 px-2.5 py-0.5 rounded-full bg-[#FE831C]/20 text-[#FE831C] font-extrabold">
                    NS-11155
                </button>
            </p>
            <form @submit.prevent="lookup()" class="flex gap-2">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="orderNumber"
                        required
                        type="text"
                        :placeholder="state.lang === 'ar' ? 'رقم الطلب (NS-11155)' : 'Order # (NS-11155)'"
                        class="w-full h-11 ps-10 pe-3 rounded-2xl bg-white text-[#0D0F13] font-bold text-xs uppercase focus:outline-none"
                    />
                </div>
                <button type="submit" :disabled="loading" class="h-11 px-5 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 shrink-0">
                    <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
                    <span>{{ state.lang === 'ar' ? 'تتبع' : 'Track' }}</span>
                </button>
            </form>
        </div>

        <div v-if="errorMsg" class="p-4 rounded-2xl bg-rose-50 text-rose-700 text-xs font-bold flex items-center gap-2">
            <AlertCircle class="w-4 h-4 shrink-0" />
            <span>{{ errorMsg }}</span>
        </div>

        <!-- Vertical Native Delivery Timeline -->
        <div v-if="order" class="bg-white rounded-[24px] p-5 border border-slate-100 shadow-xs space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div>
                    <div class="text-[10px] font-bold text-[#5C6370]">{{ state.lang === 'ar' ? 'رقم الطلب' : 'Order' }}</div>
                    <div dir="ltr" class="font-display font-extrabold text-2xl text-[#0D0F13]">{{ order.order_number }}</div>
                </div>
                <span class="px-3 py-1 rounded-full bg-[#E1EBFF] text-[#1C61E7] text-xs font-extrabold uppercase">
                    {{ order.status }}
                </span>
            </div>

            <div class="space-y-3">
                <div v-for="(s, idx) in steps" :key="s.key" class="flex items-center gap-3">
                    <span
                        class="w-9 h-9 rounded-full flex items-center justify-center shrink-0"
                        :class="statusRank[order.status] >= idx ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-[#F3F5F8] text-slate-400'"
                    >
                        <component :is="s.icon" class="w-4 h-4" />
                    </span>
                    <span class="text-xs font-extrabold" :class="statusRank[order.status] >= idx ? 'text-[#0D0F13]' : 'text-slate-400'">
                        {{ state.lang === 'ar' ? s.labelAr : s.labelEn }}
                    </span>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-[#F6F7F9] space-y-1.5 text-xs">
                <div class="flex justify-between"><span class="text-slate-500">{{ state.lang === 'ar' ? 'العميل' : 'Recipient' }}</span><span class="font-bold">{{ order.customer_name }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ state.lang === 'ar' ? 'الهاتف' : 'Phone' }}</span><span dir="ltr" class="font-bold">{{ order.customer_phone }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ state.lang === 'ar' ? 'المحافظة' : 'Location' }}</span><span class="font-bold">{{ order.governorate }}</span></div>
                <div class="flex justify-between pt-1.5 border-t border-slate-200 font-extrabold text-sm">
                    <span>{{ state.lang === 'ar' ? 'الإجمالي' : 'Total' }}</span>
                    <span class="text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</span>
                </div>
            </div>

            <div class="space-y-2">
                <div v-for="item in order.items" :key="item.id" class="flex items-center gap-3 p-2.5 rounded-2xl border border-slate-100">
                    <img :src="item.product_image" class="w-11 h-11 rounded-xl bg-[#F6F7F9] object-contain p-1 shrink-0" />
                    <div class="min-w-0 flex-1">
                        <div dir="ltr" class="text-xs font-bold text-[#0D0F13] rtl:text-right truncate">{{ item.product_name }}</div>
                        <div class="text-[11px] font-extrabold text-[#FE831C] tabular-nums">{{ item.quantity }} × {{ formatPrice(item.unit_price) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
