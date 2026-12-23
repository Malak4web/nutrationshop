<script setup>
import { RouterLink } from 'vue-router';
import {
    ShoppingBag,
    Eye,
    Heart,
    ArrowLeftRight,
    Star,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

defineProps({
    product: { type: Object, required: true },
});

const { state, t, formatPrice, addToCart, toggleWishlist, toggleCompare } = useStore();
</script>

<template>
    <article
        class="group bg-white rounded-2xl border border-slate-200/90 hover:border-[#FE831C]/70 overflow-hidden flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_18px_36px_rgba(13,15,19,0.08)]"
    >
        <!-- Studio Image Frame -->
        <div
            class="relative aspect-square border-b border-slate-100 overflow-hidden"
            :class="product.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-white p-5'"
        >
            <!-- Top-start badges -->
            <div class="absolute top-2 start-2 sm:top-3 sm:start-3 z-10 flex flex-col gap-1 pointer-events-none">
                <span
                    v-if="product.discount_percent > 0"
                    dir="ltr"
                    class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-[#FE831C] text-[#0D0F13] text-[10px] sm:text-[11px] font-extrabold tabular-nums"
                >
                    -{{ product.discount_percent }}%
                </span>
                <span
                    v-if="product.is_bestseller"
                    class="hidden sm:inline-block px-2.5 py-1 rounded-lg bg-[#0D0F13] text-white text-[10px] font-bold uppercase tracking-wider"
                >
                    {{ state.lang === 'ar' ? 'الأكثر مبيعاً' : 'Bestseller' }}
                </span>
            </div>

            <!-- Top-end quick actions -->
            <div class="absolute top-2 end-2 sm:top-3 sm:end-3 z-10 flex flex-col gap-1.5">
                <button
                    type="button"
                    @click.prevent="toggleWishlist(product.id)"
                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-white/95 border border-slate-200 flex items-center justify-center cursor-pointer transition-colors"
                    :class="
                        state.wishlist.includes(product.id)
                            ? 'text-rose-500 border-rose-200 bg-rose-50'
                            : 'text-slate-500 hover:text-rose-500'
                    "
                    title="Wishlist"
                >
                    <Heart class="w-3.5 h-3.5 sm:w-4 sm:h-4" :class="{ 'fill-current': state.wishlist.includes(product.id) }" />
                </button>
                <button
                    type="button"
                    @click.prevent="toggleCompare(product.id)"
                    class="hidden sm:flex w-8 h-8 rounded-lg bg-white/95 border border-slate-200 items-center justify-center cursor-pointer transition-colors"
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
                    @click.prevent="state.activeProduct = product"
                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-white/95 border border-slate-200 text-slate-500 hover:text-[#0D0F13] flex items-center justify-center cursor-pointer transition-colors"
                    :title="t('quickView')"
                >
                    <Eye class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
                </button>
            </div>

            <!-- Primary + Hover-Swap Secondary Image linking to Product Detail Page -->
            <RouterLink
                :to="`/product/${product.slug}`"
                class="w-full h-full flex items-center justify-center"
            >
                <img
                    :src="product.display_image"
                    :alt="product.name"
                    loading="lazy"
                    class="w-full h-full transition-all duration-500"
                    :class="[
                        product.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain',
                        product.display_gallery?.length > 1
                            ? 'group-hover:opacity-0 group-hover:scale-95'
                            : 'group-hover:scale-108',
                    ]"
                />
                <img
                    v-if="product.display_gallery?.length > 1"
                    :src="product.display_gallery[1]"
                    :alt="`${product.name} nutrition facts`"
                    loading="lazy"
                    class="absolute inset-0 w-full h-full bg-white p-5 object-contain opacity-0 scale-95 group-hover:opacity-100 group-hover:scale-105 transition-all duration-500"
                />
            </RouterLink>
        </div>

        <!-- Card Body -->
        <div class="p-3 sm:p-4 flex-1 flex flex-col justify-between gap-2.5 sm:gap-3">
            <div>
                <div class="flex items-center justify-between gap-1.5 text-[10px] sm:text-[11px] font-semibold text-[#5C6370] mb-1">
                    <RouterLink
                        v-if="product.category"
                        :to="`/categories/${product.category.slug}`"
                        dir="ltr"
                        class="text-[#1C61E7] hover:underline uppercase tracking-wide truncate"
                    >
                        {{ product.brand || product.category.name }}
                    </RouterLink>
                    <span v-else dir="ltr" class="text-[#1C61E7] uppercase tracking-wide truncate">{{ product.brand }}</span>
                    <span dir="ltr" class="flex items-center gap-0.5 text-amber-700 shrink-0 tabular-nums">
                        <Star class="w-3 h-3 fill-current" />
                        {{ product.rating }}
                    </span>
                </div>

                <RouterLink
                    :to="`/product/${product.slug}`"
                    dir="ltr"
                    class="block text-start rtl:text-right font-bold text-xs sm:text-sm text-[#181A20] hover:text-[#FE831C] line-clamp-2 leading-snug transition-colors"
                >
                    {{ product.name }}
                </RouterLink>

                <div class="hidden sm:flex items-center gap-2 mt-2">
                    <span
                        v-if="product.servings"
                        dir="ltr"
                        class="px-2 py-0.5 rounded-md bg-[#F6F7F9] text-[11px] font-medium text-[#5C6370]"
                    >
                        {{ product.servings }}
                    </span>
                    <span
                        v-if="product.weight"
                        dir="ltr"
                        class="px-2 py-0.5 rounded-md bg-[#F6F7F9] text-[11px] font-medium text-[#5C6370]"
                    >
                        {{ product.weight }}
                    </span>
                </div>
            </div>

            <!-- Price & Add Button -->
            <div class="pt-2.5 sm:pt-3 border-t border-slate-100">
                <div class="mb-2 sm:mb-3">
                    <div class="text-sm sm:text-lg font-extrabold text-[#0D0F13] tabular-nums">
                        {{ formatPrice(product.price) }}
                    </div>
                    <div v-if="product.sale_price" class="flex items-center gap-1.5 text-[10px] sm:text-[11px]">
                        <span class="text-slate-600 line-through tabular-nums">
                            {{ formatPrice(product.regular_price) }}
                        </span>
                        <span class="hidden sm:inline text-emerald-700 font-bold tabular-nums">
                            {{ t('save') }} {{ formatPrice(product.savings_amount) }}
                        </span>
                    </div>
                </div>

                <button
                    type="button"
                    @click="product.options?.length ? (state.activeProduct = product) : addToCart(product, 1, true)"
                    class="w-full h-9 sm:h-10 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] text-white hover:text-[#0D0F13] font-bold text-[11px] sm:text-xs flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer transition-all active:scale-[0.97]"
                >
                    <ShoppingBag class="w-3.5 h-3.5" />
                    <span>{{ product.options?.length ? (state.lang === 'ar' ? 'اختر المواصفات' : 'Select Options') : t('addToCart') }}</span>
                </button>
            </div>
        </div>
    </article>
</template>
