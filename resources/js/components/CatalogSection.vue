<script setup>
import { ref, computed, watch } from 'vue';
import {
    ShoppingBag,
    Eye,
    Heart,
    ArrowLeftRight,
    Flame,
    Star,
    SlidersHorizontal,
    RotateCcw,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const props = defineProps({
    selectedCategory: { type: String, default: 'all' },
    externalSearch: { type: String, default: '' },
});

const emit = defineEmits(['update:selectedCategory']);
const { state, t, formatPrice, addToCart, toggleWishlist, toggleCompare } = useStore();

const selectedBrand = ref('all');
const onSaleOnly = ref(false);
const sortBy = ref('featured');
const localSearch = ref(props.externalSearch);

watch(
    () => props.externalSearch,
    (val) => {
        localSearch.value = val;
    }
);

const filteredProducts = computed(() => {
    let list = [...state.products];

    if (props.selectedCategory !== 'all') {
        list = list.filter((p) => p.category?.slug === props.selectedCategory);
    }

    if (selectedBrand.value !== 'all') {
        list = list.filter((p) => p.brand === selectedBrand.value);
    }

    if (onSaleOnly.value) {
        list = list.filter((p) => p.discount_percent > 0);
    }

    const q = localSearch.value.trim().toLowerCase();
    if (q) {
        list = list.filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.brand && p.brand.toLowerCase().includes(q)) ||
                (p.short_description && p.short_description.toLowerCase().includes(q))
        );
    }

    if (sortBy.value === 'price_asc') {
        list.sort((a, b) => a.price - b.price);
    } else if (sortBy.value === 'price_desc') {
        list.sort((a, b) => b.price - a.price);
    } else if (sortBy.value === 'discount') {
        list.sort((a, b) => b.discount_percent - a.discount_percent);
    }

    return list;
});

const resetFilters = () => {
    emit('update:selectedCategory', 'all');
    selectedBrand.value = 'all';
    onSaleOnly.value = false;
    sortBy.value = 'featured';
    localSearch.value = '';
};

const activeCategories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);
</script>

<template>
    <section id="catalog" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Section Title + Filter Controls -->
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
            <div>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0D0F13] uppercase tracking-tight">
                    {{ t('catalogTitle') }}
                </h2>
                <p class="text-sm text-[#5C6370] mt-1 tabular-nums">
                    {{ filteredProducts.length }}
                    {{ state.lang === 'ar' ? 'منتج متوفر للشحن الفوري' : 'authentic supplements ready to ship' }}
                </p>
            </div>

            <!-- Filters Bar -->
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- On Sale Toggle -->
                <button
                    type="button"
                    @click="onSaleOnly = !onSaleOnly"
                    class="h-10 px-3.5 rounded-xl text-xs font-bold flex items-center gap-1.5 border cursor-pointer transition-all"
                    :class="
                        onSaleOnly
                            ? 'bg-[#FE831C] text-[#0D0F13] border-[#FE831C]'
                            : 'bg-white text-slate-700 border-slate-200 hover:border-[#FE831C]'
                    "
                >
                    <Flame class="w-3.5 h-3.5" />
                    <span>{{ t('onSaleOnly') }}</span>
                </button>

                <!-- Brand Select -->
                <select
                    v-model="selectedBrand"
                    class="h-10 px-3 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#FE831C] cursor-pointer"
                >
                    <option value="all">{{ t('allBrands') }}</option>
                    <option v-for="b in state.brands" :key="b" :value="b">{{ b }}</option>
                </select>

                <!-- Sort Select -->
                <div class="relative flex items-center">
                    <SlidersHorizontal class="w-3.5 h-3.5 text-slate-400 absolute start-3 pointer-events-none" />
                    <select
                        v-model="sortBy"
                        class="h-10 ps-8 pe-3 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:border-[#FE831C] cursor-pointer"
                    >
                        <option value="featured">{{ t('sortFeatured') }}</option>
                        <option value="discount">{{ t('sortDiscount') }}</option>
                        <option value="price_asc">{{ t('sortPriceAsc') }}</option>
                        <option value="price_desc">{{ t('sortPriceDesc') }}</option>
                    </select>
                </div>

                <button
                    v-if="selectedCategory !== 'all' || selectedBrand !== 'all' || onSaleOnly || localSearch"
                    type="button"
                    @click="resetFilters"
                    class="h-10 px-3 rounded-xl bg-slate-200/70 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center gap-1 cursor-pointer"
                >
                    <RotateCcw class="w-3.5 h-3.5" />
                    <span>Reset</span>
                </button>
            </div>
        </div>

        <!-- Category Filter Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-4 mb-6">
            <button
                type="button"
                @click="emit('update:selectedCategory', 'all')"
                class="px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap cursor-pointer transition-all"
                :class="
                    selectedCategory === 'all'
                        ? 'bg-[#0D0F13] text-white'
                        : 'bg-white border border-slate-200 text-slate-700 hover:border-[#0D0F13]'
                "
            >
                {{ t('viewAll') }} ({{ state.products.length }})
            </button>
            <button
                v-for="cat in activeCategories"
                :key="cat.id"
                type="button"
                @click="emit('update:selectedCategory', cat.slug)"
                class="px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap cursor-pointer transition-all"
                :class="
                    selectedCategory === cat.slug
                        ? 'bg-[#FE831C] text-[#0D0F13] shadow-[0_6px_16px_rgba(254,131,28,0.28)]'
                        : 'bg-white border border-slate-200 text-slate-700 hover:border-[#FE831C]'
                "
            >
                {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }} ({{ cat.products_count }})
            </button>
        </div>

        <!-- Empty State -->
        <div
            v-if="filteredProducts.length === 0"
            class="bg-white rounded-3xl border border-slate-200 p-12 text-center"
        >
            <p class="text-lg font-bold text-[#181A20]">No matching supplements found</p>
            <p class="text-sm text-[#5C6370] mt-1">Try clearing a filter or searching another brand.</p>
            <button
                type="button"
                @click="resetFilters"
                class="mt-4 px-5 py-2.5 rounded-xl bg-[#FE831C] text-[#0D0F13] font-bold text-sm cursor-pointer"
            >
                Show All Products
            </button>
        </div>

        <!-- Product Studio Grid -->
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <article
                v-for="product in filteredProducts"
                :key="product.id"
                class="group bg-white rounded-2xl border border-slate-200/90 hover:border-[#FE831C]/70 overflow-hidden flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_18px_36px_rgba(13,15,19,0.08)]"
            >
                <!-- Studio Image Frame -->
                <div class="relative aspect-square bg-white p-5 border-b border-slate-100 overflow-hidden">
                    <!-- Top-start badges -->
                    <div class="absolute top-3 start-3 z-10 flex flex-col gap-1.5">
                        <span
                            v-if="product.discount_percent > 0"
                            class="px-2.5 py-1 rounded-lg bg-[#FE831C] text-[#0D0F13] text-[11px] font-extrabold tabular-nums"
                        >
                            -{{ product.discount_percent }}%
                        </span>
                        <span
                            v-if="product.is_bestseller"
                            class="px-2.5 py-1 rounded-lg bg-[#0D0F13] text-white text-[10px] font-bold uppercase tracking-wider"
                        >
                            Bestseller
                        </span>
                    </div>

                    <!-- Top-end action pills -->
                    <div class="absolute top-3 end-3 z-10 flex flex-col gap-1.5">
                        <button
                            type="button"
                            @click="toggleWishlist(product.id)"
                            class="w-8 h-8 rounded-lg bg-white/95 border border-slate-200 flex items-center justify-center cursor-pointer transition-colors"
                            :class="
                                state.wishlist.includes(product.id)
                                    ? 'text-rose-500 border-rose-200 bg-rose-50'
                                    : 'text-slate-500 hover:text-rose-500'
                            "
                            title="Wishlist"
                        >
                            <Heart class="w-4 h-4" :class="{ 'fill-current': state.wishlist.includes(product.id) }" />
                        </button>
                        <button
                            type="button"
                            @click="toggleCompare(product.id)"
                            class="w-8 h-8 rounded-lg bg-white/95 border border-slate-200 flex items-center justify-center cursor-pointer transition-colors"
                            :class="
                                state.compareIds.includes(product.id)
                                    ? 'text-[#1C61E7] border-[#1C61E7] bg-[#E1EBFF]'
                                    : 'text-slate-500 hover:text-[#1C61E7]'
                            "
                            :title="t('compare')"
                        >
                            <ArrowLeftRight class="w-4 h-4" />
                        </button>
                        <button
                            type="button"
                            @click="state.activeProduct = product"
                            class="w-8 h-8 rounded-lg bg-white/95 border border-slate-200 text-slate-500 hover:text-[#0D0F13] flex items-center justify-center cursor-pointer transition-colors"
                            :title="t('quickView')"
                        >
                            <Eye class="w-4 h-4" />
                        </button>
                    </div>

                    <!-- Primary + Hover-Swap Secondary Image -->
                    <button
                        type="button"
                        @click="state.activeProduct = product"
                        class="w-full h-full flex items-center justify-center cursor-pointer"
                    >
                        <img
                            :src="product.display_image"
                            :alt="product.name"
                            loading="lazy"
                            class="w-full h-full object-contain transition-all duration-500"
                            :class="
                                product.display_gallery?.length > 1
                                    ? 'group-hover:opacity-0 group-hover:scale-95'
                                    : 'group-hover:scale-108'
                            "
                        />
                        <img
                            v-if="product.display_gallery?.length > 1"
                            :src="product.display_gallery[1]"
                            :alt="`${product.name} nutrition facts`"
                            loading="lazy"
                            class="absolute inset-5 w-[calc(100%-2.5rem)] h-[calc(100%-2.5rem)] object-contain opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-105 transition-all duration-500"
                        />
                    </button>
                </div>

                <!-- Card Body -->
                <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2 text-[11px] font-semibold text-[#5C6370] mb-1">
                            <span class="text-[#1C61E7] uppercase tracking-wide truncate">{{ product.brand }}</span>
                            <span class="flex items-center gap-0.5 text-amber-500 shrink-0 tabular-nums">
                                <Star class="w-3 h-3 fill-current" />
                                {{ product.rating }}
                            </span>
                        </div>

                        <button
                            type="button"
                            @click="state.activeProduct = product"
                            class="text-start font-bold text-sm text-[#181A20] hover:text-[#FE831C] line-clamp-2 leading-snug cursor-pointer transition-colors"
                        >
                            {{ product.name }}
                        </button>

                        <div class="flex items-center gap-2 mt-2">
                            <span
                                v-if="product.servings"
                                class="px-2 py-0.5 rounded-md bg-[#F6F7F9] text-[11px] font-medium text-[#5C6370]"
                            >
                                {{ product.servings }}
                            </span>
                            <span
                                v-if="product.weight"
                                class="px-2 py-0.5 rounded-md bg-[#F6F7F9] text-[11px] font-medium text-[#5C6370]"
                            >
                                {{ product.weight }}
                            </span>
                        </div>
                    </div>

                    <!-- Price & Add Button -->
                    <div class="pt-3 border-t border-slate-100">
                        <div class="flex items-baseline justify-between gap-2 mb-3">
                            <div>
                                <div class="text-lg font-extrabold text-[#0D0F13] tabular-nums">
                                    {{ formatPrice(product.price) }}
                                </div>
                                <div v-if="product.sale_price" class="flex items-center gap-1.5 text-[11px]">
                                    <span class="text-slate-400 line-through tabular-nums">
                                        {{ formatPrice(product.regular_price) }}
                                    </span>
                                    <span class="text-emerald-600 font-bold tabular-nums">
                                        {{ t('save') }} {{ formatPrice(product.savings_amount) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="addToCart(product, 1, true)"
                            class="w-full h-10 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] text-white hover:text-[#0D0F13] font-bold text-xs flex items-center justify-center gap-2 cursor-pointer transition-all active:scale-[0.98]"
                        >
                            <ShoppingBag class="w-3.5 h-3.5" />
                            <span>{{ t('addToCart') }}</span>
                        </button>
                    </div>
                </div>
            </article>
        </div>
    </section>
</template>
