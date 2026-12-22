<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { ChevronRight, Flame, SlidersHorizontal, BookOpen, ArrowUpRight } from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import ProductCard from '../components/ProductCard.vue';
import FaqAccordion from '../components/FaqAccordion.vue';

const route = useRoute();
const { state, t } = useStore();

const onSaleOnly = ref(false);
const sortBy = ref('featured');
const categoryFaqs = ref([]);
const relatedGuide = ref(null);

const loadCategorySeo = async (slug) => {
    try {
        const res = await fetch(`/api/store/categories/${slug}/seo`);
        if (res.ok) {
            const data = await res.json();
            categoryFaqs.value = data.faqs || [];
            relatedGuide.value = data.related_guide || null;
        }
    } catch {
        categoryFaqs.value = [];
        relatedGuide.value = null;
    }
};

const currentCategory = computed(() =>
    state.categories.find((c) => c.slug === route.params.slug) || null
);

const siblingCategories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);

const products = computed(() => {
    let list = state.products.filter((p) => p.category?.slug === route.params.slug);
    if (onSaleOnly.value) list = list.filter((p) => p.discount_percent > 0);
    if (sortBy.value === 'price_asc') list.sort((a, b) => a.price - b.price);
    else if (sortBy.value === 'price_desc') list.sort((a, b) => b.price - a.price);
    else if (sortBy.value === 'discount') list.sort((a, b) => b.discount_percent - a.discount_percent);
    return list;
});

watch(() => route.params.slug, (newSlug) => {
    onSaleOnly.value = false;
    sortBy.value = 'featured';
    if (newSlug) loadCategorySeo(newSlug);
    window.scrollTo({ top: 0, behavior: 'smooth' });
});

onMounted(() => {
    if (route.params.slug) loadCategorySeo(route.params.slug);
});
</script>

<template>
    <div>
        <!-- Category Hero Banner -->
        <section class="hero-mesh text-white py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-5">
                    <RouterLink to="/" class="hover:text-[#FE831C]">Home</RouterLink>
                    <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                    <RouterLink to="/categories" class="hover:text-[#FE831C]">Categories</RouterLink>
                    <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                    <span class="text-white">{{ currentCategory?.name || route.params.slug }}</span>
                </nav>

                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-center gap-5">
                        <div
                            v-if="currentCategory?.display_image"
                            class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-white p-2.5 shrink-0 flex items-center justify-center"
                        >
                            <img :src="currentCategory.display_image" :alt="currentCategory.name" class="w-full h-full object-contain" />
                        </div>
                        <div>
                            <h1 class="font-display font-extrabold text-4xl sm:text-5xl uppercase tracking-tight">
                                {{ state.lang === 'ar' && currentCategory?.name_ar ? currentCategory.name_ar : (currentCategory?.name || route.params.slug) }}
                            </h1>
                            <p v-if="currentCategory?.description" class="text-sm text-slate-300 mt-1.5 max-w-2xl">
                                {{ currentCategory.description }}
                            </p>
                        </div>
                    </div>

                    <div class="px-4 py-2 rounded-xl bg-white/10 border border-white/15 text-sm font-bold tabular-nums self-start">
                        {{ products.length }} {{ state.lang === 'ar' ? 'منتج متوفر' : 'formulas in stock' }}
                    </div>
                </div>
            </div>
        </section>

        <!-- Category Switcher Strip & Filters -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div class="flex items-center gap-2 overflow-x-auto pb-1">
                    <RouterLink
                        v-for="cat in siblingCategories"
                        :key="cat.id"
                        :to="`/categories/${cat.slug}`"
                        class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap transition-all"
                        :class="
                            cat.slug === route.params.slug
                                ? 'bg-[#FE831C] text-[#0D0F13]'
                                : 'bg-white border border-slate-200 text-slate-700 hover:border-[#0D0F13]'
                        "
                    >
                        {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }} ({{ cat.products_count }})
                    </RouterLink>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <button
                        type="button"
                        @click="onSaleOnly = !onSaleOnly"
                        class="h-10 px-3.5 rounded-xl text-xs font-bold flex items-center gap-1.5 border cursor-pointer"
                        :class="onSaleOnly ? 'bg-[#FE831C] text-[#0D0F13] border-[#FE831C]' : 'bg-white text-slate-700 border-slate-200'"
                    >
                        <Flame class="w-3.5 h-3.5" />
                        <span>{{ t('onSaleOnly') }}</span>
                    </button>

                    <div class="relative flex items-center">
                        <SlidersHorizontal class="w-3.5 h-3.5 text-slate-400 absolute start-3 pointer-events-none" />
                        <select
                            v-model="sortBy"
                            class="h-10 ps-8 pe-3 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer"
                        >
                            <option value="featured">{{ t('sortFeatured') }}</option>
                            <option value="discount">{{ t('sortDiscount') }}</option>
                            <option value="price_asc">{{ t('sortPriceAsc') }}</option>
                            <option value="price_desc">{{ t('sortPriceDesc') }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div v-if="products.length" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                <ProductCard v-for="p in products" :key="p.id" :product="p" />
            </div>
            <div v-else class="bg-white rounded-3xl border border-slate-200 p-14 text-center">
                <p class="font-bold text-lg text-[#0D0F13]">No products match your filter in this category.</p>
            </div>

            <!-- Related AEO/GEO Buying Guide Callout -->
            <RouterLink
                v-if="relatedGuide"
                :to="`/guides/${relatedGuide.slug}`"
                class="mt-10 block bg-[#0D0F13] text-white rounded-3xl p-6 sm:p-7 border border-white/10 hover:border-[#FE831C] transition-colors group"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#FE831C] uppercase">
                            <BookOpen class="w-4 h-4" />
                            <span>{{ state.lang === 'ar' ? 'دليل الشراء والمقارنة 2026' : '2026 Egypt Buying Guide' }}</span>
                        </div>
                        <h2 class="font-display font-extrabold text-xl sm:text-2xl group-hover:text-[#FE831C] transition-colors">
                            {{ state.lang === 'ar' ? relatedGuide.title_ar : relatedGuide.title_en }}
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-300 line-clamp-2 max-w-3xl">
                            {{ state.lang === 'ar' ? relatedGuide.quick_answer_ar : relatedGuide.quick_answer_en }}
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-xs shrink-0 self-start sm:self-center">
                        <span>{{ state.lang === 'ar' ? 'اقرأ الدليل' : 'Read Guide' }}</span>
                        <ArrowUpRight class="w-4 h-4 rtl:-scale-x-100" />
                    </span>
                </div>
            </RouterLink>

            <!-- Category AEO/GEO FAQ Accordion -->
            <div class="mt-8">
                <FaqAccordion
                    :faqs="categoryFaqs"
                    :title-en="`${currentCategory?.name || 'Supplements'} in Egypt — FAQ`"
                    :title-ar="`الأسئلة الشائعة عن ${currentCategory?.name_ar || currentCategory?.name || 'المكملات'} في مصر`"
                />
            </div>
        </section>
    </div>
</template>
