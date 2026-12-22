<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import { Flame, SlidersHorizontal, RotateCcw, Search, Filter, X } from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import ProductCard from '../components/ProductCard.vue';

const route = useRoute();
const { state, t } = useStore();

const selectedCategory = ref(route.query.category?.toString() || 'all');
const selectedBrand = ref(route.query.brand?.toString() || 'all');
const onSaleOnly = ref(route.query.sale === '1');
const sortBy = ref('featured');
const searchText = ref(route.query.q?.toString() || '');
const maxPrice = ref(15000);
const mobileFiltersOpen = ref(false);

const activeFilterCount = computed(() => {
    let n = 0;
    if (selectedCategory.value !== 'all') n++;
    if (selectedBrand.value !== 'all') n++;
    if (onSaleOnly.value) n++;
    if (maxPrice.value < 15000) n++;
    return n;
});

watch(
    () => route.query,
    (q) => {
        if (q.q !== undefined) searchText.value = q.q.toString();
        if (q.sale !== undefined) onSaleOnly.value = q.sale === '1';
        if (q.category !== undefined) selectedCategory.value = q.category.toString();
    }
);

const activeCategories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);

const filteredProducts = computed(() => {
    let list = [...state.products];

    if (selectedCategory.value !== 'all') {
        list = list.filter((p) => p.category?.slug === selectedCategory.value);
    }
    if (selectedBrand.value !== 'all') {
        list = list.filter((p) => p.brand === selectedBrand.value);
    }
    if (onSaleOnly.value) {
        list = list.filter((p) => p.discount_percent > 0);
    }
    if (maxPrice.value < 15000) {
        list = list.filter((p) => p.price <= maxPrice.value);
    }
    const q = searchText.value.trim().toLowerCase();
    if (q) {
        list = list.filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.brand && p.brand.toLowerCase().includes(q)) ||
                (p.short_description && p.short_description.toLowerCase().includes(q))
        );
    }

    if (sortBy.value === 'price_asc') list.sort((a, b) => a.price - b.price);
    else if (sortBy.value === 'price_desc') list.sort((a, b) => b.price - a.price);
    else if (sortBy.value === 'discount') list.sort((a, b) => b.discount_percent - a.discount_percent);

    return list;
});

const resetFilters = () => {
    selectedCategory.value = 'all';
    selectedBrand.value = 'all';
    onSaleOnly.value = false;
    sortBy.value = 'featured';
    searchText.value = '';
    maxPrice.value = 15000;
};
</script>

<template>
    <div>
        <!-- Dark Header Band -->
        <section class="hero-mesh text-white py-10 sm:py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <h1 class="font-display font-extrabold text-4xl sm:text-5xl uppercase tracking-tight">
                        {{ t('catalogTitle') }}
                    </h1>
                    <p class="text-sm text-slate-300 mt-1 tabular-nums">
                        {{ state.lang === 'ar'
                            ? `عرض ${filteredProducts.length} من أصل ${state.products.length} منتج أصلي`
                            : `Showing ${filteredProducts.length} of ${state.products.length} authentic supplements` }}
                    </p>
                </div>

                <div class="relative w-full md:w-80">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="searchText"
                        type="text"
                        :placeholder="state.lang === 'ar' ? 'ابحث باسم المنتج أو البراند...' : 'Filter products by name or brand...'"
                        class="w-full h-11 ps-10 pe-4 rounded-xl bg-white/10 border border-white/15 text-sm text-white placeholder:text-slate-400 focus:outline-none focus:border-[#FE831C]"
                    />
                </div>
            </div>
        </section>

        <!-- Main Filter + Grid Layout -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
            <!-- Mobile Horizontal Category Pills + Filter Sheet Trigger -->
            <div class="lg:hidden space-y-3 mb-5">
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1 -mx-4 px-4">
                    <button
                        type="button"
                        @click="selectedCategory = 'all'"
                        class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap"
                        :class="selectedCategory === 'all' ? 'bg-[#0D0F13] text-white' : 'bg-white border border-slate-200 text-slate-700'"
                    >
                        {{ t('viewAll') }}
                    </button>
                    <button
                        v-for="cat in activeCategories"
                        :key="cat.id"
                        type="button"
                        @click="selectedCategory = cat.slug"
                        class="px-3.5 py-2 rounded-full text-xs font-bold whitespace-nowrap"
                        :class="selectedCategory === cat.slug ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-white border border-slate-200 text-slate-700'"
                    >
                        {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="mobileFiltersOpen = true"
                        class="h-10 px-4 rounded-xl bg-[#0D0F13] text-white text-xs font-bold flex items-center gap-2 shrink-0 active:scale-95 transition-transform"
                    >
                        <Filter class="w-3.5 h-3.5 text-[#FE831C]" />
                        <span>{{ state.lang === 'ar' ? 'تصفية' : 'Filters' }}</span>
                        <span v-if="activeFilterCount" class="px-1.5 py-0.5 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold">
                            {{ activeFilterCount }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="onSaleOnly = !onSaleOnly"
                        class="h-10 px-3.5 rounded-xl text-xs font-bold flex items-center gap-1.5 border shrink-0"
                        :class="onSaleOnly ? 'bg-[#FE831C] text-[#0D0F13] border-[#FE831C]' : 'bg-white text-slate-700 border-slate-200'"
                    >
                        <Flame class="w-3.5 h-3.5" />
                        <span>{{ state.lang === 'ar' ? 'العروض' : 'Deals' }}</span>
                    </button>

                    <select
                        v-model="sortBy"
                        class="flex-1 h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700"
                    >
                        <option value="featured">{{ t('sortFeatured') }}</option>
                        <option value="discount">{{ t('sortDiscount') }}</option>
                        <option value="price_asc">{{ t('sortPriceAsc') }}</option>
                        <option value="price_desc">{{ t('sortPriceDesc') }}</option>
                    </select>
                </div>
            </div>

            <div class="grid lg:grid-cols-12 gap-8 items-start">
                <!-- Left Filter Sidebar (Desktop Only) -->
                <aside class="hidden lg:block lg:col-span-3 bg-white rounded-3xl border border-slate-200 p-5 space-y-6 lg:sticky lg:top-28">
                    <div class="flex items-center justify-between">
                        <span class="font-display font-extrabold text-xl text-[#0D0F13] uppercase">Filters</span>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="text-xs font-bold text-[#1C61E7] hover:text-[#FE831C] flex items-center gap-1 cursor-pointer"
                        >
                            <RotateCcw class="w-3.5 h-3.5" />
                            Reset
                        </button>
                    </div>

                    <!-- On Sale Toggle -->
                    <button
                        type="button"
                        @click="onSaleOnly = !onSaleOnly"
                        class="w-full h-10 px-3.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 border cursor-pointer transition-all"
                        :class="onSaleOnly ? 'bg-[#FE831C] text-[#0D0F13] border-[#FE831C]' : 'bg-[#F6F7F9] text-slate-700 border-slate-200'"
                    >
                        <Flame class="w-4 h-4" />
                        <span>{{ t('onSaleOnly') }}</span>
                    </button>

                    <!-- Category List -->
                    <div>
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#5C6370] mb-2.5">Category</div>
                        <div class="space-y-1">
                            <button
                                type="button"
                                @click="selectedCategory = 'all'"
                                class="w-full px-3 py-2 rounded-xl text-xs font-bold flex items-center justify-between cursor-pointer transition-colors"
                                :class="selectedCategory === 'all' ? 'bg-[#0D0F13] text-white' : 'text-slate-700 hover:bg-[#F6F7F9]'"
                            >
                                <span>{{ t('viewAll') }}</span>
                                <span class="tabular-nums opacity-75">{{ state.products.length }}</span>
                            </button>
                            <button
                                v-for="cat in activeCategories"
                                :key="cat.id"
                                type="button"
                                @click="selectedCategory = cat.slug"
                                class="w-full px-3 py-2 rounded-xl text-xs font-bold flex items-center justify-between cursor-pointer transition-colors"
                                :class="selectedCategory === cat.slug ? 'bg-[#FE831C] text-[#0D0F13]' : 'text-slate-700 hover:bg-[#F6F7F9]'"
                            >
                                <span>{{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}</span>
                                <span class="tabular-nums opacity-75">{{ cat.products_count }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Brand Dropdown -->
                    <div>
                        <div class="text-xs font-extrabold uppercase tracking-wider text-[#5C6370] mb-2">Brand</div>
                        <select
                            v-model="selectedBrand"
                            class="w-full h-10 px-3 rounded-xl bg-[#F6F7F9] border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer"
                        >
                            <option value="all">{{ t('allBrands') }}</option>
                            <option v-for="b in state.brands" :key="b" :value="b">{{ b }}</option>
                        </select>
                    </div>

                    <!-- Max Price Slider -->
                    <div>
                        <div class="flex justify-between text-xs font-bold mb-2">
                            <span class="text-[#5C6370] uppercase">Max Price</span>
                            <span class="text-[#FE831C] tabular-nums">{{ maxPrice.toLocaleString() }} EGP</span>
                        </div>
                        <input
                            v-model.number="maxPrice"
                            type="range"
                            min="500"
                            max="15000"
                            step="250"
                            class="w-full accent-[#FE831C] cursor-pointer"
                        />
                    </div>
                </aside>

                <!-- Right Product Grid -->
                <div class="lg:col-span-9 space-y-5">
                    <div class="hidden lg:flex items-center justify-between bg-white rounded-2xl border border-slate-200 px-4 py-3">
                        <span class="text-xs font-bold text-[#5C6370] tabular-nums">
                            {{ filteredProducts.length }} results
                        </span>
                        <div class="relative flex items-center">
                            <SlidersHorizontal class="w-3.5 h-3.5 text-slate-400 absolute start-3 pointer-events-none" />
                            <select
                                v-model="sortBy"
                                class="h-9 ps-8 pe-3 rounded-lg bg-[#F6F7F9] border border-slate-200 text-xs font-bold text-slate-700 cursor-pointer"
                            >
                                <option value="featured">{{ t('sortFeatured') }}</option>
                                <option value="discount">{{ t('sortDiscount') }}</option>
                                <option value="price_asc">{{ t('sortPriceAsc') }}</option>
                                <option value="price_desc">{{ t('sortPriceDesc') }}</option>
                            </select>
                        </div>
                    </div>

                    <div v-if="filteredProducts.length" class="grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-5">
                        <ProductCard v-for="p in filteredProducts" :key="p.id" :product="p" />
                    </div>
                    <div v-else class="bg-white rounded-3xl border border-slate-200 p-14 text-center space-y-3">
                        <p class="font-bold text-lg text-[#0D0F13]">No matching supplements found</p>
                        <button
                            type="button"
                            @click="resetFilters"
                            class="px-5 py-2.5 rounded-xl bg-[#FE831C] text-[#0D0F13] font-bold text-sm cursor-pointer"
                        >
                            Reset All Filters
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- Native Mobile Filter Bottom Sheet -->
        <Transition name="fade">
            <div
                v-if="mobileFiltersOpen"
                class="lg:hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-end"
                @click.self="mobileFiltersOpen = false"
            >
                <div class="w-full max-h-[82vh] overflow-y-auto bg-white rounded-t-3xl p-5 pb-safe space-y-5 shadow-2xl">
                    <div class="w-12 h-1.5 rounded-full bg-slate-200 mx-auto" />
                    <div class="flex items-center justify-between">
                        <h3 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">Filter Catalog</h3>
                        <button type="button" @click="mobileFiltersOpen = false" class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center">
                            <X class="w-4.5 h-4.5" />
                        </button>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold uppercase text-[#5C6370] mb-2">Brand</label>
                        <select v-model="selectedBrand" class="w-full h-11 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 text-sm font-bold">
                            <option value="all">{{ t('allBrands') }}</option>
                            <option v-for="b in state.brands" :key="b" :value="b">{{ b }}</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-bold mb-2">
                            <span class="text-[#5C6370] uppercase">Max Price</span>
                            <span class="text-[#FE831C] tabular-nums">{{ maxPrice.toLocaleString() }} EGP</span>
                        </div>
                        <input v-model.number="maxPrice" type="range" min="500" max="15000" step="250" class="w-full accent-[#FE831C]" />
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button
                            type="button"
                            @click="resetFilters"
                            class="h-12 px-5 rounded-xl border border-slate-200 font-bold text-xs text-slate-700"
                        >
                            Reset
                        </button>
                        <button
                            type="button"
                            @click="mobileFiltersOpen = false"
                            class="flex-1 h-12 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm"
                        >
                            Show {{ filteredProducts.length }} Supplements
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
