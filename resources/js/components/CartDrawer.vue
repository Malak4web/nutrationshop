<script setup>
import { ref, computed } from 'vue';
import {
    X,
    ShoppingBag,
    Trash2,
    Minus,
    Plus,
    Truck,
    Gift,
    Tag,
    ArrowLeft,
    CheckCircle2,
    MessageCircle,
    Loader2,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import { egyptGovernorates } from '../i18n';

const {
    state,
    t,
    formatPrice,
    addToCart,
    updateQty,
    removeFromCart,
    clearCart,
    applyCouponCode,
    removeCoupon,
    cartSubtotal,
    afterDiscount,
    shippingFee,
    cartTotal,
    freeShakerUnlocked,
    buildWhatsAppOrderUrl,
    notify,
} = useStore();

const step = ref('cart'); // 'cart' | 'checkout' | 'success'
const promoInput = ref('');
const submitting = ref(false);
const confirmedOrder = ref(null);

const form = ref({
    customer_name: '',
    customer_phone: '',
    customer_email: '',
    governorate: 'Cairo',
    city: '',
    address: '',
    notes: '',
    payment_method: 'cod',
});

const ar = computed(() => state.lang === 'ar');

const freeShipRemaining = computed(() =>
    Math.max(0, state.store.free_shipping_threshold - afterDiscount.value)
);
const freeShakerRemaining = computed(() =>
    Math.max(0, state.store.free_shaker_threshold - afterDiscount.value)
);
const progressPct = computed(() =>
    Math.min(100, Math.round((afterDiscount.value / state.store.free_shaker_threshold) * 100))
);

const upsells = computed(() => {
    const inCart = new Set(state.cart.map((i) => i.product_id));
    return state.products
        .filter((p) => !inCart.has(p.id) && p.price <= 950)
        .slice(0, 3);
});

const paymentMethods = computed(() => [
    { id: 'cod', label: ar.value ? 'الدفع عند الاستلام' : 'Cash on Delivery' },
    { id: 'instapay', label: ar.value ? 'إنستا باي (InstaPay)' : 'InstaPay Egypt' },
    { id: 'vodafone_cash', label: ar.value ? 'فودافون كاش' : 'Vodafone Cash' },
    { id: 'whatsapp', label: ar.value ? 'تأكيد عبر واتساب' : 'Confirm via WhatsApp' },
]);

const handleApplyPromo = async () => {
    const ok = await applyCouponCode(promoInput.value);
    if (ok) promoInput.value = '';
};

const closeDrawer = () => {
    state.cartOpen = false;
    if (step.value === 'success') {
        step.value = 'cart';
        confirmedOrder.value = null;
    }
};

const submitOrder = async () => {
    if (!form.value.customer_name || !form.value.customer_phone || !form.value.city || !form.value.address) {
        notify(
            ar.value
                ? 'من فضلك أدخل الاسم ورقم الهاتف والمنطقة والعنوان بالتفصيل.'
                : 'Please fill in your name, phone, city, and delivery address.',
            'error'
        );
        return;
    }

    submitting.value = true;
    try {
        const res = await fetch('/api/orders', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                ...form.value,
                coupon_code: state.appliedCoupon?.code || null,
                items: state.cart.map((i) => ({
                    product_id: i.product_id,
                    quantity: i.quantity,
                })),
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            notify(data.message || (ar.value ? 'تعذر إرسال الطلب.' : 'Could not submit order.'), 'error');
            return;
        }
        confirmedOrder.value = data.order;
        clearCart();
        step.value = 'success';
    } catch {
        notify(ar.value ? 'خطأ في الاتصال أثناء تأكيد الطلب.' : 'Network error while placing order.', 'error');
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <Transition name="fade">
        <div
            v-if="state.cartOpen"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs"
            @click.self="closeDrawer"
        >
            <Transition name="slide-right" appear>
                <aside class="fixed top-6 sm:top-0 bottom-0 end-0 w-full max-w-md bg-white rounded-t-3xl sm:rounded-none overflow-hidden shadow-2xl flex flex-col">
                    <!-- Focused Checkout/Cart Header (Zero distracting nav links!) -->
                    <div class="px-5 py-4 bg-[#0D0F13] text-white flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <button
                                v-if="step === 'checkout'"
                                type="button"
                                @click="step = 'cart'"
                                class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer"
                            >
                                <ArrowLeft class="w-4 h-4 rtl:rotate-180" />
                            </button>
                            <ShoppingBag v-else class="w-5 h-5 text-[#FE831C]" />
                            <h3 class="font-display font-extrabold text-xl uppercase tracking-wide">
                                {{ step === 'checkout' ? t('checkout') : step === 'success' ? t('orderSuccess') : t('cartTitle') }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            @click="closeDrawer"
                            class="w-8 h-8 rounded-lg bg-white/10 hover:bg-[#FE831C] hover:text-[#0D0F13] flex items-center justify-center cursor-pointer transition-colors"
                        >
                            <X class="w-4.5 h-4.5" />
                        </button>
                    </div>

                    <!-- Dual Reward Progress Bar -->
                    <div v-if="step === 'cart' && state.cart.length > 0" class="px-5 py-3.5 bg-[#F6F7F9] border-b border-slate-200">
                        <div class="flex items-center justify-between text-xs font-bold mb-2">
                            <span v-if="freeShipRemaining > 0" class="flex items-center gap-1.5 text-[#181A20]">
                                <Truck class="w-4 h-4 text-[#FE831C] shrink-0" />
                                <template v-if="ar">
                                    أضف <span class="text-[#FE831C] tabular-nums">{{ formatPrice(freeShipRemaining) }}</span> للشحن المجاني!
                                </template>
                                <template v-else>
                                    Add <span class="text-[#FE831C] tabular-nums">{{ formatPrice(freeShipRemaining) }}</span> for FREE Shipping
                                </template>
                            </span>
                            <span v-else-if="freeShakerRemaining > 0" class="flex items-center gap-1.5 text-[#1C61E7]">
                                <Gift class="w-4 h-4 text-[#FE831C] shrink-0" />
                                <template v-if="ar">
                                    الشحن مجاني! أضف <span class="tabular-nums">{{ formatPrice(freeShakerRemaining) }}</span> لشيكر برو هدية
                                </template>
                                <template v-else>
                                    FREE Shipping! Add <span class="tabular-nums">{{ formatPrice(freeShakerRemaining) }}</span> for FREE Shaker
                                </template>
                            </span>
                            <span v-else class="flex items-center gap-1.5 text-emerald-600">
                                <Gift class="w-4 h-4 shrink-0" />
                                {{ ar ? 'مبروك! حصلت على شحن مجاني + شيكر برو هدية!' : 'FREE Express Shipping + FREE Pro Shaker Unlocked!' }}
                            </span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="freeShakerUnlocked ? 'bg-emerald-500' : 'bg-[#FE831C]'"
                                :style="{ width: `${progressPct}%` }"
                            />
                        </div>
                    </div>

                    <!-- STEP 1: CART ITEMS -->
                    <div v-if="step === 'cart'" class="flex-1 overflow-y-auto p-5 space-y-4">
                        <div v-if="state.cart.length === 0" class="py-16 text-center space-y-3">
                            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#F6F7F9] text-slate-400 flex items-center justify-center">
                                <ShoppingBag class="w-8 h-8" />
                            </div>
                            <p class="font-bold text-lg text-[#181A20]">{{ t('emptyCart') }}</p>
                            <p class="text-xs text-[#5C6370] max-w-xs mx-auto">{{ t('emptyCartSub') }}</p>
                        </div>

                        <template v-else>
                            <div
                                v-for="item in state.cart"
                                :key="item.product_id"
                                class="flex gap-3.5 p-3 rounded-2xl border border-slate-200 bg-white"
                            >
                                <img
                                    :src="item.image"
                                    :alt="item.name"
                                    class="w-18 h-18 rounded-xl bg-[#F6F7F9] object-contain p-1.5 shrink-0"
                                />
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <div dir="ltr" class="text-xs font-bold text-[#181A20] rtl:text-right line-clamp-2 leading-snug">
                                            {{ item.name }}
                                        </div>
                                        <button
                                            type="button"
                                            @click="removeFromCart(item.product_id)"
                                            class="text-slate-400 hover:text-rose-500 cursor-pointer shrink-0"
                                        >
                                            <Trash2 class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <div class="text-[11px] text-[#5C6370] mt-0.5">{{ item.brand }}</div>
                                    <div class="flex items-center justify-between mt-2.5">
                                        <div class="flex items-center rounded-lg border border-slate-200 bg-[#F6F7F9]">
                                            <button
                                                type="button"
                                                @click="updateQty(item.product_id, -1)"
                                                class="w-7 h-7 flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                            >
                                                <Minus class="w-3.5 h-3.5" />
                                            </button>
                                            <span class="w-7 text-center text-xs font-extrabold tabular-nums">{{ item.quantity }}</span>
                                            <button
                                                type="button"
                                                @click="updateQty(item.product_id, 1)"
                                                class="w-7 h-7 flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                            >
                                                <Plus class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                        <span class="font-extrabold text-sm text-[#0D0F13] tabular-nums">
                                            {{ formatPrice(item.price * item.quantity) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Promo Code -->
                            <div class="p-3.5 rounded-2xl bg-[#F6F7F9] border border-slate-200/80">
                                <div v-if="state.appliedCoupon" class="flex items-center justify-between text-xs">
                                    <span class="flex items-center gap-1.5 font-bold text-emerald-700">
                                        <Tag class="w-3.5 h-3.5" />
                                        {{ state.appliedCoupon.code }} (-{{ formatPrice(state.couponDiscount) }})
                                    </span>
                                    <button
                                        type="button"
                                        @click="removeCoupon"
                                        class="text-rose-600 font-bold hover:underline cursor-pointer"
                                    >
                                        {{ ar ? 'إزالة' : 'Remove' }}
                                    </button>
                                </div>
                                <form v-else @submit.prevent="handleApplyPromo" class="flex gap-2">
                                    <input
                                        v-model="promoInput"
                                        type="text"
                                        :placeholder="t('promoPlaceholder')"
                                        class="flex-1 h-9 px-3 rounded-lg bg-white border border-slate-200 text-xs font-semibold uppercase focus:outline-none focus:border-[#FE831C]"
                                    />
                                    <button
                                        type="submit"
                                        class="h-9 px-4 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white text-xs font-bold cursor-pointer transition-colors"
                                    >
                                        {{ t('applyCode') }}
                                    </button>
                                </form>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    <button
                                        v-for="code in ['NS10', 'STRENGTH15', 'EGYPT200']"
                                        :key="code"
                                        type="button"
                                        @click="applyCouponCode(code)"
                                        class="px-2 py-0.5 rounded-md bg-white border border-slate-200 hover:border-[#FE831C] text-[10px] font-bold text-slate-600 cursor-pointer"
                                    >
                                        {{ code }}
                                    </button>
                                </div>
                            </div>

                            <!-- Quick Cross-Sell Upsells -->
                            <div v-if="upsells.length" class="pt-2">
                                <div class="text-xs font-extrabold uppercase tracking-wider text-[#5C6370] mb-2.5">
                                    {{ ar ? 'أكمل كورسك بأسعار ممتازة' : 'Athletes Also Added' }}
                                </div>
                                <div class="space-y-2">
                                    <div
                                        v-for="up in upsells"
                                        :key="up.id"
                                        class="flex items-center justify-between gap-2.5 p-2.5 rounded-xl bg-[#F6F7F9] border border-slate-200/70"
                                    >
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <img
                                                :src="up.display_image"
                                                class="w-10 h-10 rounded-lg bg-white object-contain p-1 shrink-0"
                                            />
                                            <div class="min-w-0">
                                                <div dir="ltr" class="text-[11px] font-bold text-[#181A20] rtl:text-right truncate">{{ up.name }}</div>
                                                <div class="text-[11px] font-extrabold text-[#FE831C] tabular-nums">
                                                    {{ formatPrice(up.price) }}
                                                </div>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            @click="addToCart(up, 1, false)"
                                            class="px-2.5 py-1.5 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white text-[11px] font-bold shrink-0 cursor-pointer transition-colors"
                                        >
                                            {{ ar ? '+ إضافة' : '+ Add' }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- STEP 2: EXPRESS EGYPT CHECKOUT (100% BILINGUAL) -->
                    <form
                        v-else-if="step === 'checkout'"
                        @submit.prevent="submitOrder"
                        class="flex-1 overflow-y-auto p-5 space-y-3.5"
                    >
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                {{ ar ? 'الاسم بالكامل *' : 'Full Name *' }}
                            </label>
                            <input
                                v-model="form.customer_name"
                                required
                                type="text"
                                :placeholder="ar ? 'مثال: محمد حسن' : 'e.g. Mohamed Hassan'"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">
                                    {{ ar ? 'رقم الهاتف / واتساب *' : 'Phone / WhatsApp *' }}
                                </label>
                                <input
                                    v-model="form.customer_phone"
                                    required
                                    type="tel"
                                    dir="ltr"
                                    placeholder="01XXXXXXXXX"
                                    class="w-full h-10 px-3.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">
                                    {{ ar ? 'المحافظة *' : 'Governorate *' }}
                                </label>
                                <select
                                    v-model="form.governorate"
                                    class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:border-[#FE831C]"
                                >
                                    <option v-for="gov in egyptGovernorates" :key="gov.en" :value="gov.en">
                                        {{ ar ? gov.ar : gov.en }}
                                    </option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                {{ ar ? 'المنطقة / المدينة *' : 'District / City *' }}
                            </label>
                            <input
                                v-model="form.city"
                                required
                                type="text"
                                :placeholder="ar ? 'مثال: مدينة نصر، المعادي، الشيخ زايد...' : 'e.g. Nasr City, Maadi, Sheikh Zayed...'"
                                class="w-full h-10 px-3.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">
                                {{ ar ? 'العنوان بالتفصيل *' : 'Street Address *' }}
                            </label>
                            <textarea
                                v-model="form.address"
                                required
                                rows="2"
                                :placeholder="ar ? 'اسم الشارع، رقم العمارة، الدور، الشقة...' : 'Building, street, floor, apartment...'"
                                class="w-full p-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                {{ ar ? 'طريقة الدفع' : 'Payment Method' }}
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    v-for="pm in paymentMethods"
                                    :key="pm.id"
                                    type="button"
                                    @click="form.payment_method = pm.id"
                                    class="h-10 px-3 rounded-xl border text-xs font-bold cursor-pointer transition-all"
                                    :class="
                                        form.payment_method === pm.id
                                            ? 'bg-[#0D0F13] text-white border-[#0D0F13]'
                                            : 'bg-white text-slate-700 border-slate-200 hover:border-[#FE831C]'
                                    "
                                >
                                    {{ pm.label }}
                                </button>
                            </div>
                        </div>

                        <!-- Compact Order Summary in Checkout -->
                        <div class="p-3.5 rounded-2xl bg-[#F6F7F9] space-y-1.5 text-xs">
                            <div class="flex justify-between text-slate-500">
                                <span>{{ t('subtotal') }}</span>
                                <span class="font-bold text-[#0D0F13] tabular-nums">{{ formatPrice(cartSubtotal) }}</span>
                            </div>
                            <div v-if="state.couponDiscount > 0" class="flex justify-between text-emerald-600 font-bold">
                                <span>{{ t('discount') }}</span>
                                <span dir="ltr" class="tabular-nums">-{{ formatPrice(state.couponDiscount) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>{{ t('shipping') }}</span>
                                <span class="font-bold" :class="shippingFee === 0 ? 'text-emerald-600' : 'text-[#0D0F13]'">
                                    {{ shippingFee === 0 ? t('free') : formatPrice(shippingFee) }}
                                </span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-extrabold text-[#0D0F13]">
                                <span>{{ t('total') }}</span>
                                <span class="text-[#FE831C] tabular-nums">{{ formatPrice(cartTotal) }}</span>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="submitting"
                            class="w-full h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 shadow-[0_8px_22px_rgba(254,131,28,0.35)] cursor-pointer transition-all mt-2"
                        >
                            <Loader2 v-if="submitting" class="w-4 h-4 animate-spin" />
                            <span>{{ t('placeOrder') }} · {{ formatPrice(cartTotal) }}</span>
                        </button>
                    </form>

                    <!-- STEP 3: ORDER CONFIRMED (100% BILINGUAL) -->
                    <div v-else-if="step === 'success' && confirmedOrder" class="flex-1 overflow-y-auto p-6 text-center space-y-4">
                        <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <CheckCircle2 class="w-9 h-9" />
                        </div>
                        <h4 class="font-display font-extrabold text-3xl text-[#0D0F13]">
                            {{ t('orderSuccess') }}
                        </h4>
                        <p class="text-sm text-[#5C6370]">
                            <template v-if="ar">
                                تم تسجيل طلبك رقم <span dir="ltr" class="font-extrabold text-[#0D0F13] tabular-nums">{{ confirmedOrder.order_number }}</span> بنجاح وسيتواصل معك فريقنا قريباً.
                            </template>
                            <template v-else>
                                Order <span class="font-extrabold text-[#0D0F13] tabular-nums">{{ confirmedOrder.order_number }}</span> has been saved and our team will confirm shortly.
                            </template>
                        </p>

                        <div class="rounded-2xl bg-[#F6F7F9] border border-slate-200 p-4 text-start text-xs space-y-2">
                            <div class="flex justify-between">
                                <span class="text-slate-500">{{ ar ? 'العميل' : 'Customer' }}</span>
                                <span class="font-bold">{{ confirmedOrder.customer_name }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">{{ ar ? 'العنوان' : 'Destination' }}</span>
                                <span class="font-bold">{{ confirmedOrder.city }}، {{ confirmedOrder.governorate }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">{{ ar ? 'الإجمالي المستحق' : 'Total Due' }}</span>
                                <span class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(confirmedOrder.total) }}</span>
                            </div>
                            <div v-if="confirmedOrder.free_shaker_included" class="pt-1 text-emerald-700 font-bold">
                                {{ ar ? '+ شيكر Nutrition Shop برو هدية مجانية مع طلبك!' : '+ FREE Nutrition Shop Pro Shaker Included!' }}
                            </div>
                        </div>

                        <a
                            :href="buildWhatsAppOrderUrl(`Hi Nutrition Shop! I just placed order ${confirmedOrder.order_number} for ${confirmedOrder.total} EGP (${confirmedOrder.city}, ${confirmedOrder.governorate}).`)"
                            target="_blank"
                            rel="noopener"
                            class="w-full h-11 rounded-xl bg-[#25D366] hover:bg-[#1ebe5d] text-white font-bold text-sm flex items-center justify-center gap-2"
                        >
                            <MessageCircle class="w-4.5 h-4.5" />
                            <span>{{ ar ? 'أرسل تأكيد الطلب على واتساب' : 'Send Confirmation on WhatsApp' }}</span>
                        </a>
                    </div>

                    <!-- Footer Totals (Cart Step) -->
                    <div
                        v-if="step === 'cart' && state.cart.length > 0"
                        class="p-5 bg-white border-t border-slate-200 space-y-3"
                    >
                        <div class="space-y-1.5 text-xs">
                            <div class="flex justify-between text-slate-500">
                                <span>{{ t('subtotal') }}</span>
                                <span class="font-bold text-[#181A20] tabular-nums">{{ formatPrice(cartSubtotal) }}</span>
                            </div>
                            <div v-if="state.couponDiscount > 0" class="flex justify-between text-emerald-600 font-bold">
                                <span>{{ t('discount') }} ({{ state.appliedCoupon?.code }})</span>
                                <span dir="ltr" class="tabular-nums">-{{ formatPrice(state.couponDiscount) }}</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>{{ t('shipping') }}</span>
                                <span class="font-bold tabular-nums" :class="shippingFee === 0 ? 'text-emerald-600' : 'text-[#181A20]'">
                                    {{ shippingFee === 0 ? t('free') : formatPrice(shippingFee) }}
                                </span>
                            </div>
                            <div class="flex justify-between items-baseline pt-2 border-t border-slate-100">
                                <span class="font-extrabold text-sm text-[#0D0F13]">{{ t('total') }}</span>
                                <span class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                                    {{ formatPrice(cartTotal) }}
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="step = 'checkout'"
                            class="w-full h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm cursor-pointer shadow-[0_8px_22px_rgba(254,131,28,0.35)] transition-all"
                        >
                            {{ t('checkout') }}
                        </button>

                        <a
                            :href="buildWhatsAppOrderUrl()"
                            target="_blank"
                            rel="noopener"
                            class="w-full h-10 rounded-xl bg-[#25D366]/12 hover:bg-[#25D366]/20 text-[#128C7E] font-bold text-xs flex items-center justify-center gap-2 transition-colors"
                        >
                            <MessageCircle class="w-4 h-4" />
                            <span>{{ t('orderWhatsApp') }}</span>
                        </a>
                    </div>
                </aside>
            </Transition>
        </div>
    </Transition>
</template>
