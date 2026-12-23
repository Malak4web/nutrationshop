<script setup>
import { RouterLink } from 'vue-router';
import { Plus, Heart, Star } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';

defineProps({
    product: { type: Object, required: true },
});

const { state, formatPrice, addToCart, toggleWishlist } = useStore();
</script>

<template>
    <article class="bg-white rounded-[20px] overflow-hidden shadow-[0_2px_12px_rgba(13,15,19,0.05)] border border-slate-100 flex flex-col">
        <!-- App-Style Square Image with Floating Heart & Quick-Add (+) -->
        <div
            class="relative aspect-square overflow-hidden"
            :class="product.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-[#F7F8FA] p-3.5'"
        >
            <!-- Discount Pill -->
            <span
                v-if="product.discount_percent > 0"
                dir="ltr"
                class="absolute top-2.5 start-2.5 z-10 px-2 py-0.5 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold tabular-nums shadow-sm"
            >
                -{{ product.discount_percent }}%
            </span>

            <!-- Floating Heart -->
            <button
                type="button"
                @click.prevent="toggleWishlist(product.id)"
                :aria-label="state.lang === 'ar' ? `حفظ ${product.name} في المفضلة` : `Save ${product.name} to wishlist`"
                class="absolute top-2.5 end-2.5 z-10 w-7.5 h-7.5 rounded-full bg-white/90 backdrop-blur-sm flex items-center justify-center shadow-sm active:scale-90 transition-transform"
                :class="state.wishlist.includes(product.id) ? 'text-rose-600' : 'text-slate-600'"
            >
                <Heart class="w-3.5 h-3.5" :class="{ 'fill-current': state.wishlist.includes(product.id) }" />
            </button>

            <RouterLink :to="`/product/${product.slug}`" class="block w-full h-full">
                <img
                    :src="product.display_image"
                    :alt="product.name"
                    loading="lazy"
                    class="w-full h-full"
                    :class="product.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                />
            </RouterLink>

            <!-- Native Floating (+) Quick-Add Circle -->
            <button
                type="button"
                @click.prevent="product.options?.length ? (state.activeProduct = product) : addToCart(product, 1, false)"
                aria-label="Quick Add"
                class="absolute bottom-2.5 end-2.5 z-10 w-9 h-9 rounded-full bg-[#FE831C] text-[#0D0F13] flex items-center justify-center shadow-[0_6px_16px_rgba(254,131,28,0.45)] active:scale-90 transition-transform"
            >
                <Plus class="w-5 h-5 stroke-[2.75]" />
            </button>
        </div>

        <!-- Clean Minimal App Metadata -->
        <RouterLink :to="`/product/${product.slug}`" class="p-3 flex-1 flex flex-col justify-between gap-1.5">
            <div>
                <div class="flex items-center justify-between gap-1">
                    <span dir="ltr" class="text-[10px] font-bold uppercase tracking-wide text-[#1C61E7] truncate">
                        {{ product.brand }}
                    </span>
                    <span dir="ltr" class="flex items-center gap-0.5 text-[10px] font-bold text-amber-700 shrink-0 tabular-nums">
                        <Star class="w-2.5 h-2.5 fill-current" />
                        {{ product.rating }}
                    </span>
                </div>
                <h3 dir="ltr" class="text-xs font-bold text-[#0D0F13] rtl:text-right line-clamp-2 leading-snug mt-0.5">
                    {{ product.name }}
                </h3>
            </div>

            <div class="flex items-baseline gap-1.5 pt-1">
                <span class="text-sm font-extrabold text-[#0D0F13] tabular-nums">
                    {{ formatPrice(product.price) }}
                </span>
                <span
                    v-if="product.sale_price"
                    class="text-[10px] text-slate-600 line-through tabular-nums"
                >
                    {{ formatPrice(product.regular_price) }}
                </span>
            </div>
        </RouterLink>
    </article>
</template>
