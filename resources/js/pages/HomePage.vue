<script setup>
import { ref, computed } from 'vue';
import { RouterLink } from 'vue-router';
import {
    Flame,
    ShoppingBag,
    ArrowUpRight,
    CheckCircle2,
    Send,
    ShieldCheck,
    Truck,
    Award,
    Headphones,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import HeroStage from '../components/HeroStage.vue';
import StackBuilder from '../components/StackBuilder.vue';
import ProductCard from '../components/ProductCard.vue';

const { state, t, formatPrice, addToCart, notify } = useStore();

const vipContact = ref('');
const vipDone = ref(false);

const activeCategories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);

const bestsellers = computed(() => {
    const best = state.products.filter((p) => p.is_bestseller || p.is_featured);
    return (best.length ? best : state.products).slice(0, 8);
});

const submitVip = async () => {
    if (!vipContact.value.trim()) return;
    try {
        const res = await fetch('/api/store/subscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ contact: vipContact.value.trim() }),
        });
        const data = await res.json();
        if (res.ok) {
            vipDone.value = true;
            vipContact.value = '';
            notify(data.message);
        }
    } catch {
        notify('Subscription failed, try again.', 'error');
    }
};
</script>

<template>
    <div>
        <HeroStage />

        <!-- Flash Deals Ticker Strip -->
        <section v-if="state.flashDeals.length" class="bg-white border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                <div class="flex items-center justify-between gap-4 mb-5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center">
                            <Flame class="w-5 h-5" />
                        </span>
                        <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] uppercase">
                            {{ t('flashDeals') }}
                        </h2>
                    </div>
                    <RouterLink
                        to="/shop?sale=1"
                        class="text-xs sm:text-sm font-bold text-[#1C61E7] hover:text-[#FE831C] flex items-center gap-1 transition-colors"
                    >
                        <span>{{ state.lang === 'ar' ? 'كل العروض' : 'View All Deals' }}</span>
                        <ArrowUpRight class="w-4 h-4 rtl:-scale-x-100" />
                    </RouterLink>
                </div>

                <div class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-3 pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-2 lg:grid-cols-4 sm:gap-4">
                    <div
                        v-for="deal in state.flashDeals.slice(0, 4)"
                        :key="deal.id"
                        class="min-w-[270px] sm:min-w-0 snap-start flex items-center gap-3.5 p-3.5 rounded-2xl bg-[#F6F7F9] border border-slate-200/80 hover:border-[#FE831C] transition-all group"
                    >
                        <RouterLink
                            :to="`/product/${deal.slug}`"
                            class="w-18 h-18 rounded-xl bg-white p-2 shrink-0 flex items-center justify-center"
                        >
                            <img
                                :src="deal.display_image"
                                :alt="deal.name"
                                class="w-full h-full object-contain group-hover:scale-108 transition-transform"
                            />
                        </RouterLink>
                        <div class="min-w-0 flex-1">
                            <span dir="ltr" class="inline-block px-2 py-0.5 rounded-md bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold tabular-nums mb-1">
                                -{{ deal.discount_percent }}% · {{ t('save') }} {{ formatPrice(deal.savings_amount) }}
                            </span>
                            <RouterLink
                                :to="`/product/${deal.slug}`"
                                class="block text-start text-xs font-bold text-[#181A20] truncate w-full hover:text-[#FE831C]"
                            >
                                {{ deal.name }}
                            </RouterLink>
                            <div class="flex items-center justify-between mt-1.5">
                                <span class="font-extrabold text-sm text-[#0D0F13] tabular-nums">
                                    {{ formatPrice(deal.price) }}
                                </span>
                                <button
                                    type="button"
                                    @click="addToCart(deal, 1, true)"
                                    :aria-label="state.lang === 'ar' ? `إضافة ${deal.name} للسلة` : `Add ${deal.name} to cart`"
                                    class="w-7 h-7 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white flex items-center justify-center cursor-pointer transition-colors"
                                >
                                    <ShoppingBag class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Studio Campaign Lookbook Showcase -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-4 space-y-6">
            <!-- Full-Width Flagship Stack Campaign Banner -->
            <div class="relative rounded-3xl overflow-hidden bg-[#0D0F13] border border-white/10 shadow-[0_24px_60px_rgba(13,15,19,0.22)]">
                <img
                    src="/images/studio/banner-flagship-stack.jpg"
                    alt="Nutrition Shop Flagship Stack Campaign"
                    class="w-full h-[320px] sm:h-[420px] object-cover object-center"
                />
                <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-[#0D0F13]/95 via-[#0D0F13]/72 to-[#0D0F13]/25 flex items-center">
                    <div class="p-6 sm:p-12 max-w-xl space-y-3.5 sm:space-y-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#FE831C] text-[#0D0F13] text-[11px] font-extrabold uppercase tracking-wider">
                            {{ state.lang === 'ar' ? 'إصدار المحترفين 2026' : '2026 Pro Athlete Edition' }}
                        </span>
                        <h2 class="font-display font-extrabold text-2xl sm:text-5xl text-white uppercase leading-[1.05]">
                            {{ state.lang === 'ar' ? 'أقوى 3 مكملات في باكدج واحد' : 'THE ELITE PERFORMANCE TRIO' }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            {{ state.lang === 'ar'
                                ? 'Kevin Levrone Gold Iso + Nutrex Creatine + Redcon1 Total War — صمّم كورسك واحصل على خصم 10% فوري وشحن مجاني.'
                                : 'Kevin Levrone Gold Iso + Nutrex Creatine + Redcon1 Total War. Stack them together for an automatic 10% OFF + FREE Express Shipping & Pro Shaker.' }}
                        </p>
                        <RouterLink
                            to="/stack-builder"
                            class="inline-flex h-11 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs sm:text-sm items-center gap-2 transition-colors"
                        >
                            <span>{{ state.lang === 'ar' ? 'اطلب الباكدج بخصم 10%' : 'Build This Stack (-10%)' }}</span>
                            <ArrowUpRight class="w-4 h-4 rtl:-scale-x-100" />
                        </RouterLink>
                    </div>
                </div>
            </div>

            <!-- 3-Column Dark Studio Editorial Lookbook (Swipeable Carousel on Mobile) -->
            <div class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-3.5 pb-1 -mx-4 px-4 md:mx-0 md:px-0 md:grid md:grid-cols-3 md:gap-5">
                <RouterLink
                    v-for="card in [
                        {
                            slug: 'kevin-levrone-gold-iso-2-kg-66-servings',
                            img: '/images/studio/studio-levrone-iso.jpg',
                            tagEn: 'PURE WPI ISOLATE',
                            tagAr: 'واي بروتين أيزوليت نقي',
                            title: 'Kevin Levrone Gold Iso',
                            price: 4300,
                        },
                        {
                            slug: 'universal-animal-cuts-42-packs',
                            img: '/images/studio/studio-animal-cuts.jpg',
                            tagEn: 'COMPETITION SHRED',
                            tagAr: 'تنشيف وحرق دهون احترافي',
                            title: 'Universal Animal Cuts',
                            price: 3500,
                        },
                        {
                            slug: 'muscletech-mass-tech-extreme-2000-544-kg',
                            img: '/images/studio/studio-masstech.jpg',
                            tagEn: 'EXTREME MASS GAIN',
                            tagAr: 'ضخامة وزيادة وزن قوية',
                            title: 'Mass-Tech Extreme 2000',
                            price: 4450,
                        },
                    ]"
                    :key="card.slug"
                    :to="`/product/${card.slug}`"
                    class="min-w-[76vw] sm:min-w-[280px] md:min-w-0 snap-center group relative aspect-[4/4.3] rounded-3xl overflow-hidden bg-[#0D0F13] border border-white/10 shadow-lg"
                >
                    <img
                        :src="card.img"
                        :alt="card.title"
                        loading="lazy"
                        class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-106"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-[#0D0F13] via-[#0D0F13]/25 to-transparent flex flex-col justify-end p-5">
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#FE831C]">
                            {{ state.lang === 'ar' ? card.tagAr : card.tagEn }}
                        </span>
                        <div class="flex items-end justify-between gap-2 mt-1">
                            <h3 dir="ltr" class="font-display font-extrabold text-xl sm:text-2xl text-white group-hover:text-[#FE831C] transition-colors">
                                {{ card.title }}
                            </h3>
                            <span class="text-sm font-extrabold text-white tabular-nums shrink-0">
                                {{ formatPrice(card.price) }}
                            </span>
                        </div>
                    </div>
                </RouterLink>
            </div>
        </section>

        <!-- Categories Showcase linking to Dedicated Category Pages -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
                <div>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0D0F13] uppercase tracking-tight">
                        {{ t('categoriesTitle') }}
                    </h2>
                    <p class="text-sm text-[#5C6370] mt-1">{{ t('categoriesSub') }}</p>
                </div>
                <RouterLink
                    to="/categories"
                    class="text-sm font-bold text-[#1C61E7] hover:text-[#FE831C] flex items-center gap-1 transition-colors self-start sm:self-auto"
                >
                    <span>{{ state.lang === 'ar' ? 'عرض كل التصنيفات' : 'Explore All Categories' }}</span>
                    <ArrowUpRight class="w-4 h-4 rtl:-scale-x-100" />
                </RouterLink>
            </div>

            <div class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-3 pb-1 -mx-4 px-4 sm:mx-0 sm:px-0 sm:grid sm:grid-cols-3 md:grid-cols-5 sm:gap-3.5">
                <RouterLink
                    v-for="cat in activeCategories"
                    :key="cat.id"
                    :to="`/categories/${cat.slug}`"
                    class="min-w-[148px] sm:min-w-0 snap-start group relative bg-white rounded-2xl border border-slate-200/90 hover:border-[#FE831C] p-3 sm:p-4 text-start transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(13,15,19,0.08)] flex flex-col justify-between"
                >
                    <div
                        class="aspect-[4/3] w-full rounded-xl mb-3.5 flex items-center justify-center overflow-hidden"
                        :class="cat.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-[#F6F7F9] p-3'"
                    >
                        <img
                            v-if="cat.display_image"
                            :src="cat.display_image"
                            :alt="cat.name"
                            loading="lazy"
                            class="w-full h-full transition-transform duration-300 group-hover:scale-108"
                            :class="cat.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                        />
                    </div>
                    <div class="flex items-end justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-[#181A20] group-hover:text-[#FE831C] transition-colors truncate">
                                {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
                            </div>
                            <div class="text-xs text-[#5C6370] mt-0.5 tabular-nums">
                                {{ cat.products_count }}
                                {{ state.lang === 'ar' ? (cat.products_count >= 3 && cat.products_count <= 10 ? 'منتجات' : 'منتج') : 'formulas' }}
                            </div>
                        </div>
                        <span class="w-7 h-7 rounded-lg bg-[#F6F7F9] group-hover:bg-[#FE831C] group-hover:text-white text-slate-500 flex items-center justify-center shrink-0 transition-colors">
                            <ArrowUpRight class="w-3.5 h-3.5 rtl:-scale-x-100" />
                        </span>
                    </div>
                </RouterLink>
            </div>
        </section>

        <!-- Interactive Stack Builder -->
        <StackBuilder />

        <!-- Bestsellers Preview linking to Full Shop -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
                <div>
                    <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0D0F13] uppercase tracking-tight">
                        {{ state.lang === 'ar' ? 'الأكثر مبيعاً في مصر' : 'Top Athlete Bestsellers' }}
                    </h2>
                    <p class="text-sm text-[#5C6370] mt-1">
                        {{ state.lang === 'ar' ? 'اضغط على أي منتج لعرض صفحته الكاملة وجدول القيم الغذائية.' : 'Click any formula to inspect full specs, nutrition facts, and pairing bundles.' }}
                    </p>
                </div>
                <RouterLink
                    to="/shop"
                    class="h-11 px-5 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] text-white hover:text-[#0D0F13] font-bold text-xs sm:text-sm flex items-center gap-2 transition-colors self-start sm:self-auto"
                >
                    <span>{{ state.lang === 'ar' ? `تصفح كل المنتجات (${state.stats.total_products})` : `Browse Full Catalog (${state.stats.total_products})` }}</span>
                    <ArrowUpRight class="w-4 h-4 rtl:-scale-x-100" />
                </RouterLink>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                <ProductCard v-for="p in bestsellers" :key="p.id" :product="p" />
            </div>
        </section>

        <!-- Why Nutrition Shop Proof Strip -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200 p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center shrink-0">
                        <ShieldCheck class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-[#0D0F13]">
                            {{ state.lang === 'ar' ? 'أصلي ومختوم 100%' : '100% Sealed & Authentic' }}
                        </h3>
                        <p class="text-xs text-[#5C6370] mt-1">
                            {{ state.lang === 'ar' ? 'كل عبوة بتوصل مختومة من المصنع بضمان الأصالة والفحص قبل الدفع.' : 'Every tub ships factory-sealed with batch & scratch-code verification.' }}
                        </p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#1C61E7]/12 text-[#1C61E7] flex items-center justify-center shrink-0">
                        <Truck class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-[#0D0F13]">
                            {{ state.lang === 'ar' ? 'شحن خلال 24–48 ساعة لكل مصر' : '24–48h All Egypt' }}
                        </h3>
                        <p class="text-xs text-[#5C6370] mt-1">
                            {{ state.lang === 'ar' ? 'شحن سريع نفس اليوم للقاهرة والجيزة وتوصيل لكل الـ 27 محافظة.' : 'Same-day dispatch in Cairo & Giza, fast express across all 27 governorates.' }}
                        </p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/12 text-emerald-600 flex items-center justify-center shrink-0">
                        <Award class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-[#0D0F13]">
                            {{ state.lang === 'ar' ? 'شيكر احترافي هدية مجاناً' : 'Free Pro Shaker Gift' }}
                        </h3>
                        <p class="text-xs text-[#5C6370] mt-1">
                            {{ state.lang === 'ar' ? 'شحن مجاني فوق 2,500 ج.م وشيكر برو مجاني فوق 3,500 ج.م.' : 'Free shipping over 2,500 EGP and a complimentary Pro Shaker over 3,500 EGP.' }}
                        </p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-[#0D0F13]/8 text-[#0D0F13] flex items-center justify-center shrink-0">
                        <Headphones class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="font-bold text-sm text-[#0D0F13]">
                            {{ state.lang === 'ar' ? 'دعم واستشارات 24 ساعة' : '24/7 Supplement Coach' }}
                        </h3>
                        <p class="text-xs text-[#5C6370] mt-1">
                            <template v-if="state.lang === 'ar'">
                                تواصل مباشر على واتساب وهاتف <span dir="ltr" class="inline-block font-semibold tabular-nums">+20 122 828 8658</span> في أي وقت.
                            </template>
                            <template v-else>
                                Direct WhatsApp & phone guidance at +20 122 828 8658 anytime.
                            </template>
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- VIP Club Conversion Banner -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="rounded-3xl bg-[#1C61E7] text-white p-8 sm:p-12 flex flex-col lg:flex-row items-center justify-between gap-8 relative overflow-hidden">
                <div class="absolute -end-16 -bottom-16 w-64 h-64 rounded-full bg-[#FE831C]/30 blur-3xl pointer-events-none" />
                <div class="relative max-w-xl space-y-2 text-center lg:text-start">
                    <h2 class="font-display font-extrabold text-3xl sm:text-5xl uppercase tracking-tight">
                        {{ t('vipTitle') }}
                    </h2>
                    <p class="text-sm sm:text-base text-blue-100">{{ t('vipSub') }}</p>
                </div>

                <div class="relative w-full max-w-md">
                    <div
                        v-if="vipDone"
                        class="p-4 rounded-2xl bg-white text-[#0D0F13] font-bold text-sm flex items-center gap-3 shadow-xl"
                    >
                        <CheckCircle2 class="w-6 h-6 text-emerald-600 shrink-0" />
                        <span>Unlocked! Use code <strong class="text-[#FE831C]">NS10</strong> at cart for 10% OFF.</span>
                    </div>
                    <form v-else @submit.prevent="submitVip" class="flex flex-col sm:flex-row gap-2.5">
                        <input
                            v-model="vipContact"
                            required
                            type="text"
                            :placeholder="state.lang === 'ar' ? 'رقم الواتساب أو البريد الإلكتروني...' : 'WhatsApp number or email...'"
                            class="flex-1 h-12 px-4 rounded-xl bg-white text-[#181A20] placeholder:text-slate-400 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-[#FE831C]"
                        />
                        <button
                            type="submit"
                            class="h-12 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 shrink-0 cursor-pointer transition-colors"
                        >
                            <Send class="w-4 h-4" />
                            <span>{{ t('vipCta') }}</span>
                        </button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</template>
