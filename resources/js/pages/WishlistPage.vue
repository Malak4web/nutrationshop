<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Heart, ShoppingBag } from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import ProductCard from '../components/ProductCard.vue';

const { state, addToCart } = useStore();

const wishlistedProducts = computed(() =>
    state.products.filter((p) => state.wishlist.includes(p.id))
);

const addAllToCart = () => {
    wishlistedProducts.value.forEach((p, idx) =>
        addToCart(p, 1, idx === wishlistedProducts.value.length - 1)
    );
};
</script>

<template>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="font-display font-extrabold text-4xl text-[#0D0F13] uppercase">
                    Saved Wishlist ({{ wishlistedProducts.length }})
                </h1>
                <p class="text-sm text-[#5C6370] mt-1">Your saved formulas ready for your next training cycle.</p>
            </div>
            <button
                v-if="wishlistedProducts.length"
                type="button"
                @click="addAllToCart"
                class="h-11 px-5 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs sm:text-sm flex items-center gap-2 cursor-pointer self-start"
            >
                <ShoppingBag class="w-4 h-4" />
                <span>Add All to Cart</span>
            </button>
        </div>

        <div v-if="wishlistedProducts.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <ProductCard v-for="p in wishlistedProducts" :key="p.id" :product="p" />
        </div>

        <div v-else class="bg-white rounded-3xl border border-slate-200 p-16 text-center space-y-4">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center">
                <Heart class="w-8 h-8" />
            </div>
            <h2 class="font-bold text-xl text-[#0D0F13]">Your wishlist is empty</h2>
            <p class="text-sm text-[#5C6370]">Tap the heart icon on any supplement to save it here.</p>
            <RouterLink
                to="/shop"
                class="inline-flex h-11 px-6 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] text-white hover:text-[#0D0F13] font-bold text-sm items-center transition-colors"
            >
                Explore Supplements
            </RouterLink>
        </div>
    </div>
</template>
