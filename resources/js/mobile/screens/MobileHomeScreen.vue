<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import {
    Search,
    Flame,
    Layers,
    ChevronRight,
    Plus,
    ShieldCheck,
    MessageCircle,
    Phone,
    Truck,
} from 'lucide-vue-next';
import { useStore } from '../../store/useStore';
import MobileProductTile from '../components/MobileProductTile.vue';

const emit = defineEmits(['open-search']);
const { state, formatPrice, addToCart, buildWhatsAppOrderUrl } = useStore();

const activeCategories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);

const bestsellers = computed(() => {
    const list = state.products.filter((p) => p.is_bestseller || p.is_featured);
    return (list.length ? list : state.products).slice(0, 8);
});

const heroDrops = computed(() => [
    {
        img: '/images/studio/banner-flagship-stack.jpg',
        badge: state.lang === 'ar' ? 'باكدج الأبطال · خصم 10%' : 'PRO STACK · SAVE 10%',
        title: state.lang === 'ar' ? 'أقوى 3 مكملات في كورس واحد' : 'THE ELITE PERFORMANCE TRIO',
        sub: state.lang === 'ar' ? 'شحن مجاني + شيكر برو هدية' : 'Free Express Shipping + Free Pro Shaker',
        to: '/stack-builder',
        cta: state.lang === 'ar' ? 'صمّم كورسك' : 'Build Stack',
    },
    {
        img: '/images/studio/studio-levrone-iso.jpg',
        badge: state.lang === 'ar' ? 'واي أيزوليت نقي' : 'PURE WPI ISOLATE',
        title: 'Kevin Levrone Gold Iso',
        sub: state.lang === 'ar' ? '2 كجم · 66 حصة · صفر سكر' : '2 kg · 66 Servings · 0g Sugar',
        to: '/product/kevin-levrone-gold-iso-2-kg-66-servings',
        cta: formatPrice(4300),
    },
    {
        img: '/images/studio/studio-nutrex-creatine.jpg',
        badge: state.lang === 'ar' ? 'خصم 15%' : '-15% FLASH DROP',
        title: 'Nutrex Creatine 300g',
        sub: state.lang === 'ar' ? '60 حصة كرياتين مونوهيدرات نقي' : '60 Servings Ultra-Pure Monohydrate',
        to: '/product/nutrex-research-creatine-monohydrate-ultra-pure-300g',
        cta: formatPrice(1100),
    },
]);
</script>

<template>
    <div class="space-y-6 pt-3 pb-4">
        <!-- 1. Native Tap-to-Search Pill -->
        <div class="px-4">
            <button
                type="button"
                @click="emit('open-search')"
                class="w-full h-12 px-4 rounded-2xl bg-white border border-slate-200/80 shadow-[0_2px_10px_rgba(13,15,19,0.04)] flex items-center gap-3 text-start active:scale-[0.99] transition-transform"
            >
                <Search class="w-4.5 h-4.5 text-[#B84E00] shrink-0" />
                <span class="text-xs font-semibold text-slate-600 truncate">
                    {{ state.lang === 'ar' ? 'ابحث عن واي بروتين، كرياتين، براندات...' : 'Search Whey, Creatine, Pre-Workout...' }}
                </span>
            </button>
        </div>

        <!-- 2. Full-Bleed Swipeable App Story / Hero Drop Carousel -->
        <section>
            <div class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-3 px-4">
                <RouterLink
                    v-for="(drop, idx) in heroDrops"
                    :key="idx"
                    :to="drop.to"
                    class="relative min-w-[88vw] h-[230px] rounded-[26px] overflow-hidden bg-[#0D0F13] snap-center shrink-0 shadow-[0_14px_30px_rgba(13,15,19,0.22)] active:scale-[0.99] transition-transform"
                >
                    <img
                        :src="drop.img"
                        :alt="drop.title"
                        width="360"
                        height="230"
                        :fetchpriority="idx === 0 ? 'high' : 'auto'"
                        :loading="idx === 0 ? 'eager' : 'lazy'"
                        class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-[#0D0F13] via-[#0D0F13]/45 to-transparent flex flex-col justify-end p-5">
                        <span class="inline-flex self-start px-2.5 py-0.5 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold uppercase tracking-wider mb-2">
                            {{ drop.badge }}
                        </span>
                        <h2 class="font-display font-extrabold text-2xl text-white leading-tight">
                            {{ drop.title }}
                        </h2>
                        <div class="flex items-center justify-between gap-2 mt-1.5">
                            <span class="text-[11px] font-medium text-slate-300 truncate">{{ drop.sub }}</span>
                            <span class="px-3 py-1 rounded-full bg-white text-[#0D0F13] text-[11px] font-extrabold shrink-0 tabular-nums">
                                {{ drop.cta }}
                            </span>
                        </div>
                    </div>
                </RouterLink>
            </div>
        </section>

        <!-- 3. Circular App Story Bubbles for Categories -->
        <section class="space-y-3">
            <div class="px-4 flex items-center justify-between">
                <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                    {{ state.lang === 'ar' ? 'الأقسام' : 'Categories' }}
                </h2>
                <RouterLink to="/categories" class="text-xs font-bold text-[#1C61E7] flex items-center gap-0.5">
                    <span>{{ state.lang === 'ar' ? 'الكل' : 'See all' }}</span>
                    <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                </RouterLink>
            </div>

            <div class="flex overflow-x-auto no-scrollbar gap-3.5 px-4 pb-1">
                <RouterLink
                    v-for="cat in activeCategories"
                    :key="cat.id"
                    :to="`/categories/${cat.slug}`"
                    class="flex flex-col items-center gap-1.5 w-[72px] shrink-0 active:scale-95 transition-transform"
                >
                    <div
                        class="w-[68px] h-[68px] rounded-full p-0.5 border-2 border-[#FE831C]/80 overflow-hidden shadow-sm"
                    >
                        <div
                            class="w-full h-full rounded-full overflow-hidden flex items-center justify-center"
                            :class="cat.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-white p-2'"
                        >
                            <img
                                v-if="cat.display_image"
                                :src="cat.display_image"
                                :alt="cat.name"
                                class="w-full h-full"
                                :class="cat.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                            />
                        </div>
                    </div>
                    <span class="text-[11px] font-bold text-[#0D0F13] text-center line-clamp-1 w-full">
                        {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
                    </span>
                </RouterLink>
            </div>
        </section>

        <!-- 4. Flash Deals Horizontal App Shelf -->
        <section v-if="state.flashDeals.length" class="space-y-3">
            <div class="px-4 flex items-center justify-between">
                <div class="flex items-center gap-1.5">
                    <span class="w-6 h-6 rounded-lg bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center">
                        <Flame class="w-3.5 h-3.5" />
                    </span>
                    <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                        {{ state.lang === 'ar' ? 'عروض فلاش' : 'Flash Deals' }}
                    </h2>
                </div>
                <RouterLink to="/shop?sale=1" class="text-xs font-bold text-[#154BB8] flex items-center gap-0.5">
                    <span>{{ state.lang === 'ar' ? 'تصفح عروض فلاش' : 'Shop Flash Deals' }}</span>
                    <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                </RouterLink>
            </div>

            <div class="flex overflow-x-auto snap-x snap-mandatory no-scrollbar gap-3 px-4 pb-1">
                <div
                    v-for="deal in state.flashDeals.slice(0, 6)"
                    :key="deal.id"
                    class="w-[152px] shrink-0 snap-start bg-white rounded-[20px] overflow-hidden border border-slate-100 shadow-[0_2px_10px_rgba(13,15,19,0.04)] flex flex-col"
                >
                    <div
                        class="relative aspect-square overflow-hidden"
                        :class="deal.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-[#F7F8FA] p-3'"
                    >
                        <span dir="ltr" class="absolute top-2 start-2 px-2 py-0.5 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold tabular-nums">
                            -{{ deal.discount_percent }}%
                        </span>
                        <RouterLink :to="`/product/${deal.slug}`" class="block w-full h-full">
                            <img
                                :src="deal.display_image"
                                :alt="deal.name"
                                class="w-full h-full"
                                :class="deal.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                            />
                        </RouterLink>
                        <button
                            type="button"
                            @click="addToCart(deal, 1, false)"
                            :aria-label="state.lang === 'ar' ? `إضافة ${deal.name} للسلة` : `Add ${deal.name} to cart`"
                            class="absolute bottom-2 end-2 w-8 h-8 rounded-full bg-[#0D0F13] text-[#FE831C] flex items-center justify-center shadow-md active:scale-90"
                        >
                            <Plus class="w-4 h-4 stroke-[2.75]" />
                        </button>
                    </div>
                    <RouterLink :to="`/product/${deal.slug}`" class="p-2.5">
                        <div dir="ltr" class="text-[11px] font-bold text-[#0D0F13] rtl:text-right line-clamp-1">{{ deal.name }}</div>
                        <div class="text-xs font-extrabold text-[#B84E00] mt-1 tabular-nums">{{ formatPrice(deal.price) }}</div>
                    </RouterLink>
                </div>
            </div>
        </section>

        <!-- 5. Native Obsidian Stack Builder Promo Card -->
        <section class="px-4">
            <RouterLink
                to="/stack-builder"
                class="block rounded-[24px] bg-[#0D0F13] text-white p-5 relative overflow-hidden shadow-[0_12px_28px_rgba(13,15,19,0.2)] active:scale-[0.99] transition-transform"
            >
                <div class="absolute -end-10 -top-10 w-36 h-36 rounded-full bg-[#FE831C]/25 blur-2xl pointer-events-none" />
                <div class="relative flex items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#FE831C]/20 text-[#FE831C] text-[10px] font-extrabold">
                            <Layers class="w-3 h-3" />
                            <span>STACK10 · -10%</span>
                        </span>
                        <h3 class="font-display font-extrabold text-xl leading-snug">
                            {{ state.lang === 'ar' ? 'صمّم كورس مكملاتك بخصم 10%' : 'Build Your Custom Stack' }}
                        </h3>
                        <p class="text-[11px] text-slate-300">
                            {{ state.lang === 'ar' ? 'اختار هدفك وهنجمعلك أقوى 3 مكملات' : 'Pick your goal & get 3 matched formulas' }}
                        </p>
                    </div>
                    <span class="w-11 h-11 rounded-2xl bg-[#FE831C] text-[#0D0F13] flex items-center justify-center shrink-0">
                        <ChevronRight class="w-5 h-5 rtl:rotate-180 stroke-[2.5]" />
                    </span>
                </div>
            </RouterLink>
        </section>

        <!-- 6. Top Drops 2-Column Native App Feed -->
        <section class="px-4 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                    {{ state.lang === 'ar' ? 'الأكثر طلباً في مصر' : 'Top Drops For You' }}
                </h2>
                <RouterLink to="/shop" class="text-xs font-bold text-[#1C61E7] flex items-center gap-0.5">
                    <span>{{ state.lang === 'ar' ? 'كل المنتجات' : 'All 46' }}</span>
                    <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                </RouterLink>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <MobileProductTile v-for="p in bestsellers" :key="p.id" :product="p" />
            </div>
        </section>

        <!-- 7. Compact App Support & Authenticity Card (Replaces Bulky Desktop Footer!) -->
        <section class="px-4 pt-2">
            <div class="rounded-[24px] bg-white border border-slate-200/80 p-4 space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-[#E1EBFF] text-[#1C61E7] flex items-center justify-center shrink-0">
                        <ShieldCheck class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-[#0D0F13]">
                            {{ state.lang === 'ar' ? 'أصلي ومختوم 100% · شحن لكل مصر' : '100% Sealed Originals · All Egypt' }}
                        </div>
                        <div class="text-[11px] text-[#5C6370] flex items-center gap-1 mt-0.5">
                            <Truck class="w-3 h-3 text-[#FE831C]" />
                            <span>{{ state.lang === 'ar' ? 'دفع عند الاستلام وفحص قبل الدفع' : 'Cash on Delivery & InstaPay' }}</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <a
                        :href="buildWhatsAppOrderUrl('Hello Nutrition Shop! I need help choosing supplements.')"
                        target="_blank"
                        rel="noopener"
                        class="h-10 rounded-xl bg-[#25D366] text-[#0D0F13] text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-95"
                    >
                        <MessageCircle class="w-4 h-4" />
                        <span>{{ state.lang === 'ar' ? 'واتساب 24/7' : 'WhatsApp' }}</span>
                    </a>
                    <a
                        :href="`tel:${state.store.phone.replace(/\s+/g, '')}`"
                        class="h-10 rounded-xl bg-[#0D0F13] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-95"
                    >
                        <Phone class="w-3.5 h-3.5 text-[#FE831C]" />
                        <span dir="ltr" class="tabular-nums">0122 828 8658</span>
                    </a>
                </div>
            </div>
        </section>
    </div>
</template>
