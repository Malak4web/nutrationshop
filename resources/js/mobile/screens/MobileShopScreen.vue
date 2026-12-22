<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import { SlidersHorizontal, Flame, X, Search } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';
import MobileProductTile from '../components/MobileProductTile.vue';

const emit = defineEmits(['open-search']);
const route = useRoute();
const { state, t } = useStore();

const selectedCategory = ref(route.query.category?.toString() || 'all');
const selectedBrand = ref('all');
const onSaleOnly = ref(route.query.sale === '1');
const sortBy = ref('featured');
const maxPrice = ref(15000);
const filterSheetOpen = ref(false);

watch(
    () => route.query,
    (q) => {
        if (q.sale !== undefined) onSaleOnly.value = q.sale === '1';
        if (q.category !== undefined) selectedCategory.value = q.category.toString();
    }
);

const activeCategories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);

const products = computed(() => {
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
    const q = (route.query.q?.toString() || '').trim().toLowerCase();
    if (q) {
        list = list.filter(
            (p) => p.name.toLowerCase().includes(q) || (p.brand && p.brand.toLowerCase().includes(q))
        );
    }
    if (sortBy.value === 'price_asc') list.sort((a, b) => a.price - b.price);
    else if (sortBy.value === 'price_desc') list.sort((a, b) => b.price - a.price);
    else if (sortBy.value === 'discount') list.sort((a, b) => b.discount_percent - a.discount_percent);
    return list;
});

const reset = () => {
    selectedCategory.value = 'all';
    selectedBrand.value = 'all';
    onSaleOnly.value = false;
    sortBy.value = 'featured';
    maxPrice.value = 15000;
};
</script>

<template>
    <div class="pt-3 pb-4 space-y-4">
        <!-- Search & Filter Pill Row -->
        <div class="px-4 flex items-center gap-2">
            <button
                type="button"
                @click="emit('open-search')"
                class="flex-1 h-11 px-3.5 rounded-2xl bg-white border border-slate-200 flex items-center gap-2 text-xs font-semibold text-slate-400"
            >
                <Search class="w-4 h-4 text-[#FE831C]" />
                <span class="truncate">{{ route.query.q || (state.lang === 'ar' ? 'ابحث في المتجر...' : 'Search catalog...') }}</span>
            </button>
            <button
                type="button"
                @click="filterSheetOpen = true"
                class="h-11 px-3.5 rounded-2xl bg-[#0D0F13] text-white text-xs font-bold flex items-center gap-1.5 shrink-0 active:scale-95"
            >
                <SlidersHorizontal class="w-4 h-4 text-[#FE831C]" />
                <span>{{ state.lang === 'ar' ? 'تصفية' : 'Filter' }}</span>
            </button>
        </div>

        <!-- Horizontal Category + Sale Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar px-4">
            <button
                type="button"
                @click="onSaleOnly = !onSaleOnly"
                class="h-9 px-3.5 rounded-full text-xs font-extrabold flex items-center gap-1 shrink-0 transition-all"
                :class="onSaleOnly ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-white border border-slate-200 text-[#0D0F13]'"
            >
                <Flame class="w-3.5 h-3.5" />
                <span>{{ state.lang === 'ar' ? 'عروض' : 'Deals' }}</span>
            </button>

            <button
                type="button"
                @click="selectedCategory = 'all'"
                class="h-9 px-3.5 rounded-full text-xs font-bold shrink-0"
                :class="selectedCategory === 'all' ? 'bg-[#0D0F13] text-white' : 'bg-white border border-slate-200 text-slate-700'"
            >
                {{ state.lang === 'ar' ? 'الكل' : 'All' }}
            </button>

            <button
                v-for="cat in activeCategories"
                :key="cat.id"
                type="button"
                @click="selectedCategory = cat.slug"
                class="h-9 px-3.5 rounded-full text-xs font-bold shrink-0"
                :class="selectedCategory === cat.slug ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-white border border-slate-200 text-slate-700'"
            >
                {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
            </button>
        </div>

        <!-- Results Count -->
        <div class="px-4 flex items-center justify-between text-xs font-bold text-[#5C6370]">
            <span>{{ products.length }} {{ state.lang === 'ar' ? 'منتج' : 'supplements' }}</span>
            <select v-model="sortBy" class="bg-transparent font-extrabold text-[#0D0F13] focus:outline-none">
                <option value="featured">{{ t('sortFeatured') }}</option>
                <option value="discount">{{ t('sortDiscount') }}</option>
                <option value="price_asc">{{ t('sortPriceAsc') }}</option>
                <option value="price_desc">{{ t('sortPriceDesc') }}</option>
            </select>
        </div>

        <!-- 2-Column Native Product Feed -->
        <div v-if="products.length" class="px-4 grid grid-cols-2 gap-3">
            <MobileProductTile v-for="p in products" :key="p.id" :product="p" />
        </div>
        <div v-else class="mx-4 p-10 rounded-3xl bg-white text-center space-y-3">
            <p class="font-bold text-sm text-[#0D0F13]">{{ state.lang === 'ar' ? 'لا توجد نتائج مطابقة' : 'No matching items' }}</p>
            <button type="button" @click="reset" class="px-5 py-2.5 rounded-xl bg-[#FE831C] text-[#0D0F13] text-xs font-extrabold">
                {{ state.lang === 'ar' ? 'إعادة ضبط' : 'Reset' }}
            </button>
        </div>

        <!-- Native Filter Bottom Sheet -->
        <Transition name="fade">
            <div v-if="filterSheetOpen" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-end" @click.self="filterSheetOpen = false">
                <div class="w-full bg-white rounded-t-[28px] p-5 pb-8 space-y-5 shadow-2xl">
                    <div class="w-10 h-1 rounded-full bg-slate-200 mx-auto" />
                    <div class="flex items-center justify-between">
                        <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">
                            {{ state.lang === 'ar' ? 'تصفية المنتجات' : 'Filter Catalog' }}
                        </h3>
                        <button type="button" @click="filterSheetOpen = false" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center">
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#5C6370] mb-1.5">{{ state.lang === 'ar' ? 'البراند' : 'Brand' }}</label>
                        <select v-model="selectedBrand" class="w-full h-11 px-3.5 rounded-2xl bg-[#F3F5F8] text-sm font-bold">
                            <option value="all">{{ t('allBrands') }}</option>
                            <option v-for="b in state.brands" :key="b" :value="b">{{ b }}</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-bold mb-2">
                            <span class="text-[#5C6370]">{{ state.lang === 'ar' ? 'أقصى سعر' : 'Max Price' }}</span>
                            <span class="text-[#FE831C] tabular-nums">{{ maxPrice.toLocaleString() }} {{ t('egp') }}</span>
                        </div>
                        <input v-model.number="maxPrice" type="range" min="500" max="15000" step="250" class="w-full accent-[#FE831C]" />
                    </div>

                    <div class="flex gap-2.5">
                        <button type="button" @click="reset" class="h-12 px-5 rounded-2xl bg-[#F3F5F8] text-xs font-bold text-slate-700">
                            {{ state.lang === 'ar' ? 'مسح' : 'Reset' }}
                        </button>
                        <button type="button" @click="filterSheetOpen = false" class="flex-1 h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm">
                            {{ state.lang === 'ar' ? `عرض ${products.length} منتج` : `Show ${products.length} items` }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
