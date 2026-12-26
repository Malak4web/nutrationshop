<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute, useRouter, RouterLink } from 'vue-router';
import {
    ChevronRight,
    ShoppingBag,
    Heart,
    ArrowLeftRight,
    CheckCircle2,
    ShieldCheck,
    Truck,
    Minus,
    Plus,
    MessageCircle,
    Star,
    Package,
    Sparkles,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import ProductCard from '../components/ProductCard.vue';
import FaqAccordion from '../components/FaqAccordion.vue';
import ProductOptionsSelector from '../components/ProductOptionsSelector.vue';

const route = useRoute();
const router = useRouter();
const { state, t, formatPrice, localizedPath, addToCart, toggleWishlist, toggleCompare, buildWhatsAppOrderUrl, notify } = useStore();

const handleBuyNow = (prod, quantity, opts) => {
    addToCart(prod, quantity, false, opts);
    router.push(localizedPath('/checkout'));
};

const loading = ref(true);
const product = ref(null);
const brandSlug = ref(null);
const faqs = ref([]);
const reviews = ref([]);
const related = ref([]);
const activeImg = ref('');
const qty = ref(1);
const selectedOptions = ref([]);
const priceDelta = ref(0);
const activeTab = ref('overview'); // 'overview' | 'usage' | 'shipping'

const effectiveUnitPrice = computed(() =>
    product.value ? Math.max(1, Number(product.value.price) + Number(priceDelta.value || 0)) : 0
);

const reviewForm = ref({
    author_name: '',
    city: '',
    rating: 5,
    title: '',
    body: '',
});
const submittingReview = ref(false);

const submitReview = async () => {
    if (!product.value || !reviewForm.value.author_name.trim() || !reviewForm.value.body.trim()) return;
    submittingReview.value = true;
    try {
        const res = await fetch(`/api/store/products/${product.value.slug}/reviews`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(reviewForm.value),
        });
        const data = await res.json();
        if (res.ok && data.review) {
            reviews.value = [data.review, ...reviews.value];
            reviewForm.value = { author_name: '', city: '', rating: 5, title: '', body: '' };
            notify(state.lang === 'ar' ? 'تم نشر تقييمك بنجاح!' : 'Review published — thank you!');
        } else {
            notify(data.message || 'Please check your review fields.', 'error');
        }
    } finally {
        submittingReview.value = false;
    }
};

const loadProduct = async (slug) => {
    loading.value = true;
    qty.value = 1;
    try {
        const res = await fetch(`/api/store/products/${slug}`);
        if (res.ok) {
            const data = await res.json();
            product.value = data.product;
            brandSlug.value = data.brand_slug || null;
            faqs.value = data.faqs || [];
            reviews.value = data.reviews || [];
            related.value = data.related || [];
            activeImg.value = data.product.display_gallery?.[0] || data.product.display_image || '';
            document.title = `${data.product.name} — ${Number(data.product.price).toLocaleString()} EGP | NUTRITION SHOP Egypt`;
        } else {
            product.value = null;
        }
    } finally {
        loading.value = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

const bundlePartner = computed(() => {
    if (!product.value || !state.products.length) return null;
    const isCreatine = product.value.category?.slug === 'creatine';
    return state.products.find(
        (p) => p.id !== product.value.id && p.category?.slug === (isCreatine ? 'whey-protein' : 'creatine')
    ) || state.products.find((p) => p.id !== product.value.id);
});

const addBundleBoth = () => {
    if (!product.value || !bundlePartner.value) return;
    addToCart(product.value, 1, false);
    addToCart(bundlePartner.value, 1, true);
};

watch(() => route.params.slug, (newSlug) => {
    if (newSlug) loadProduct(newSlug);
});

onMounted(() => loadProduct(route.params.slug));
</script>

<template>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Loading Skeleton -->
        <div v-if="loading" class="grid lg:grid-cols-12 gap-8 animate-pulse">
            <div class="lg:col-span-6 aspect-square rounded-3xl bg-slate-200" />
            <div class="lg:col-span-6 space-y-4">
                <div class="h-6 w-40 bg-slate-200 rounded-lg" />
                <div class="h-12 w-full bg-slate-200 rounded-xl" />
                <div class="h-10 w-48 bg-slate-200 rounded-xl" />
                <div class="h-32 w-full bg-slate-200 rounded-2xl" />
            </div>
        </div>

        <!-- Not Found -->
        <div v-else-if="!product" class="bg-white rounded-3xl border border-slate-200 p-16 text-center space-y-4">
            <h1 class="font-display font-extrabold text-4xl text-[#0D0F13]">{{ state.lang === 'ar' ? 'المنتج غير موجود' : 'Product Not Found' }}</h1>
            <p class="text-sm text-[#5C6370]">{{ state.lang === 'ar' ? 'ربما تم نقل هذا المكمل أو نفدت كميته حالياً.' : 'This supplement may have been moved or removed.' }}</p>
            <RouterLink
                to="/shop"
                class="inline-flex h-11 px-6 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm items-center"
            >
                {{ state.lang === 'ar' ? 'العودة للمتجر' : 'Back to Shop' }}
            </RouterLink>
        </div>

        <!-- Product Detail Content -->
        <template v-else>
            <!-- Breadcrumbs -->
            <nav class="flex items-center flex-wrap gap-2 text-xs font-semibold text-[#5C6370] mb-6">
                <RouterLink to="/" class="hover:text-[#FE831C]">{{ state.lang === 'ar' ? 'الرئيسية' : 'Home' }}</RouterLink>
                <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                <RouterLink to="/categories" class="hover:text-[#FE831C]">{{ state.lang === 'ar' ? 'التصنيفات' : 'Categories' }}</RouterLink>
                <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                <RouterLink
                    v-if="product.category"
                    :to="`/categories/${product.category.slug}`"
                    class="hover:text-[#FE831C]"
                >
                    {{ state.lang === 'ar' && product.category.name_ar ? product.category.name_ar : product.category.name }}
                </RouterLink>
                <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                <span dir="ltr" class="text-[#0D0F13] truncate max-w-xs">{{ product.name }}</span>
            </nav>

            <!-- Main 2-Column Showcase -->
            <div class="grid lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <!-- Left: Gallery -->
                <div class="lg:col-span-6 space-y-4 lg:sticky lg:top-28">
                    <div
                        class="relative aspect-square rounded-3xl border border-slate-200 flex items-center justify-center overflow-hidden shadow-xs"
                        :class="activeImg?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-white p-8 sm:p-12'"
                    >
                        <span
                            v-if="product.discount_percent > 0"
                            dir="ltr"
                            class="absolute top-5 start-5 z-10 px-3.5 py-1.5 rounded-xl bg-[#FE831C] text-[#0D0F13] text-xs font-extrabold tabular-nums"
                        >
                            -{{ product.discount_percent }}%
                        </span>
                        <img
                            :src="activeImg"
                            :alt="product.name"
                            class="w-full h-full transition-transform duration-300 hover:scale-104"
                            :class="activeImg?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                        />
                    </div>

                    <div
                        v-if="product.display_gallery?.length > 1"
                        class="grid grid-cols-4 sm:grid-cols-5 gap-3"
                    >
                        <button
                            v-for="(img, idx) in product.display_gallery"
                            :key="idx"
                            type="button"
                            @click="activeImg = img"
                            class="aspect-square rounded-2xl bg-white border-2 p-2 cursor-pointer transition-all"
                            :class="
                                activeImg === img
                                    ? 'border-[#FE831C] shadow-md'
                                    : 'border-slate-200 hover:border-slate-400'
                            "
                        >
                            <img :src="img" class="w-full h-full object-contain" />
                        </button>
                    </div>
                </div>

                <!-- Right: Buy Box & Specs -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-5">
                        <!-- Meta tags -->
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-lg bg-[#E1EBFF] text-[#1C61E7] text-xs font-extrabold uppercase">
                                {{ product.brand }}
                            </span>
                            <RouterLink
                                v-if="product.category"
                                :to="`/categories/${product.category.slug}`"
                                class="px-3 py-1 rounded-lg bg-[#F6F7F9] hover:bg-slate-200 text-slate-700 text-xs font-bold"
                            >
                                {{ state.lang === 'ar' && product.category.name_ar ? product.category.name_ar : product.category.name }}
                            </RouterLink>
                            <span class="flex items-center gap-1 text-xs font-bold text-amber-500 ms-auto tabular-nums">
                                <Star class="w-4 h-4 fill-current" />
                                <span>{{ product.rating }}</span>
                                <span class="text-[#5C6370] font-semibold">({{ product.reviews_count }} {{ state.lang === 'ar' ? 'تقييم' : 'reviews' }})</span>
                            </span>
                        </div>

                        <h1 dir="ltr" class="font-display font-extrabold text-2xl sm:text-4xl text-[#0D0F13] rtl:text-right leading-tight">
                            {{ product.name }}
                        </h1>

                        <!-- Pricing Block -->
                        <div class="p-4 rounded-2xl bg-[#F6F7F9] border border-slate-200/80 flex flex-wrap items-baseline justify-between gap-3">
                            <div class="flex items-baseline gap-3">
                                <span class="font-display font-extrabold text-4xl text-[#FE831C] tabular-nums">
                                    {{ formatPrice(effectiveUnitPrice) }}
                                </span>
                                <span
                                    v-if="product.sale_price"
                                    class="text-lg text-slate-400 line-through tabular-nums"
                                >
                                    {{ formatPrice(product.regular_price) }}
                                </span>
                            </div>
                            <span
                                v-if="product.savings_amount > 0"
                                class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-extrabold tabular-nums"
                            >
                                {{ t('save') }} {{ formatPrice(product.savings_amount) }}
                            </span>
                        </div>

                        <!-- Dynamic Product Attributes Selector -->
                        <div v-if="product.options?.length" class="p-4 rounded-2xl bg-[#F8F9FB] border border-slate-200/80">
                            <ProductOptionsSelector
                                :options="product.options"
                                @update:selected="selectedOptions = $event"
                                @update:price-delta="priceDelta = $event"
                            />
                        </div>

                        <!-- Key Specs Pills -->
                        <div class="grid grid-cols-3 gap-2.5 text-center">
                            <div class="p-3 rounded-xl bg-[#F6F7F9] border border-slate-100">
                                <div class="text-[11px] text-[#5C6370]">{{ state.lang === 'ar' ? 'الحصص' : 'Servings' }}</div>
                                <div dir="ltr" class="font-bold text-xs sm:text-sm text-[#0D0F13] mt-0.5">{{ product.servings || 'Standard' }}</div>
                            </div>
                            <div class="p-3 rounded-xl bg-[#F6F7F9] border border-slate-100">
                                <div class="text-[11px] text-[#5C6370]">{{ state.lang === 'ar' ? 'الحجم الصافي' : 'Net Size' }}</div>
                                <div dir="ltr" class="font-bold text-xs sm:text-sm text-[#0D0F13] mt-0.5">{{ product.weight || 'Sealed' }}</div>
                            </div>
                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-100">
                                <div class="text-[11px] text-emerald-700">{{ state.lang === 'ar' ? 'التوفر' : 'Availability' }}</div>
                                <div class="font-bold text-xs sm:text-sm text-emerald-800 mt-0.5 tabular-nums">
                                    {{ product.stock > 0 ? (state.lang === 'ar' ? `متوفر (${product.stock})` : `In Stock (${product.stock})`) : (state.lang === 'ar' ? 'نفذت الكمية' : 'Out of Stock') }}
                                </div>
                            </div>
                        </div>

                        <!-- Highlights -->
                        <ul v-if="(state.lang === 'ar' ? product.display_highlights_ar : product.highlights)?.length" class="space-y-2">
                            <li
                                v-for="(h, idx) in (state.lang === 'ar' ? product.display_highlights_ar : product.highlights)"
                                :key="idx"
                                class="flex items-center gap-2.5 text-sm font-semibold text-[#181A20]"
                            >
                                <CheckCircle2 class="w-4.5 h-4.5 text-[#FE831C] shrink-0" />
                                <span :dir="state.lang === 'ar' ? 'rtl' : 'ltr'">{{ h }}</span>
                            </li>
                        </ul>

                        <!-- Add to Cart Row -->
                        <div class="space-y-3 pt-4 border-t border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="flex items-center rounded-xl border border-slate-200 bg-[#F6F7F9] h-13">
                                    <button
                                        type="button"
                                        @click="qty = Math.max(1, qty - 1)"
                                        class="w-11 h-full flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                    >
                                        <Minus class="w-4 h-4" />
                                    </button>
                                    <span class="w-10 text-center font-extrabold text-base tabular-nums">{{ qty }}</span>
                                    <button
                                        type="button"
                                        @click="qty = Math.min(20, qty + 1)"
                                        class="w-11 h-full flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                    >
                                        <Plus class="w-4 h-4" />
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="addToCart(product, qty, true, selectedOptions)"
                                    class="flex-1 h-13 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm sm:text-base flex items-center justify-center gap-2 shadow-[0_10px_24px_rgba(254,131,28,0.35)] cursor-pointer transition-all active:scale-[0.98]"
                                >
                                    <ShoppingBag class="w-5 h-5" />
                                    <span>{{ t('addToCart') }} · {{ formatPrice(effectiveUnitPrice * qty) }}</span>
                                </button>
                            </div>

                            <!-- 1-Click Fast COD Buy Now -->
                            <button
                                type="button"
                                @click="handleBuyNow(product, qty, selectedOptions)"
                                class="w-full h-12 rounded-xl bg-[#0D0F13] hover:bg-[#1E232D] text-white font-extrabold text-sm flex items-center justify-center gap-2 shadow-md cursor-pointer transition-all active:scale-[0.99]"
                            >
                                <CheckCircle2 class="w-4.5 h-4.5 text-[#FE831C]" />
                                <span>{{ state.lang === 'ar' ? 'اطلب الآن بنقرة واحدة — الدفع عند الاستلام' : 'Buy Now in 1 Click — Cash on Delivery' }}</span>
                            </button>

                            <div class="grid grid-cols-12 gap-2.5">
                                <a
                                    :href="buildWhatsAppOrderUrl(`Hello Nutrition Shop! I want to order: ${product.name} × ${qty} (${product.price * qty} EGP)`)"
                                    target="_blank"
                                    rel="noopener"
                                    class="col-span-8 h-11 rounded-xl bg-[#25D366]/14 hover:bg-[#25D366]/22 text-[#128C7E] font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors"
                                >
                                    <MessageCircle class="w-4.5 h-4.5" />
                                    <span>{{ t('orderWhatsApp') }}</span>
                                </a>
                                <button
                                    type="button"
                                    @click="toggleWishlist(product.id)"
                                    class="col-span-2 h-11 rounded-xl border flex items-center justify-center cursor-pointer transition-colors"
                                    :class="state.wishlist.includes(product.id) ? 'bg-rose-50 border-rose-200 text-rose-500' : 'border-slate-200 text-slate-600 hover:border-rose-300'"
                                    title="Save to Wishlist"
                                >
                                    <Heart class="w-4.5 h-4.5" :class="{ 'fill-current': state.wishlist.includes(product.id) }" />
                                </button>
                                <button
                                    type="button"
                                    @click="toggleCompare(product.id)"
                                    class="col-span-2 h-11 rounded-xl border flex items-center justify-center cursor-pointer transition-colors"
                                    :class="state.compareIds.includes(product.id) ? 'bg-[#E1EBFF] border-[#1C61E7] text-[#1C61E7]' : 'border-slate-200 text-slate-600 hover:border-[#1C61E7]'"
                                    title="Compare"
                                >
                                    <ArrowLeftRight class="w-4.5 h-4.5" />
                                </button>
                            </div>
                        </div>

                        <!-- High-Conversion Authenticity & Inspection Trust Strip -->
                        <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/70 space-y-2 text-xs text-[#181A20]">
                            <div class="flex items-center gap-2 font-bold text-emerald-800">
                                <ShieldCheck class="w-4.5 h-4.5 text-emerald-600 shrink-0" />
                                <span>{{ state.lang === 'ar' ? 'افتح وافحص الختم والباتش كود عند الاستلام قبل الدفع' : 'Inspect Factory Seal & Batch Code on Delivery Before Paying' }}</span>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-2 text-[11px] font-semibold text-[#5C6370]">
                                <div class="flex items-center gap-1.5">
                                    <Truck class="w-3.5 h-3.5 text-[#FE831C] shrink-0" />
                                    <span>{{ state.lang === 'ar' ? 'نفس اليوم القاهرة والجيزة · 24–48 ساعة لكل مصر' : 'Same-Day Cairo & Giza · 24–48h All Egypt' }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <CheckCircle2 class="w-3.5 h-3.5 text-[#1C61E7] shrink-0" />
                                    <span>{{ state.lang === 'ar' ? 'استرجاع واستبدال مجاني خلال 14 يوماً' : 'Free 14-Day Return & Exchange Guarantee' }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Frequently Bought Together -->
                    <div
                        v-if="bundlePartner"
                        class="bg-[#0D0F13] text-white rounded-3xl p-6 border border-white/10 space-y-4"
                    >
                        <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-[#FE831C]">
                            <Sparkles class="w-4 h-4" />
                            <span>{{ state.lang === 'ar' ? 'يُشترى معاً غالباً (كورس متكامل)' : 'Frequently Stacked Together' }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <img :src="product.display_image" class="w-16 h-16 rounded-xl bg-white p-1.5 object-contain shrink-0" />
                            <span class="text-xl font-extrabold text-[#FE831C]">+</span>
                            <RouterLink :to="`/product/${bundlePartner.slug}`" class="shrink-0">
                                <img :src="bundlePartner.display_image" class="w-16 h-16 rounded-xl bg-white p-1.5 object-contain" />
                            </RouterLink>
                            <div class="min-w-0 flex-1 ms-2">
                                <div class="text-xs font-bold text-white line-clamp-2">{{ bundlePartner.name }}</div>
                                <div class="text-sm font-extrabold text-[#FE831C] mt-1 tabular-nums">
                                    {{ state.lang === 'ar' ? 'الإجمالي معاً:' : 'Combined:' }} {{ formatPrice(product.price + bundlePartner.price) }}
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="addBundleBoth"
                            class="w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center justify-center gap-2 cursor-pointer transition-colors"
                        >
                            <Package class="w-4 h-4" />
                            <span>{{ state.lang === 'ar' ? 'أضف المنتجين معاً للسلة' : 'Add Both to Cart' }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Detailed Information Tabs -->
            <div class="mt-12 bg-white rounded-3xl border border-slate-200 overflow-hidden">
                <div class="flex border-b border-slate-200 overflow-x-auto">
                    <button
                        v-for="tabItem in [
                            { id: 'overview', label: state.lang === 'ar' ? 'الوصف والتركيبة' : 'Description & Formula' },
                            { id: 'usage', label: state.lang === 'ar' ? 'طريقة الاستخدام' : 'Suggested Usage' },
                            { id: 'shipping', label: state.lang === 'ar' ? 'الشحن والضمان في مصر' : 'Egypt Shipping & Authenticity' },
                        ]"
                        :key="tabItem.id"
                        type="button"
                        @click="activeTab = tabItem.id"
                        class="px-6 py-4 text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer border-b-2 transition-colors"
                        :class="
                            activeTab === tabItem.id
                                ? 'border-[#FE831C] text-[#0D0F13] bg-[#F6F7F9]/50'
                                : 'border-transparent text-[#5C6370] hover:text-[#0D0F13]'
                        "
                    >
                        {{ tabItem.label }}
                    </button>
                </div>

                <div class="p-6 sm:p-8 text-sm text-[#5C6370] leading-relaxed">
                    <div v-if="activeTab === 'overview'" class="space-y-3 max-w-3xl">
                        <template v-if="state.lang === 'ar'">
                            <p class="text-[#181A20] font-semibold leading-relaxed">
                                {{ product.display_short_description_ar }}
                            </p>
                            <p class="leading-relaxed">
                                {{ product.display_description_ar }}
                            </p>
                        </template>
                        <template v-else>
                            <p class="text-[#181A20] font-medium">
                                {{ product.short_description || `${product.name} by ${product.brand} — authentic sealed formula stocked fresh by Nutrition Shop Egypt.` }}
                            </p>
                            <p>
                                Sourced through authorized distributors and stored in climate-controlled facilities in Cairo to preserve full potency, mixability, and freshness from the first scoop to the last.
                            </p>
                        </template>
                    </div>
                    <div v-else-if="activeTab === 'usage'" class="space-y-2 max-w-3xl">
                        <template v-if="state.lang === 'ar'">
                            <p class="font-bold text-[#0D0F13]">طريقة الاستخدام الموصى بها:</p>
                            <p>
                                التزم بالجرعة اليومية المدونة على جدول القيم الغذائية بالعبوة، مع شرب 3–4 لتر ماء يومياً والالتزام بنظام غذائي متوازن غني بالبروتين. للحصول على خطة جرعات وكورس مخصص لوزنك وهدفك مجاناً، تواصل مع خبير المكملات لدينا على واتساب على الرقم <strong dir="ltr">+20 122 828 8658</strong>.
                            </p>
                        </template>
                        <template v-else>
                            <p class="font-bold text-[#0D0F13]">Recommended Protocol:</p>
                            <p>
                                Follow the exact serving size printed on the manufacturer's Supplement Facts label. Stay well-hydrated (3–4L water daily) and pair with a balanced high-protein diet. For personalized stacking advice, message our 24/7 coach on WhatsApp at <strong>+20 122 828 8658</strong>.
                            </p>
                        </template>
                    </div>
                    <div v-else class="grid sm:grid-cols-3 gap-4">
                        <div class="p-4 rounded-2xl bg-[#F6F7F9]">
                            <div class="font-bold text-[#0D0F13] mb-1">{{ state.lang === 'ar' ? 'القاهرة والجيزة' : 'Cairo & Giza' }}</div>
                            <p class="text-xs">{{ state.lang === 'ar' ? 'توصيل سريع في نفس اليوم أو خلال 24 ساعة. شحن مجاني فوق 2,500 جنيه (75 جنيه فقط للطلبات الأقل).' : 'Same-day or next-day express courier. Free over 2,500 EGP (75 EGP flat otherwise).' }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#F6F7F9]">
                            <div class="font-bold text-[#0D0F13] mb-1">{{ state.lang === 'ar' ? 'الإسكندرية والدلتا والصعيد' : 'Delta, Alex & Upper Egypt' }}</div>
                            <p class="text-xs">{{ state.lang === 'ar' ? 'توصيل سريع لباب البيت خلال 24–48 ساعة مع الدفع عند الاستلام وإمكانية المعاينة قبل الدفع.' : 'Fast 24–48 hour door-to-door delivery with Cash on Delivery inspection before paying.' }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#F6F7F9]">
                            <div class="font-bold text-[#0D0F13] mb-1">{{ state.lang === 'ar' ? 'ضمان الأصالة 100%' : 'Authenticity Guarantee' }}</div>
                            <p class="text-xs">{{ state.lang === 'ar' ? 'كل عبوة تصلك مختومة بختم المصنع وباتش كود قابل للتحقق، مع ضمان استرجاع واستبدال مجاني خلال 14 يوماً.' : 'Every bottle ships factory-sealed. Full refund guarantee if any seal is compromised.' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Key Facts Summary Box (GEO Citation Magnet + Clear Buyer Specs) -->
            <section class="mt-8 bg-white rounded-3xl border border-slate-200 p-6 sm:p-8">
                <h2 class="font-display font-extrabold text-xl sm:text-2xl text-[#0D0F13] uppercase mb-4">
                    {{ state.lang === 'ar' ? 'المواصفات السريعة وضمان مصر' : 'Quick Specifications & Egypt Facts' }}
                </h2>
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs sm:text-sm">
                    <div class="p-3.5 rounded-2xl bg-[#F6F7F9]">
                        <dt class="text-[#5C6370] font-semibold">{{ state.lang === 'ar' ? 'البراند' : 'Brand' }}</dt>
                        <dd class="font-extrabold text-[#0D0F13] mt-1">
                            <RouterLink v-if="brandSlug" :to="`/brands/${brandSlug}`" class="text-[#1C61E7] hover:text-[#FE831C]">
                                {{ product.brand }}
                            </RouterLink>
                            <span v-else>{{ product.brand || 'NUTRITION SHOP' }}</span>
                        </dd>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F6F7F9]">
                        <dt class="text-[#5C6370] font-semibold">{{ state.lang === 'ar' ? 'السعر في مصر' : 'Egypt Price' }}</dt>
                        <dd class="font-extrabold text-[#0D0F13] mt-1 tabular-nums">{{ formatPrice(product.price) }}</dd>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F6F7F9]">
                        <dt class="text-[#5C6370] font-semibold">{{ state.lang === 'ar' ? 'عدد الحصص / الوزن' : 'Servings / Weight' }}</dt>
                        <dd class="font-extrabold text-[#0D0F13] mt-1">{{ [product.servings, product.weight].filter(Boolean).join(' · ') || 'Factory Sealed' }}</dd>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-[#F6F7F9]">
                        <dt class="text-[#5C6370] font-semibold">{{ state.lang === 'ar' ? 'الاسترجاع والشحن' : 'Shipping & Returns' }}</dt>
                        <dd class="font-extrabold text-emerald-700 mt-1">{{ state.lang === 'ar' ? '24–48 ساعة · ضمان 14 يوم' : '24–48h EG · 14-Day Return' }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Verified Egypt Customer Reviews + Submission Form -->
            <section class="mt-8 bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] uppercase">
                            {{ state.lang === 'ar' ? 'تقييمات العملاء في مصر' : 'Verified Egypt Reviews' }}
                        </h2>
                        <p class="text-xs text-[#5C6370] mt-0.5">
                            {{ product.rating || '4.8' }} / 5 · {{ product.reviews_count || reviews.length }} {{ state.lang === 'ar' ? 'تقييم موثّق' : 'verified ratings' }}
                        </p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <article
                        v-for="(rev, rIdx) in reviews"
                        :key="rev.id || rIdx"
                        class="p-5 rounded-2xl bg-[#F6F7F9] border border-slate-200/70 space-y-2"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="font-extrabold text-sm text-[#0D0F13]">{{ rev.author_name }}</div>
                                <div class="text-[11px] text-[#5C6370]">{{ rev.city }} · {{ rev.date }}</div>
                            </div>
                            <div class="flex items-center gap-0.5 text-[#FE831C]">
                                <Star v-for="s in (rev.rating || 5)" :key="s" class="w-3.5 h-3.5 fill-current" />
                            </div>
                        </div>
                        <div v-if="rev.title" class="text-xs font-bold text-[#0D0F13]">{{ rev.title }}</div>
                        <p class="text-xs sm:text-sm text-[#5C6370] leading-relaxed">{{ rev.body }}</p>
                    </article>
                </div>

                <!-- Add Verified Review Form -->
                <form @submit.prevent="submitReview" class="pt-5 border-t border-slate-100 grid sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-12 text-xs font-extrabold text-[#0D0F13] uppercase">
                        {{ state.lang === 'ar' ? 'شارك تجربتك مع المنتج' : 'Write a Customer Review' }}
                    </div>
                    <input
                        v-model="reviewForm.author_name"
                        type="text"
                        required
                        :placeholder="state.lang === 'ar' ? 'اسمك' : 'Your Name'"
                        class="sm:col-span-4 h-10 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 text-xs"
                    />
                    <input
                        v-model="reviewForm.city"
                        type="text"
                        :placeholder="state.lang === 'ar' ? 'المدينة (مثلاً: القاهرة)' : 'City (e.g. Cairo, Alex)'"
                        class="sm:col-span-4 h-10 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 text-xs"
                    />
                    <select
                        v-model.number="reviewForm.rating"
                        class="sm:col-span-4 h-10 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 text-xs font-bold"
                    >
                        <option :value="5">★★★★★ (5 / 5)</option>
                        <option :value="4">★★★★☆ (4 / 5)</option>
                        <option :value="3">★★★☆☆ (3 / 5)</option>
                        <option :value="2">★★☆☆☆ (2 / 5)</option>
                        <option :value="1">★☆☆☆☆ (1 / 5)</option>
                    </select>
                    <textarea
                        v-model="reviewForm.body"
                        rows="2"
                        required
                        :placeholder="state.lang === 'ar' ? 'اكتب رأيك في الأصالة والطعم والنتائج...' : 'Share your experience with authenticity, taste, and results...'"
                        class="sm:col-span-9 p-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 text-xs"
                    />
                    <button
                        type="submit"
                        :disabled="submittingReview"
                        class="sm:col-span-3 h-10 self-end rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-extrabold text-xs cursor-pointer transition-colors disabled:opacity-50"
                    >
                        {{ submittingReview ? '...' : (state.lang === 'ar' ? 'نشر التقييم' : 'Submit Review') }}
                    </button>
                </form>
            </section>

            <!-- Product AEO/GEO FAQ Accordion -->
            <div class="mt-8">
                <FaqAccordion
                    :faqs="faqs"
                    :title-en="`${product.name} — Frequently Asked Questions`"
                    :title-ar="`الأسئلة الشائعة عن ${product.name}`"
                />
            </div>

            <!-- Related Products -->
            <section v-if="related.length" class="mt-12 sm:mt-14">
                <div class="flex items-end justify-between mb-5 sm:mb-6">
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] uppercase">
                        {{ state.lang === 'ar' ? `منتجات مشابهة في ${product.category?.name_ar || product.category?.name}` : `Related in ${product.category?.name}` }}
                    </h2>
                    <RouterLink
                        v-if="product.category"
                        :to="`/categories/${product.category.slug}`"
                        class="text-xs font-bold text-[#1C61E7] hover:text-[#FE831C]"
                    >
                        {{ state.lang === 'ar' ? 'عرض الكل ←' : 'View All →' }}
                    </RouterLink>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                    <ProductCard v-for="rel in related" :key="rel.id" :product="rel" />
                </div>
            </section>

            <!-- Native Mobile Sticky Purchase Bar (above Bottom Nav) -->
            <div class="md:hidden fixed bottom-16 inset-x-0 z-30 bg-white/95 backdrop-blur-lg border-t border-slate-200 px-3.5 py-2.5 flex items-center gap-2.5 shadow-[0_-6px_20px_rgba(13,15,19,0.08)]">
                <div class="shrink-0 leading-tight">
                    <div class="text-[10px] font-bold text-[#5C6370]">{{ state.lang === 'ar' ? 'السعر' : 'Price' }}</div>
                    <div class="font-display font-extrabold text-xl text-[#0D0F13] tabular-nums">
                        {{ formatPrice(product.price * qty) }}
                    </div>
                </div>
                <a
                    :href="buildWhatsAppOrderUrl(`Hello Nutrition Shop! I want to order: ${product.name} × ${qty} (${product.price * qty} EGP)`)"
                    target="_blank"
                    rel="noopener"
                    class="w-11 h-11 rounded-xl bg-[#25D366]/15 text-[#128C7E] flex items-center justify-center shrink-0"
                    aria-label="Order via WhatsApp"
                >
                    <MessageCircle class="w-5 h-5" />
                </a>
                <button
                    type="button"
                    @click="addToCart(product, qty, true)"
                    class="flex-1 h-11 rounded-xl bg-[#FE831C] active:scale-[0.98] text-[#0D0F13] font-extrabold text-xs flex items-center justify-center gap-2 shadow-[0_6px_16px_rgba(254,131,28,0.35)]"
                >
                    <ShoppingBag class="w-4 h-4" />
                    <span>{{ t('addToCart') }}</span>
                </button>
            </div>
        </template>
    </div>
</template>
