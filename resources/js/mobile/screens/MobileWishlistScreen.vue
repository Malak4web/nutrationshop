<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Heart, ShoppingBag } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';
import MobileProductTile from '../components/MobileProductTile.vue';

const { state, addToCart } = useStore();

const items = computed(() =>
    state.products.filter((p) => state.wishlist.includes(p.id))
);

const addAll = () => {
    items.value.forEach((p, idx) => addToCart(p, 1, idx === items.value.length - 1));
};
</script>

<template>
    <div class="p-4 space-y-4">
        <div v-if="items.length" class="flex items-center justify-between">
            <span class="text-xs font-bold text-[#5C6370]">{{ items.length }} {{ state.lang === 'ar' ? 'منتج محفوظ' : 'saved items' }}</span>
            <button type="button" @click="addAll" class="h-9 px-4 rounded-full bg-[#FE831C] text-[#0D0F13] text-xs font-extrabold flex items-center gap-1.5">
                <ShoppingBag class="w-3.5 h-3.5" />
                <span>{{ state.lang === 'ar' ? 'أضف الكل للسلة' : 'Add All' }}</span>
            </button>
        </div>

        <div v-if="items.length" class="grid grid-cols-2 gap-3">
            <MobileProductTile v-for="p in items" :key="p.id" :product="p" />
        </div>

        <div v-else class="bg-white rounded-[24px] p-12 text-center space-y-3 border border-slate-100">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center">
                <Heart class="w-7 h-7" />
            </div>
            <p class="font-bold text-sm text-[#0D0F13]">{{ state.lang === 'ar' ? 'المفضلة فارغة حالياً' : 'Your wishlist is empty' }}</p>
            <RouterLink to="/shop" class="inline-flex h-10 px-5 rounded-full bg-[#0D0F13] text-white text-xs font-bold items-center">
                {{ state.lang === 'ar' ? 'تصفح المتجر' : 'Explore Store' }}
            </RouterLink>
        </div>
    </div>
</template>
