<script setup>
import { ref, computed } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { Flame } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';
import MobileProductTile from '../components/MobileProductTile.vue';

const route = useRoute();
const { state, t } = useStore();

const onSaleOnly = ref(false);
const sortBy = ref('featured');

const currentCategory = computed(() =>
    state.categories.find((c) => c.slug === route.params.slug) || null
);

const siblings = computed(() => state.categories.filter((c) => c.products_count > 0));

const products = computed(() => {
    let list = state.products.filter((p) => p.category?.slug === route.params.slug);
    if (onSaleOnly.value) list = list.filter((p) => p.discount_percent > 0);
    if (sortBy.value === 'price_asc') list.sort((a, b) => a.price - b.price);
    else if (sortBy.value === 'price_desc') list.sort((a, b) => b.price - a.price);
    else if (sortBy.value === 'discount') list.sort((a, b) => b.discount_percent - a.discount_percent);
    return list;
});
</script>

<template>
    <div class="pb-4 space-y-4">
        <!-- Compact Dark Category Card -->
        <div class="mx-4 mt-3 rounded-[24px] bg-[#0D0F13] text-white p-4 flex items-center gap-3.5 shadow-md">
            <div
                v-if="currentCategory?.display_image"
                class="w-16 h-16 rounded-2xl overflow-hidden shrink-0 flex items-center justify-center"
                :class="currentCategory.display_image.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-white p-1.5'"
            >
                <img
                    :src="currentCategory.display_image"
                    class="w-full h-full"
                    :class="currentCategory.display_image.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                />
            </div>
            <div class="min-w-0">
                <h2 class="font-display font-extrabold text-xl truncate">
                    {{ state.lang === 'ar' && currentCategory?.name_ar ? currentCategory.name_ar : (currentCategory?.name || route.params.slug) }}
                </h2>
                <p class="text-[11px] text-slate-300 mt-0.5 tabular-nums">
                    {{ products.length }} {{ state.lang === 'ar' ? 'منتج متوفر للشحن الفوري' : 'authentic formulas in stock' }}
                </p>
            </div>
        </div>

        <!-- Sibling Category Pills -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar px-4">
            <RouterLink
                v-for="cat in siblings"
                :key="cat.id"
                :to="`/categories/${cat.slug}`"
                class="h-8.5 px-3.5 rounded-full text-xs font-bold flex items-center shrink-0"
                :class="cat.slug === route.params.slug ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-white border border-slate-200 text-slate-700'"
            >
                {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
            </RouterLink>
        </div>

        <!-- Sale & Sort Bar -->
        <div class="px-4 flex items-center justify-between gap-2">
            <button
                type="button"
                @click="onSaleOnly = !onSaleOnly"
                class="h-8.5 px-3 rounded-full text-xs font-bold flex items-center gap-1"
                :class="onSaleOnly ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-white border border-slate-200 text-slate-700'"
            >
                <Flame class="w-3.5 h-3.5" />
                <span>{{ state.lang === 'ar' ? 'عروض فقط' : 'Deals Only' }}</span>
            </button>

            <select v-model="sortBy" class="h-8.5 px-3 rounded-full bg-white border border-slate-200 text-xs font-bold text-[#0D0F13]">
                <option value="featured">{{ t('sortFeatured') }}</option>
                <option value="discount">{{ t('sortDiscount') }}</option>
                <option value="price_asc">{{ t('sortPriceAsc') }}</option>
                <option value="price_desc">{{ t('sortPriceDesc') }}</option>
            </select>
        </div>

        <!-- 2-Column Product Feed -->
        <div v-if="products.length" class="px-4 grid grid-cols-2 gap-3">
            <MobileProductTile v-for="p in products" :key="p.id" :product="p" />
        </div>
        <div v-else class="mx-4 p-10 rounded-3xl bg-white text-center text-xs font-bold text-[#5C6370]">
            {{ state.lang === 'ar' ? 'لا توجد منتجات مطابقة' : 'No matching products' }}
        </div>
    </div>
</template>
