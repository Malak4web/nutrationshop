<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute, useRouter, RouterLink } from 'vue-router';
import {
    ChevronLeft,
    Home,
    LayoutGrid,
    Heart,
    ShoppingBag,
    Star,
    CheckCircle2,
    Minus,
    Plus,
    MessageCircle,
    ChevronDown,
    ShieldCheck,
    Truck,
    Sparkles,
} from 'lucide-vue-next';
import { useStore } from '../../store/useStore';
import MobileProductTile from '../components/MobileProductTile.vue';
import ProductOptionsSelector from '../../components/ProductOptionsSelector.vue';

const route = useRoute();
const router = useRouter();
const { state, t, formatPrice, addToCart, toggleWishlist, cartCount, buildWhatsAppOrderUrl } = useStore();

const loading = ref(true);
const product = ref(null);
const related = ref([]);
const activeImgIdx = ref(0);
const qty = ref(1);
const selectedOptions = ref([]);
const priceDelta = ref(0);
const openAccordion = ref('desc');

const effectiveUnitPrice = computed(() =>
    product.value ? Math.max(1, Number(product.value.price) + Number(priceDelta.value || 0)) : 0
);

const loadProduct = async (slug) => {
    loading.value = true;
    qty.value = 1;
    activeImgIdx.value = 0;
    try {
        const res = await fetch(`/api/store/products/${slug}`);
        if (res.ok) {
            const data = await res.json();
            product.value = data.product;
            related.value = data.related || [];
        } else {
            product.value = null;
        }
    } finally {
        loading.value = false;
        window.scrollTo({ top: 0 });
    }
};

const gallery = computed(() => {
    if (!product.value) return [];
    const g = product.value.display_gallery;
    return g?.length ? g : [product.value.display_image].filter(Boolean);
});

const activeImg = computed(() => gallery.value[activeImgIdx.value] || '');

watch(() => route.params.slug, (s) => {
    if (s) loadProduct(s);
});

onMounted(() => loadProduct(route.params.slug));
</script>

<template>
    <div v-if="loading" class="animate-pulse">
        <div class="w-full h-[380px] bg-slate-200" />
        <div class="p-5 space-y-4">
            <div class="h-6 w-32 bg-slate-200 rounded-lg" />
            <div class="h-8 w-full bg-slate-200 rounded-xl" />
            <div class="h-12 w-40 bg-slate-200 rounded-xl" />
        </div>
    </div>

    <div v-else-if="!product" class="p-10 text-center space-y-4">
        <p class="font-bold text-lg">{{ state.lang === 'ar' ? 'المنتج غير موجود' : 'Product Not Found' }}</p>
        <RouterLink to="/shop" class="inline-flex h-11 px-6 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm items-center">
            {{ state.lang === 'ar' ? 'العودة للمتجر' : 'Back to Store' }}
        </RouterLink>
    </div>

    <div v-else class="bg-[#F3F5F8] min-h-screen">
        <!-- FULL-BLEED IMMERSIVE HERO IMAGE WITH FLOATING NATIVE CONTROLS -->
        <div
            class="relative w-full h-[390px] overflow-hidden flex items-center justify-center"
            :class="activeImg?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-white p-10'"
        >
            <!-- Floating App Header Overlay (1-Tap Back, Home, Categories, Heart, Bag) -->
            <div class="absolute top-4 inset-x-4 z-20 flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="router.back()"
                        class="w-10 h-10 rounded-full bg-black/45 backdrop-blur-md text-white flex items-center justify-center active:scale-90"
                        aria-label="Back"
                    >
                        <ChevronLeft class="w-5 h-5 rtl:rotate-180" />
                    </button>
                    <RouterLink
                        to="/"
                        class="w-10 h-10 rounded-full bg-black/45 backdrop-blur-md text-white flex items-center justify-center active:scale-90"
                        :aria-label="state.lang === 'ar' ? 'الرئيسية' : 'Home'"
                    >
                        <Home class="w-4.5 h-4.5" />
                    </RouterLink>
                    <RouterLink
                        to="/categories"
                        class="w-10 h-10 rounded-full bg-black/45 backdrop-blur-md text-white flex items-center justify-center active:scale-90"
                        :aria-label="state.lang === 'ar' ? 'التصنيفات' : 'Categories'"
                    >
                        <LayoutGrid class="w-4.5 h-4.5" />
                    </RouterLink>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="toggleWishlist(product.id)"
                        class="w-10 h-10 rounded-full bg-black/45 backdrop-blur-md flex items-center justify-center active:scale-90"
                        :class="state.wishlist.includes(product.id) ? 'text-rose-400' : 'text-white'"
                    >
                        <Heart class="w-4.5 h-4.5" :class="{ 'fill-current': state.wishlist.includes(product.id) }" />
                    </button>
                    <button
                        type="button"
                        @click="state.cartOpen = true"
                        class="relative w-10 h-10 rounded-full bg-black/45 backdrop-blur-md text-white flex items-center justify-center active:scale-90"
                    >
                        <ShoppingBag class="w-4.5 h-4.5" />
                        <span
                            v-if="cartCount > 0"
                            class="absolute -top-1 -end-1 min-w-4.5 h-4.5 px-1 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold flex items-center justify-center tabular-nums"
                        >
                            {{ cartCount }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Main Image -->
            <img
                :src="activeImg"
                :alt="product.name"
                class="w-full h-full transition-all duration-300"
                :class="activeImg?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
            />

            <!-- Discount Badge -->
            <span
                v-if="product.discount_percent > 0"
                dir="ltr"
                class="absolute bottom-10 start-4 z-10 px-3 py-1 rounded-full bg-[#FE831C] text-[#0D0F13] text-xs font-extrabold tabular-nums shadow-lg"
            >
                -{{ product.discount_percent }}%
            </span>

            <!-- Gallery Dots / Switcher -->
            <div v-if="gallery.length > 1" class="absolute bottom-10 end-4 z-10 flex items-center gap-1.5 bg-black/45 backdrop-blur-md px-2.5 py-1.5 rounded-full">
                <button
                    v-for="(g, i) in gallery"
                    :key="i"
                    type="button"
                    @click="activeImgIdx = i"
                    class="h-2 rounded-full transition-all"
                    :class="activeImgIdx === i ? 'w-5 bg-[#FE831C]' : 'w-2 bg-white/50'"
                />
            </div>
        </div>

        <!-- CURVED NATIVE WHITE CONTENT SHEET -->
        <div class="relative -mt-6 rounded-t-[28px] bg-white px-4 pt-5 pb-6 space-y-5 shadow-[0_-8px_30px_rgba(13,15,19,0.08)]">
            <!-- Thumbnail Strip if multiple images -->
            <div v-if="gallery.length > 1" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <button
                    v-for="(img, idx) in gallery"
                    :key="idx"
                    type="button"
                    @click="activeImgIdx = idx"
                    class="w-14 h-14 rounded-xl border-2 overflow-hidden shrink-0 transition-all"
                    :class="activeImgIdx === idx ? 'border-[#FE831C]' : 'border-slate-200'"
                >
                    <img
                        :src="img"
                        class="w-full h-full"
                        :class="img.includes('/images/studio/') ? 'object-cover bg-[#0D0F13]' : 'object-contain bg-white p-1'"
                    />
                </button>
            </div>

            <!-- Brand & Rating -->
            <div class="flex items-center justify-between gap-2">
                <span dir="ltr" class="px-3 py-1 rounded-full bg-[#E1EBFF] text-[#1C61E7] text-[11px] font-extrabold uppercase">
                    {{ product.brand }}
                </span>
                <span class="flex items-center gap-1 text-xs font-bold text-amber-500 tabular-nums">
                    <Star class="w-4 h-4 fill-current" />
                    <span>{{ product.rating }}</span>
                    <span class="text-[#5C6370]">({{ product.reviews_count }} {{ state.lang === 'ar' ? 'تقييم' : 'reviews' }})</span>
                </span>
            </div>

            <!-- Product Name -->
            <h1 dir="ltr" class="font-display font-extrabold text-2xl text-[#0D0F13] rtl:text-right leading-snug">
                {{ product.name }}
            </h1>

            <!-- Price Strip -->
            <div class="flex items-baseline justify-between gap-2 p-3.5 rounded-2xl bg-[#F6F7F9]">
                <div class="flex items-baseline gap-2.5">
                    <span class="font-display font-extrabold text-3xl text-[#FE831C] tabular-nums">
                        {{ formatPrice(effectiveUnitPrice) }}
                    </span>
                    <span v-if="product.sale_price" class="text-sm text-slate-400 line-through tabular-nums">
                        {{ formatPrice(product.regular_price) }}
                    </span>
                </div>
                <span v-if="product.savings_amount > 0" class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 text-[11px] font-extrabold tabular-nums">
                    {{ t('save') }} {{ formatPrice(product.savings_amount) }}
                </span>
            </div>

            <!-- Dynamic Product Options on Mobile PDP -->
            <div v-if="product.options?.length" class="p-3.5 rounded-2xl bg-[#F8F9FB] border border-slate-200/80">
                <ProductOptionsSelector
                    :options="product.options"
                    @update:selected="selectedOptions = $event"
                    @update:price-delta="priceDelta = $event"
                />
            </div>

            <!-- 3 Compact Specs -->
            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="p-2.5 rounded-2xl bg-[#F6F7F9]">
                    <div class="text-[10px] font-semibold text-[#5C6370]">{{ state.lang === 'ar' ? 'الحصص' : 'Servings' }}</div>
                    <div dir="ltr" class="text-xs font-extrabold text-[#0D0F13] mt-0.5">{{ product.servings || 'Standard' }}</div>
                </div>
                <div class="p-2.5 rounded-2xl bg-[#F6F7F9]">
                    <div class="text-[10px] font-semibold text-[#5C6370]">{{ state.lang === 'ar' ? 'الحجم' : 'Weight' }}</div>
                    <div dir="ltr" class="text-xs font-extrabold text-[#0D0F13] mt-0.5">{{ product.weight || 'Sealed' }}</div>
                </div>
                <div class="p-2.5 rounded-2xl bg-emerald-50">
                    <div class="text-[10px] font-semibold text-emerald-700">{{ state.lang === 'ar' ? 'المخزون' : 'Stock' }}</div>
                    <div class="text-xs font-extrabold text-emerald-800 mt-0.5 tabular-nums">
                        {{ product.stock > 0 ? (state.lang === 'ar' ? `متوفر (${product.stock})` : `In Stock (${product.stock})`) : 'Out' }}
                    </div>
                </div>
            </div>

            <!-- Highlights -->
            <ul v-if="product.highlights?.length" class="space-y-2">
                <li v-for="(h, idx) in product.highlights" :key="idx" class="flex items-center gap-2 text-xs font-bold text-[#181A20]">
                    <CheckCircle2 class="w-4 h-4 text-[#FE831C] shrink-0" />
                    <span dir="ltr">{{ h }}</span>
                </li>
            </ul>

            <!-- Native Accordions -->
            <div class="divide-y divide-slate-100 border-t border-b border-slate-100">
                <div>
                    <button
                        type="button"
                        @click="openAccordion = openAccordion === 'desc' ? '' : 'desc'"
                        class="w-full py-3.5 flex items-center justify-between text-xs font-extrabold text-[#0D0F13]"
                    >
                        <span>{{ state.lang === 'ar' ? 'الوصف والتركيبة' : 'Formula & Description' }}</span>
                        <ChevronDown class="w-4 h-4 transition-transform" :class="{ 'rotate-180': openAccordion === 'desc' }" />
                    </button>
                    <p v-if="openAccordion === 'desc'" class="pb-4 text-xs text-[#5C6370] leading-relaxed">
                        {{ product.short_description || `${product.name} — 100% authentic sealed supplement delivered fast across Egypt.` }}
                    </p>
                </div>

                <div>
                    <button
                        type="button"
                        @click="openAccordion = openAccordion === 'ship' ? '' : 'ship'"
                        class="w-full py-3.5 flex items-center justify-between text-xs font-extrabold text-[#0D0F13]"
                    >
                        <span>{{ state.lang === 'ar' ? 'الشحن السريع وضمان الأصالة' : 'Egypt Delivery & Authenticity' }}</span>
                        <ChevronDown class="w-4 h-4 transition-transform" :class="{ 'rotate-180': openAccordion === 'ship' }" />
                    </button>
                    <div v-if="openAccordion === 'ship'" class="pb-4 space-y-2 text-xs text-[#5C6370]">
                        <div class="flex items-center gap-2">
                            <ShieldCheck class="w-4 h-4 text-[#1C61E7] shrink-0" />
                            <span>{{ state.lang === 'ar' ? 'أصلي ومختوم 100% — افحص قبل الدفع' : '100% Factory Sealed — Inspect on delivery' }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Truck class="w-4 h-4 text-[#FE831C] shrink-0" />
                            <span>{{ state.lang === 'ar' ? 'توصيل خلال 24–48 ساعة لكل مصر (مجاني فوق 2,500 ج.م)' : '24–48h All Egypt (Free over 2,500 EGP)' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Products Horizontal Shelf -->
            <div v-if="related.length" class="space-y-3 pt-2">
                <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                    {{ state.lang === 'ar' ? 'منتجات مشابهة' : 'You May Also Like' }}
                </h2>
                <div class="grid grid-cols-2 gap-3">
                    <MobileProductTile v-for="rel in related.slice(0, 4)" :key="rel.id" :product="rel" />
                </div>
            </div>
        </div>

        <!-- FLOATING NATIVE BOTTOM BUY DOCK (Single clean bar — no double-bar clutter!) -->
        <div class="fixed bottom-3 inset-x-3 z-40 bg-[#0D0F13]/96 backdrop-blur-xl rounded-[24px] border border-white/12 p-2.5 flex items-center gap-2 shadow-[0_14px_36px_rgba(13,15,19,0.42)]">
            <!-- Qty Stepper -->
            <div class="flex items-center rounded-2xl bg-white/10 h-11 px-1 shrink-0">
                <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-8 h-full text-white flex items-center justify-center active:scale-90">
                    <Minus class="w-3.5 h-3.5" />
                </button>
                <span class="w-6 text-center text-xs font-extrabold text-white tabular-nums">{{ qty }}</span>
                <button type="button" @click="qty = Math.min(20, qty + 1)" class="w-8 h-full text-white flex items-center justify-center active:scale-90">
                    <Plus class="w-3.5 h-3.5" />
                </button>
            </div>

            <!-- Primary Orange Add Button -->
            <button
                type="button"
                @click="addToCart(product, qty, true, selectedOptions)"
                class="flex-1 h-11 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-xs flex items-center justify-center gap-1.5 active:scale-[0.98] shadow-[0_6px_18px_rgba(254,131,28,0.4)]"
            >
                <ShoppingBag class="w-4 h-4" />
                <span>{{ t('addToCart') }} · {{ formatPrice(effectiveUnitPrice * qty) }}</span>
            </button>

            <!-- WhatsApp Direct Circle -->
            <a
                :href="buildWhatsAppOrderUrl(`Hello Nutrition Shop! I want to order: ${product.name} × ${qty} (${product.price * qty} EGP)`)"
                target="_blank"
                rel="noopener"
                class="w-11 h-11 rounded-2xl bg-[#25D366] text-white flex items-center justify-center shrink-0 active:scale-90"
                aria-label="Order via WhatsApp"
            >
                <MessageCircle class="w-5 h-5" />
            </a>
        </div>
    </div>
</template>
