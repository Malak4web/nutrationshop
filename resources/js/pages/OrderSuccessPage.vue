<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import {
    CheckCircle2,
    MessageCircle,
    PackageSearch,
    ShoppingBag,
    Gift,
    Loader2,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const route = useRoute();
const { state, t, formatPrice, localizedPath, buildWhatsAppOrderUrl } = useStore();
const ar = computed(() => state.lang === 'ar');

const loading = ref(true);
const order = ref(null);
const adminWaUrl = ref('');
const waAutoSent = ref(false);

onMounted(async () => {
    const orderNumber = String(route.params.orderNumber || '').trim();
    try {
        const cached = JSON.parse(sessionStorage.getItem('ns_last_order_v1') || 'null');
        if (cached?.order && cached.order.order_number?.toUpperCase() === orderNumber.toUpperCase()) {
            order.value = cached.order;
            adminWaUrl.value = cached.admin_whatsapp_url || '';
            waAutoSent.value = Boolean(cached.whatsapp_notified);
            loading.value = false;
            return;
        }
    } catch {
        // Fallback to API fetch
    }

    if (orderNumber) {
        try {
            const res = await fetch(`/api/orders/${encodeURIComponent(orderNumber)}`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                order.value = data.order || null;
            }
        } catch {
            // Ignore network errors
        }
    }
    loading.value = false;
});
</script>

<template>
    <div class="max-w-2xl mx-auto px-4 py-10">
        <div v-if="loading" class="py-20 text-center">
            <Loader2 class="w-8 h-8 mx-auto animate-spin text-[#FE831C]" />
        </div>

        <div v-else-if="order" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 text-center space-y-5 shadow-sm">
            <div class="w-18 h-18 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                <CheckCircle2 class="w-10 h-10" />
            </div>

            <div class="space-y-1.5">
                <h1 class="font-display font-extrabold text-3xl text-[#0D0F13]">
                    {{ t('orderSuccess') }}
                </h1>
                <p class="text-sm text-slate-600">
                    <template v-if="ar">
                        تم تسجيل طلبك رقم <span dir="ltr" class="font-extrabold text-[#0D0F13] tabular-nums">{{ order.order_number }}</span> بنجاح وسيتواصل معك فريقنا قريباً لتأكيد التوصيل.
                    </template>
                    <template v-else>
                        Order <span class="font-extrabold text-[#0D0F13] tabular-nums">{{ order.order_number }}</span> has been confirmed and our team will contact you shortly.
                    </template>
                </p>
            </div>

            <!-- Order Summary Card -->
            <div class="rounded-2xl bg-[#F6F7F9] border border-slate-200 p-4 sm:p-5 text-start text-xs space-y-2.5">
                <div class="flex justify-between">
                    <span class="text-slate-500">{{ ar ? 'رقم الطلب' : 'Order Number' }}</span>
                    <span dir="ltr" class="font-extrabold text-[#0D0F13] tabular-nums">{{ order.order_number }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">{{ ar ? 'العميل' : 'Customer' }}</span>
                    <span class="font-bold text-[#0D0F13]">{{ order.customer_name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">{{ ar ? 'العنوان' : 'Destination' }}</span>
                    <span class="font-bold text-[#0D0F13]">{{ order.city }}، {{ order.governorate }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">{{ ar ? 'الشحن' : 'Shipping' }}</span>
                    <span class="font-bold" :class="Number(order.shipping_fee) === 0 ? 'text-emerald-600' : 'text-[#0D0F13]'">
                        {{ Number(order.shipping_fee) === 0 ? t('free') : formatPrice(order.shipping_fee) }}
                    </span>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-200 text-sm">
                    <span class="font-extrabold text-[#0D0F13]">{{ ar ? 'الإجمالي المستحق' : 'Total Due' }}</span>
                    <span class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</span>
                </div>

                <div v-if="order.free_shaker_included" class="pt-1 text-emerald-700 font-bold flex items-center gap-1.5">
                    <Gift class="w-4 h-4 shrink-0" />
                    <span>{{ ar ? 'يشمل شيكر Nutrition Shop برو هدية مجانية!' : 'Includes FREE Nutrition Shop Pro Shaker!' }}</span>
                </div>

                <div v-if="order.payment_proof_image" class="pt-2 border-t border-slate-200 space-y-1.5">
                    <div class="text-purple-700 font-extrabold">
                        ✓ {{ ar ? 'تم استلام صورة إيصال التحويل وجارٍ المراجعة' : 'Transfer receipt received & under review' }}
                    </div>
                    <img :src="order.payment_proof_image" alt="Receipt" class="w-full max-h-36 object-contain rounded-lg bg-white p-1 border border-slate-200" />
                </div>

                <div v-if="waAutoSent" class="pt-1 text-emerald-700 font-bold">
                    ✓ {{ ar ? 'تم إرسال إشعار فوري للإدارة عبر واتساب' : 'Instant WhatsApp alert delivered to store team' }}
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="space-y-2.5 pt-2">
                <a
                    :href="adminWaUrl || buildWhatsAppOrderUrl(`Hi Nutrition Shop! I just placed order ${order.order_number} for ${order.total} EGP (${order.city}, ${order.governorate}).`)"
                    target="_blank"
                    rel="noopener"
                    class="w-full h-12 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white font-extrabold text-sm flex items-center justify-center gap-2 transition-colors"
                >
                    <MessageCircle class="w-5 h-5" />
                    <span>{{ ar ? 'أرسل تأكيد الطلب على واتساب الإدارة' : 'Send Confirmation on WhatsApp' }}</span>
                </a>

                <div class="grid sm:grid-cols-2 gap-2.5">
                    <RouterLink
                        :to="localizedPath('/track-order')"
                        class="h-11 rounded-xl bg-[#0D0F13] hover:bg-[#1C61E7] text-white font-bold text-xs flex items-center justify-center gap-2 transition-colors"
                    >
                        <PackageSearch class="w-4 h-4" />
                        <span>{{ ar ? 'تتبع طلبك' : 'Track Your Order' }}</span>
                    </RouterLink>
                    <RouterLink
                        :to="localizedPath('/shop')"
                        class="h-11 rounded-xl bg-[#F6F7F9] hover:bg-slate-200 text-[#0D0F13] font-bold text-xs flex items-center justify-center gap-2 transition-colors"
                    >
                        <ShoppingBag class="w-4 h-4 text-[#FE831C]" />
                        <span>{{ ar ? 'متابعة التسوق' : 'Continue Shopping' }}</span>
                    </RouterLink>
                </div>
            </div>
        </div>

        <div v-else class="bg-white rounded-3xl border border-slate-200 p-10 text-center space-y-4">
            <h1 class="font-display font-extrabold text-2xl text-[#0D0F13]">
                {{ ar ? 'شكراً لطلبك!' : 'Thank You for Your Order!' }}
            </h1>
            <RouterLink
                :to="localizedPath('/shop')"
                class="inline-flex items-center justify-center h-11 px-6 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm"
            >
                {{ t('shopNow') }}
            </RouterLink>
        </div>
    </div>
</template>
