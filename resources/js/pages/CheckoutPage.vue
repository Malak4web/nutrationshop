<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import {
    ShoppingBag,
    Trash2,
    Minus,
    Plus,
    Truck,
    Gift,
    Tag,
    ShieldCheck,
    Lock,
    Loader2,
    Copy,
    Upload,
    ClipboardPaste,
    Receipt,
    Wallet,
    X,
    ArrowLeft,
    MessageCircle,
    PartyPopper,
    Sparkles,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const router = useRouter();
const {
    state,
    t,
    formatPrice,
    localizedPath,
    updateQty,
    removeFromCart,
    clearCart,
    applyCouponCode,
    removeCoupon,
    cartCount,
    cartSubtotal,
    afterDiscount,
    activeGovernorates,
    selectedGovernorateConfig,
    baseShippingFee,
    freeShippingUnlocked,
    shippingFee,
    cartTotal,
    freeShakerUnlocked,
    buildWhatsAppOrderUrl,
    notify,
} = useStore();

const ar = computed(() => state.lang === 'ar');
const promoInput = ref('');
const submitting = ref(false);
const proofUploading = ref(false);
const proofFileInput = ref(null);

const form = ref({
    customer_name: '',
    customer_phone: '',
    customer_email: '',
    governorate: state.selectedGovernorate || 'Cairo',
    city: '',
    address: '',
    notes: '',
    payment_method: 'cod',
    payment_proof_image: '',
    payment_reference: '',
});

watch(
    () => form.value.governorate,
    (gov) => {
        state.selectedGovernorate = gov;
    },
    { immediate: true }
);

watch(
    activeGovernorates,
    (list) => {
        if (!list.length) return;
        if (!list.some((g) => g.name_en === form.value.governorate)) {
            form.value.governorate = list[0].name_en;
        }
    },
    { immediate: true }
);

const paymentMethods = computed(() => {
    const allowed = selectedGovernorateConfig.value?.effective_payment_methods || [
        'cod',
        'instapay',
        'vodafone_cash',
        'whatsapp',
    ];
    const catalog = [
        { id: 'cod', label: ar.value ? 'الدفع عند الاستلام' : 'Cash on Delivery', enabled: true },
        { id: 'instapay', label: ar.value ? 'إنستا باي (InstaPay)' : 'InstaPay Egypt', enabled: state.store.instapay_enabled !== false },
        { id: 'vodafone_cash', label: ar.value ? 'فودافون كاش' : 'Vodafone Cash', enabled: state.store.vodafone_cash_enabled !== false },
        { id: 'whatsapp', label: ar.value ? 'تأكيد عبر واتساب' : 'Confirm via WhatsApp', enabled: true },
    ];
    const filtered = catalog.filter((m) => m.enabled && allowed.includes(m.id));
    return filtered.length > 0 ? filtered : [catalog[0]];
});

watch(
    paymentMethods,
    (methods) => {
        if (!methods.length) return;
        if (!methods.some((m) => m.id === form.value.payment_method)) {
            form.value.payment_method = methods[0].id;
        }
    },
    { immediate: true }
);

const isTransferPayment = computed(() =>
    ['instapay', 'vodafone_cash'].includes(form.value.payment_method)
);

const freeShipByAmountEnabled = computed(
    () => state.store.free_shipping_by_amount_enabled !== false && Number(state.store.free_shipping_threshold || 0) > 0
);
const freeShipByQtyEnabled = computed(
    () => Boolean(state.store.free_shipping_by_qty_enabled) && Number(state.store.free_shipping_min_qty || 0) > 0
);
const freeShipRemaining = computed(() =>
    freeShipByAmountEnabled.value
        ? Math.max(0, Number(state.store.free_shipping_threshold) - afterDiscount.value)
        : 0
);
const freeShipQtyRemaining = computed(() =>
    freeShipByQtyEnabled.value
        ? Math.max(0, Number(state.store.free_shipping_min_qty) - cartCount.value)
        : 0
);
const freeShakerRemaining = computed(() =>
    Math.max(0, state.store.free_shaker_threshold - afterDiscount.value)
);

const freeShipProgressPct = computed(() => {
    if (freeShippingUnlocked.value) return 100;
    const pcts = [];
    if (freeShipByQtyEnabled.value) {
        pcts.push(Math.min(99, Math.round((cartCount.value / Number(state.store.free_shipping_min_qty || 1)) * 100)));
    }
    if (freeShipByAmountEnabled.value) {
        pcts.push(Math.min(99, Math.round((afterDiscount.value / Number(state.store.free_shipping_threshold || 1)) * 100)));
    }
    return pcts.length ? Math.max(...pcts) : 0;
});

const showConfetti = ref(false);
const confettiPieces = Array.from({ length: 18 }, (_, i) => ({
    id: i,
    left: `${(i * 5.7 + 3) % 96}%`,
    delay: `${(i % 6) * 0.08}s`,
    color: ['#FE831C', '#10B981', '#FACC15', '#3B82F6', '#EC4899', '#FFFFFF'][i % 6],
}));

const triggerCelebration = () => {
    showConfetti.value = true;
    setTimeout(() => {
        showConfetti.value = false;
    }, 2600);
};

watch(freeShippingUnlocked, (unlocked, prev) => {
    if (unlocked && !prev) {
        triggerCelebration();
        notify(
            ar.value
                ? `🎉 مبروك! حصلت على شحن مجاني ووفّرت ${formatPrice(baseShippingFee.value)}!`
                : `🎉 Congrats! You unlocked FREE shipping & saved ${formatPrice(baseShippingFee.value)}!`
        );
    }
});

const quickAddOneMoreUnit = () => {
    const first = state.cart[0];
    if (!first) return;
    updateQty(first.cart_key || first.product_id, 1);
};

// Fire begin_checkout analytics event on entering standalone /checkout page
onMounted(() => {
    state.cartOpen = false;
    if (state.cart.length === 0 || typeof window === 'undefined') return;

    const gaItems = state.cart.map((i) => ({
        item_id: String(i.product_id),
        item_name: i.name,
        item_brand: i.brand || 'Nutrition Shop',
        price: Number(i.price),
        quantity: Number(i.quantity),
    }));

    if (typeof window.gtag === 'function') {
        window.gtag('event', 'begin_checkout', {
            currency: 'EGP',
            value: Number(cartTotal.value),
            coupon: state.appliedCoupon?.code || undefined,
            items: gaItems,
        });
    }
    if (Array.isArray(window.dataLayer)) {
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({
            event: 'begin_checkout',
            ecommerce: {
                currency: 'EGP',
                value: Number(cartTotal.value),
                coupon: state.appliedCoupon?.code || undefined,
                items: gaItems,
            },
        });
    }
    if (typeof window.fbq === 'function') {
        window.fbq('track', 'InitiateCheckout', {
            currency: 'EGP',
            value: Number(cartTotal.value),
            num_items: Number(cartCount.value),
        });
    }
});

const copyTransferText = (val) => {
    if (!val) return;
    navigator.clipboard?.writeText(String(val));
    notify(ar.value ? `تم نسخ ${val}` : `Copied ${val}`);
};

const uploadProofFile = async (file) => {
    if (!file || !file.type.startsWith('image/')) return;
    proofUploading.value = true;
    try {
        const fd = new FormData();
        fd.append('file', file);
        const res = await fetch('/api/orders/payment-proof', {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok || !data.url) {
            notify(data.message || (ar.value ? 'تعذر رفع صورة الإيصال.' : 'Could not upload receipt.'), 'error');
            return;
        }
        form.value.payment_proof_image = data.url;
        notify(ar.value ? 'تم رفع صورة إيصال التحويل بنجاح!' : 'Transfer receipt uploaded!');
    } catch {
        notify(ar.value ? 'خطأ أثناء رفع الإيصال.' : 'Error uploading receipt.', 'error');
    } finally {
        proofUploading.value = false;
    }
};

const onProofFileChange = (e) => {
    const file = e.target.files?.[0];
    if (file) uploadProofFile(file);
    e.target.value = '';
};

const onProofPaste = (e) => {
    const items = e.clipboardData?.items || [];
    for (const item of items) {
        if (item.type?.startsWith('image/')) {
            const blob = item.getAsFile();
            if (blob) {
                e.preventDefault();
                uploadProofFile(blob);
                break;
            }
        }
    }
};

const pasteProofFromClipboard = async () => {
    if (navigator.clipboard?.read) {
        try {
            const items = await navigator.clipboard.read();
            for (const item of items) {
                const imgType = item.types.find((type) => type.startsWith('image/'));
                if (imgType) {
                    const blob = await item.getType(imgType);
                    const file = new File([blob], `receipt-${Date.now()}.png`, { type: imgType });
                    await uploadProofFile(file);
                    return;
                }
            }
            notify(ar.value ? 'انسخ صورة الإيصال أولاً ثم اضغط لصق.' : 'Copy your receipt image first, then tap Paste.', 'error');
        } catch {
            notify(ar.value ? 'اضغط Ctrl+V للصق صورة الإيصال مباشرة.' : 'Press Ctrl+V to paste your receipt screenshot.');
        }
    } else {
        notify(ar.value ? 'اضغط Ctrl+V للصق صورة الإيصال.' : 'Press Ctrl+V to paste your receipt.');
    }
};

const handleApplyPromo = async () => {
    const ok = await applyCouponCode(promoInput.value);
    if (ok) promoInput.value = '';
};

const trackPurchaseEvent = (order) => {
    if (typeof window === 'undefined' || !order) return;
    const gaItems = (order.items || []).map((i) => ({
        item_id: String(i.product_id),
        item_name: i.product_name,
        price: Number(i.unit_price),
        quantity: Number(i.quantity),
    }));

    if (typeof window.gtag === 'function') {
        window.gtag('event', 'purchase', {
            transaction_id: order.order_number,
            currency: 'EGP',
            value: Number(order.total),
            shipping: Number(order.shipping_fee || 0),
            coupon: order.coupon_code || undefined,
            items: gaItems,
        });
    }
    if (Array.isArray(window.dataLayer)) {
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({
            event: 'purchase',
            ecommerce: {
                transaction_id: order.order_number,
                currency: 'EGP',
                value: Number(order.total),
                shipping: Number(order.shipping_fee || 0),
                coupon: order.coupon_code || undefined,
                items: gaItems,
            },
        });
    }
    if (typeof window.fbq === 'function') {
        window.fbq('track', 'Purchase', {
            currency: 'EGP',
            value: Number(order.total),
            content_type: 'product',
            num_items: gaItems.reduce((sum, i) => sum + i.quantity, 0),
        });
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
                    selected_options: i.selected_options || [],
                })),
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            notify(data.message || (ar.value ? 'تعذر إرسال الطلب.' : 'Could not submit order.'), 'error');
            return;
        }

        const order = data.order;
        try {
            sessionStorage.setItem(
                'ns_last_order_v1',
                JSON.stringify({
                    order,
                    admin_whatsapp_url: data.admin_whatsapp_url || '',
                    whatsapp_notified: Boolean(data.whatsapp_notified),
                    email_notified: Boolean(data.email_notified),
                })
            );
        } catch {
            // Ignore storage quota errors
        }

        trackPurchaseEvent(order);
        clearCart();
        router.push(localizedPath(`/checkout/success/${encodeURIComponent(order.order_number)}`));
    } catch {
        notify(ar.value ? 'خطأ في الاتصال أثناء تأكيد الطلب.' : 'Network error while placing order.', 'error');
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        <!-- Breadcrumb / Back -->
        <div class="flex items-center justify-between gap-3 mb-6">
            <div>
                <RouterLink
                    :to="localizedPath('/shop')"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-[#FE831C] mb-1.5 transition-colors"
                >
                    <ArrowLeft class="w-3.5 h-3.5 rtl:rotate-180" />
                    <span>{{ ar ? 'العودة للتسوق' : 'Continue Shopping' }}</span>
                </RouterLink>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] flex items-center gap-2.5">
                    <Lock class="w-6 h-6 text-[#FE831C]" />
                    <span>{{ ar ? 'إتمام الطلب والدفع السريع' : 'Express Checkout' }}</span>
                </h1>
            </div>
            <div class="hidden sm:flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                <ShieldCheck class="w-4 h-4 text-emerald-600" />
                <span>{{ ar ? 'منتجات أصلية 100% · دفع آمن' : '100% Authentic · Secure Checkout' }}</span>
            </div>
        </div>

        <!-- Empty Cart State -->
        <div
            v-if="state.cart.length === 0"
            class="bg-white rounded-3xl border border-slate-200 p-12 text-center space-y-4 max-w-lg mx-auto my-8"
        >
            <div class="w-16 h-16 mx-auto rounded-2xl bg-[#F6F7F9] text-slate-400 flex items-center justify-center">
                <ShoppingBag class="w-8 h-8" />
            </div>
            <h2 class="font-display font-extrabold text-2xl text-[#0D0F13]">{{ t('emptyCart') }}</h2>
            <p class="text-sm text-slate-500">{{ t('emptyCartSub') }}</p>
            <RouterLink
                :to="localizedPath('/shop')"
                class="inline-flex items-center justify-center h-12 px-8 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm transition-colors"
            >
                {{ t('shopNow') }}
            </RouterLink>
        </div>

        <!-- 2-Column Checkout Grid -->
        <div v-else class="space-y-5">
            <!-- CELEBRATION / MOTIVATING FREE-SHIPPING OFFER HERO BANNER -->
            <div
                v-if="freeShipByAmountEnabled || freeShipByQtyEnabled"
                class="relative overflow-hidden rounded-3xl border p-4 sm:p-5 transition-all duration-500"
                :class="
                    freeShippingUnlocked
                        ? 'bg-gradient-to-r from-emerald-600 via-emerald-500 to-teal-500 text-white border-emerald-400 shadow-[0_12px_30px_rgba(16,185,129,0.28)]'
                        : 'bg-gradient-to-r from-[#0D0F13] via-[#161922] to-[#1D2230] text-white border-[#FE831C]/40 shadow-lg'
                "
            >
                <!-- Animated Confetti Burst when Free Shipping is Unlocked -->
                <div v-if="showConfetti" class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                    <span
                        v-for="piece in confettiPieces"
                        :key="piece.id"
                        class="ns-confetti-piece"
                        :style="{
                            left: piece.left,
                            animationDelay: piece.delay,
                            backgroundColor: piece.color,
                        }"
                    />
                </div>

                <!-- UNLOCKED CELEBRATION STATE -->
                <div v-if="freeShippingUnlocked" class="relative z-10 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center shrink-0 animate-bounce">
                            <PartyPopper class="w-6 h-6 text-amber-200" />
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5 font-display font-extrabold text-lg sm:text-xl leading-tight">
                                <Sparkles class="w-4.5 h-4.5 text-amber-200 shrink-0" />
                                <span>
                                    {{ ar ? '🎉 مبروك! حصلت على شحن مجاني تماماً!' : '🎉 Congrats! You Unlocked FREE Shipping!' }}
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-emerald-50 font-semibold mt-0.5">
                                <template v-if="ar">
                                    وفّرت <span class="font-extrabold underline tabular-nums">{{ formatPrice(baseShippingFee) }}</span> مصاريف شحن على طلبك الآن!
                                </template>
                                <template v-else>
                                    You just saved <span class="font-extrabold underline tabular-nums">{{ formatPrice(baseShippingFee) }}</span> on delivery for this order!
                                </template>
                            </p>
                        </div>
                    </div>
                    <span class="px-3.5 py-1.5 rounded-full bg-white text-emerald-700 font-extrabold text-xs shadow-sm">
                        ✓ {{ ar ? 'الشحن: مجاني' : 'Shipping: FREE' }}
                    </span>
                </div>

                <!-- MOTIVATING PROGRESS STATE (BEFORE UNLOCKING) -->
                <div v-else class="relative z-10 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-[#FE831C]/20 border border-[#FE831C]/40 text-[#FE831C] flex items-center justify-center shrink-0">
                                <Truck class="w-5.5 h-5.5" />
                            </div>
                            <div>
                                <div class="font-display font-extrabold text-base sm:text-lg text-white leading-snug">
                                    <template v-if="freeShipByQtyEnabled && freeShipQtyRemaining === 1">
                                        {{ ar ? '🔥 لو طلبت عبوة واحدة تانية هتاخد الشحن مجاني تماماً!' : '🔥 Add just 1 more item to get FREE Shipping!' }}
                                    </template>
                                    <template v-else-if="freeShipByQtyEnabled && freeShipQtyRemaining > 1">
                                        {{ ar ? `🔥 أضف ${freeShipQtyRemaining} عبوات كمان وهتاخد الشحن مجاني تماماً!` : `🔥 Add ${freeShipQtyRemaining} more items to unlock FREE Shipping!` }}
                                    </template>
                                    <template v-else>
                                        {{ ar ? `🔥 أضف منتجات بقيمة ${formatPrice(freeShipRemaining)} واحصل على شحن مجاني!` : `🔥 Add ${formatPrice(freeShipRemaining)} more for FREE Shipping!` }}
                                    </template>
                                </div>
                                <div class="text-[11px] sm:text-xs text-slate-300 mt-0.5">
                                    <template v-if="freeShipByQtyEnabled && freeShipByAmountEnabled">
                                        <template v-if="ar">
                                            أو أكمل طلبك بمبلغ <span class="text-[#FE831C] font-bold">{{ formatPrice(freeShipRemaining) }}</span> — ووفّر <span class="text-emerald-400 font-bold">{{ formatPrice(baseShippingFee) }}</span> شحن!
                                        </template>
                                        <template v-else>
                                            Or add <span class="text-[#FE831C] font-bold">{{ formatPrice(freeShipRemaining) }}</span> more — save <span class="text-emerald-400 font-bold">{{ formatPrice(baseShippingFee) }}</span> on shipping!
                                        </template>
                                    </template>
                                    <template v-else>
                                        <template v-if="ar">
                                            وفّر <span class="text-emerald-400 font-bold">{{ formatPrice(baseShippingFee) }}</span> مصاريف شحن فوراً!
                                        </template>
                                        <template v-else>
                                            Save <span class="text-emerald-400 font-bold">{{ formatPrice(baseShippingFee) }}</span> on delivery instantly!
                                        </template>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                v-if="freeShipByQtyEnabled && state.cart.length > 0"
                                type="button"
                                @click="quickAddOneMoreUnit"
                                class="h-10 px-4 rounded-xl bg-[#FE831C] hover:bg-[#ff963f] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer shadow-md transition-transform active:scale-95"
                            >
                                <Plus class="w-4 h-4" />
                                <span>{{ ar ? 'أضف عبوة إضافية (+1)' : 'Add 1 More Item (+1)' }}</span>
                            </button>
                            <RouterLink
                                :to="localizedPath('/shop')"
                                class="h-10 px-3.5 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs flex items-center gap-1 transition-colors"
                            >
                                <span>{{ ar ? 'تصفح منتج آخر' : 'Browse More' }}</span>
                            </RouterLink>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-[11px] font-bold text-slate-300">
                            <span v-if="freeShipByQtyEnabled">
                                {{ ar ? `العبوات في السلة: ${cartCount} من ${state.store.free_shipping_min_qty}` : `Items in cart: ${cartCount} of ${state.store.free_shipping_min_qty}` }}
                            </span>
                            <span v-else>
                                {{ ar ? `المبلغ الحالي: ${formatPrice(afterDiscount)} من ${formatPrice(state.store.free_shipping_threshold)}` : `Current total: ${formatPrice(afterDiscount)} of ${formatPrice(state.store.free_shipping_threshold)}` }}
                            </span>
                            <span class="text-[#FE831C] tabular-nums">{{ freeShipProgressPct }}%</span>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-white/15 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-[#FE831C] to-amber-300 transition-all duration-500"
                                :style="{ width: `${freeShipProgressPct}%` }"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-6 items-start">
            <!-- LEFT: Shipping & Payment Form -->
            <form
                @submit.prevent="submitOrder"
                class="lg:col-span-7 bg-white rounded-3xl border border-slate-200 p-5 sm:p-7 space-y-5 shadow-2xs"
            >
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                        {{ ar ? '1. بيانات العميل وعنوان التوصيل' : '1. Customer & Delivery Details' }}
                    </h2>
                </div>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'الاسم بالكامل *' : 'Full Name *' }}
                        </label>
                        <input
                            v-model="form.customer_name"
                            required
                            type="text"
                            :placeholder="ar ? 'مثال: محمد حسن' : 'e.g. Mohamed Hassan'"
                            class="w-full h-11 px-4 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'رقم الهاتف / واتساب *' : 'Phone / WhatsApp *' }}
                        </label>
                        <input
                            v-model="form.customer_phone"
                            required
                            type="tel"
                            dir="ltr"
                            placeholder="01XXXXXXXXX"
                            class="w-full h-11 px-4 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'البريد الإلكتروني (اختياري)' : 'Email (optional)' }}
                        </label>
                        <input
                            v-model="form.customer_email"
                            type="email"
                            dir="ltr"
                            placeholder="name@example.com"
                            class="w-full h-11 px-4 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'المحافظة *' : 'Governorate *' }}
                        </label>
                        <select
                            v-model="form.governorate"
                            class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm bg-white font-bold focus:outline-none focus:border-[#FE831C]"
                        >
                            <option v-for="gov in activeGovernorates" :key="gov.name_en" :value="gov.name_en">
                                {{ ar ? gov.name_ar : gov.name_en }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'المنطقة / المدينة *' : 'District / City *' }}
                        </label>
                        <input
                            v-model="form.city"
                            required
                            type="text"
                            :placeholder="ar ? 'مثال: مدينة نصر، المعادي، الشيخ زايد...' : 'e.g. Nasr City, Maadi, Sheikh Zayed...'"
                            class="w-full h-11 px-4 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'العنوان بالتفصيل *' : 'Street Address *' }}
                        </label>
                        <textarea
                            v-model="form.address"
                            required
                            rows="2"
                            :placeholder="ar ? 'اسم الشارع، رقم العمارة، الدور، الشقة، علامة مميزة...' : 'Building, street, floor, apartment, landmark...'"
                            class="w-full p-3.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">
                            {{ ar ? 'ملاحظات إضافية للتوصيل (اختياري)' : 'Delivery Notes (optional)' }}
                        </label>
                        <input
                            v-model="form.notes"
                            type="text"
                            :placeholder="ar ? 'مثال: الاتصال قبل الوصول بنصف ساعة...' : 'e.g. Call 30 mins before delivery...'"
                            class="w-full h-11 px-4 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                        />
                    </div>
                </div>

                <!-- 2. Payment Method -->
                <div class="pt-2 border-t border-slate-100 space-y-3">
                    <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                        {{ ar ? '2. طريقة الدفع' : '2. Payment Method' }}
                    </h2>
                    <div class="grid sm:grid-cols-2 gap-2.5">
                        <button
                            v-for="pm in paymentMethods"
                            :key="pm.id"
                            type="button"
                            @click="form.payment_method = pm.id"
                            class="h-12 px-4 rounded-xl border text-xs font-extrabold cursor-pointer transition-all"
                            :class="
                                form.payment_method === pm.id
                                    ? 'bg-[#0D0F13] text-white border-[#0D0F13] shadow-md'
                                    : 'bg-white text-slate-700 border-slate-200 hover:border-[#FE831C]'
                            "
                        >
                            {{ pm.label }}
                        </button>
                    </div>
                </div>

                <!-- InstaPay / Vodafone Cash Transfer & Proof Upload Panel -->
                <div
                    v-if="isTransferPayment"
                    @paste="onProofPaste"
                    class="rounded-2xl border-2 p-4 space-y-3 text-xs"
                    :class="
                        form.payment_method === 'instapay'
                            ? 'border-purple-200 bg-purple-50/60'
                            : 'border-rose-200 bg-rose-50/60'
                    "
                >
                    <div class="flex items-center justify-between">
                        <div
                            class="font-extrabold text-sm flex items-center gap-1.5"
                            :class="form.payment_method === 'instapay' ? 'text-purple-900' : 'text-rose-900'"
                        >
                            <Wallet class="w-4 h-4" />
                            <span>
                                {{ form.payment_method === 'instapay'
                                    ? (ar ? 'التحويل عبر إنستا باي (InstaPay)' : 'Transfer via InstaPay')
                                    : (ar ? 'التحويل عبر فودافون كاش' : 'Transfer via Vodafone Cash') }}
                            </span>
                        </div>
                        <span class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(cartTotal) }}</span>
                    </div>

                    <div class="p-3 rounded-xl bg-white border border-slate-200 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[10px] font-bold text-slate-400">
                                {{ form.payment_method === 'instapay'
                                    ? (state.store.instapay_name || (ar ? 'حساب إنستا باي' : 'InstaPay Account'))
                                    : (state.store.vodafone_cash_name || (ar ? 'محفظة فودافون كاش' : 'Vodafone Cash Wallet')) }}
                            </div>
                            <div dir="ltr" class="font-display font-extrabold text-base text-[#0D0F13] truncate tabular-nums">
                                {{
                                    form.payment_method === 'instapay'
                                        ? (state.store.instapay_handle || state.store.phone)
                                        : (state.store.vodafone_cash_number || state.store.phone)
                                }}
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="copyTransferText(form.payment_method === 'instapay' ? (state.store.instapay_handle || state.store.phone) : (state.store.vodafone_cash_number || state.store.phone))"
                            class="h-9 px-3 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold flex items-center gap-1 shrink-0 cursor-pointer transition-colors"
                        >
                            <Copy class="w-3.5 h-3.5" />
                            <span>{{ ar ? 'نسخ' : 'Copy' }}</span>
                        </button>
                    </div>

                    <p class="text-[11px] text-slate-600 leading-relaxed">
                        {{ ar
                            ? (state.store.payment_instructions_ar || 'بعد التحويل، ارفع صورة إيصال التحويل أو اسكرين شوت وسيتم تأكيد طلبك فوراً.')
                            : (state.store.payment_instructions_en || 'After transferring, upload your receipt screenshot below so our team confirms your order immediately.') }}
                    </p>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-700 mb-1">
                            {{ ar ? 'الرقم المحوّل منه أو رقم العملية (اختياري)' : 'Sender Number / Transaction Ref (optional)' }}
                        </label>
                        <input
                            v-model="form.payment_reference"
                            type="text"
                            dir="ltr"
                            :placeholder="ar ? '010XXXXXXXX أو رقم المرجع' : '010XXXXXXXX or Ref #'"
                            class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs"
                        />
                    </div>

                    <div class="space-y-2">
                        <label class="block text-[11px] font-extrabold text-[#0D0F13] flex items-center gap-1">
                            <Receipt class="w-3.5 h-3.5 text-[#FE831C]" />
                            <span>{{ ar ? 'ارفع أو الصق صورة إيصال التحويل' : 'Upload or Paste Transfer Receipt' }}</span>
                        </label>
                        <input
                            ref="proofFileInput"
                            type="file"
                            accept="image/*"
                            class="hidden"
                            @change="onProofFileChange"
                        />

                        <div v-if="form.payment_proof_image" class="relative rounded-xl border border-emerald-300 bg-white p-2">
                            <img :src="form.payment_proof_image" alt="Transfer Receipt" class="w-full max-h-44 object-contain rounded-lg" />
                            <button
                                type="button"
                                @click="form.payment_proof_image = ''"
                                class="absolute top-2 end-2 w-7 h-7 rounded-full bg-rose-600 text-white flex items-center justify-center shadow cursor-pointer"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                            <div class="text-center text-[10px] font-extrabold text-emerald-700 mt-1">
                                ✓ {{ ar ? 'تم إرفاق صورة الإيصال بنجاح' : 'Transfer receipt attached' }}
                            </div>
                        </div>

                        <div v-else class="flex gap-2">
                            <button
                                type="button"
                                :disabled="proofUploading"
                                @click="proofFileInput?.click()"
                                class="flex-1 h-10 rounded-xl bg-[#0D0F13] text-white font-bold flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <Loader2 v-if="proofUploading" class="w-4 h-4 animate-spin" />
                                <Upload v-else class="w-4 h-4 text-[#FE831C]" />
                                <span>{{ ar ? 'رفع صورة الإيصال' : 'Upload Screenshot' }}</span>
                            </button>
                            <button
                                type="button"
                                :disabled="proofUploading"
                                @click="pasteProofFromClipboard"
                                class="h-10 px-3 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold flex items-center gap-1 cursor-pointer"
                            >
                                <ClipboardPaste class="w-4 h-4" />
                                <span>{{ ar ? 'لصق' : 'Paste' }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    :disabled="submitting"
                    class="w-full h-13 rounded-2xl bg-[#FE831C] hover:bg-[#E06B0A] disabled:opacity-60 text-[#0D0F13] font-extrabold text-base flex items-center justify-center gap-2 shadow-[0_10px_26px_rgba(254,131,28,0.35)] cursor-pointer transition-all"
                >
                    <Loader2 v-if="submitting" class="w-5 h-5 animate-spin" />
                    <span>{{ t('placeOrder') }} · {{ formatPrice(cartTotal) }}</span>
                </button>
            </form>

            <!-- RIGHT: Order Summary & Cart Items -->
            <aside class="lg:col-span-5 space-y-4 lg:sticky lg:top-24">
                <div class="bg-white rounded-3xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                            {{ ar ? 'ملخص الطلب' : 'Order Summary' }}
                        </h2>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#F6F7F9] text-xs font-extrabold text-slate-600 tabular-nums">
                            {{ cartCount }} {{ ar ? 'قطعة' : 'item(s)' }}
                        </span>
                    </div>

                    <!-- Free Shipping Offer Banner -->
                    <div
                        v-if="freeShipByAmountEnabled || freeShipByQtyEnabled || freeShakerUnlocked"
                        class="p-3 rounded-2xl text-xs font-bold flex items-center gap-2"
                        :class="freeShippingUnlocked ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-[#F6F7F9] text-[#181A20] border border-slate-200/80'"
                    >
                        <Truck v-if="!freeShippingUnlocked" class="w-4 h-4 text-[#FE831C] shrink-0" />
                        <Gift v-else class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span v-if="!freeShippingUnlocked && freeShipByAmountEnabled && freeShipByQtyEnabled">
                            <template v-if="ar">أضف {{ formatPrice(freeShipRemaining) }} أو {{ freeShipQtyRemaining }} قطع للشحن المجاني!</template>
                            <template v-else>Add {{ formatPrice(freeShipRemaining) }} or {{ freeShipQtyRemaining }} more item(s) for FREE shipping!</template>
                        </span>
                        <span v-else-if="!freeShippingUnlocked && freeShipByQtyEnabled">
                            <template v-if="ar">أضف {{ freeShipQtyRemaining }} قطع إضافية للشحن المجاني!</template>
                            <template v-else>Add {{ freeShipQtyRemaining }} more item(s) for FREE shipping!</template>
                        </span>
                        <span v-else-if="!freeShippingUnlocked && freeShipByAmountEnabled">
                            <template v-if="ar">أضف {{ formatPrice(freeShipRemaining) }} للشحن المجاني!</template>
                            <template v-else>Add {{ formatPrice(freeShipRemaining) }} for FREE shipping!</template>
                        </span>
                        <span v-else-if="freeShakerRemaining > 0">
                            <template v-if="ar">الشحن مجاني! أضف {{ formatPrice(freeShakerRemaining) }} لشيكر برو هدية</template>
                            <template v-else>FREE Shipping unlocked! Add {{ formatPrice(freeShakerRemaining) }} for a FREE Pro Shaker</template>
                        </span>
                        <span v-else>
                            {{ ar ? 'مبروك! شحن مجاني + شيكر برو هدية!' : 'FREE Shipping + FREE Pro Shaker Unlocked!' }}
                        </span>
                    </div>

                    <!-- Items List -->
                    <div class="space-y-3 max-h-80 overflow-y-auto pe-1">
                        <div
                            v-for="item in state.cart"
                            :key="item.cart_key || item.product_id"
                            class="flex gap-3 p-2.5 rounded-2xl border border-slate-100 bg-[#F9FAFB]"
                        >
                            <img :src="item.image" :alt="item.name" class="w-14 h-14 rounded-xl bg-white object-contain p-1 shrink-0" />
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-2">
                                    <div dir="ltr" class="text-xs font-bold text-[#181A20] rtl:text-right line-clamp-2">{{ item.name }}</div>
                                    <button
                                        type="button"
                                        @click="removeFromCart(item.cart_key || item.product_id)"
                                        class="text-slate-400 hover:text-rose-500 cursor-pointer shrink-0"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                                <div v-if="item.selected_options?.length" class="flex flex-wrap gap-1 mt-1">
                                    <span
                                        v-for="(opt, oi) in item.selected_options"
                                        :key="oi"
                                        class="px-1.5 py-0.5 rounded bg-[#E1EBFF] text-[#1C61E7] text-[10px] font-bold"
                                    >
                                        {{ ar && opt.name_ar ? opt.name_ar : opt.name }}: {{ ar && opt.value_ar ? opt.value_ar : opt.value }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between mt-2">
                                    <div class="flex items-center rounded-lg border border-slate-200 bg-white">
                                        <button type="button" @click="updateQty(item.cart_key || item.product_id, -1)" class="w-6 h-6 flex items-center justify-center text-slate-600 cursor-pointer">
                                            <Minus class="w-3 h-3" />
                                        </button>
                                        <span class="w-6 text-center text-xs font-extrabold tabular-nums">{{ item.quantity }}</span>
                                        <button type="button" @click="updateQty(item.cart_key || item.product_id, 1)" class="w-6 h-6 flex items-center justify-center text-slate-600 cursor-pointer">
                                            <Plus class="w-3 h-3" />
                                        </button>
                                    </div>
                                    <span class="text-xs font-extrabold text-[#0D0F13] tabular-nums">
                                        {{ formatPrice(item.price * item.quantity) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Promo Code -->
                    <div class="p-3 rounded-2xl bg-[#F6F7F9] border border-slate-200/80">
                        <div v-if="state.appliedCoupon" class="flex items-center justify-between text-xs">
                            <span class="flex items-center gap-1.5 font-bold text-emerald-700">
                                <Tag class="w-3.5 h-3.5" />
                                {{ state.appliedCoupon.code }} (-{{ formatPrice(state.couponDiscount) }})
                            </span>
                            <button type="button" @click="removeCoupon" class="text-rose-600 font-bold hover:underline cursor-pointer">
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
                            <button type="submit" class="h-9 px-4 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white text-xs font-bold cursor-pointer transition-colors">
                                {{ t('applyCode') }}
                            </button>
                        </form>
                    </div>

                    <!-- Totals Breakdown -->
                    <div class="space-y-2 pt-2 border-t border-slate-100 text-xs">
                        <div class="flex justify-between text-slate-500">
                            <span>{{ t('subtotal') }}</span>
                            <span class="font-bold text-[#0D0F13] tabular-nums">{{ formatPrice(cartSubtotal) }}</span>
                        </div>
                        <div v-if="state.couponDiscount > 0" class="flex justify-between text-emerald-600 font-bold">
                            <span>{{ t('discount') }}</span>
                            <span dir="ltr" class="tabular-nums">-{{ formatPrice(state.couponDiscount) }}</span>
                        </div>
                        <div class="flex justify-between text-slate-500">
                            <span>
                                {{ t('shipping') }}
                                <span v-if="selectedGovernorateConfig" class="text-[11px] text-slate-400">
                                    ({{ ar ? selectedGovernorateConfig.name_ar : selectedGovernorateConfig.name_en }})
                                </span>
                            </span>
                            <span class="font-bold tabular-nums" :class="shippingFee === 0 ? 'text-emerald-600' : 'text-[#0D0F13]'">
                                {{ shippingFee === 0 ? t('free') : formatPrice(shippingFee) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-baseline pt-3 border-t border-slate-200 text-base font-extrabold text-[#0D0F13]">
                            <span>{{ t('total') }}</span>
                            <span class="font-display text-2xl text-[#FE831C] tabular-nums">{{ formatPrice(cartTotal) }}</span>
                        </div>
                    </div>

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
            </div>
        </div>
    </div>
</template>

<style scoped>
.ns-confetti-piece {
    position: absolute;
    top: -12px;
    width: 8px;
    height: 14px;
    border-radius: 2px;
    opacity: 0;
    animation: ns-confetti-fall 2.2s cubic-bezier(0.2, 0.7, 0.3, 1) forwards;
}

@keyframes ns-confetti-fall {
    0% {
        transform: translateY(0) rotate(0deg) scale(1);
        opacity: 1;
    }
    70% {
        opacity: 1;
    }
    100% {
        transform: translateY(150px) rotate(520deg) scale(0.8);
        opacity: 0;
    }
}
</style>
