<script setup>
import { RouterLink, useRoute } from 'vue-router';
import {
    Home,
    ShoppingBag,
    LayoutGrid,
    Layers,
    Store,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const route = useRoute();
const { state, cartCount } = useStore();

const isActive = (path) => {
    if (path === '/') return route.path === '/';
    return route.path.startsWith(path);
};
</script>

<template>
    <nav
        aria-label="Mobile App Navigation"
        class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-[#0D0F13]/96 backdrop-blur-xl border-t border-white/10 pb-safe shadow-[0_-10px_30px_rgba(0,0,0,0.35)]"
    >
        <div class="grid grid-cols-5 h-16 items-center px-1.5">
            <RouterLink
                to="/"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition-colors"
                :class="isActive('/') ? 'text-[#FE831C]' : 'text-slate-400'"
            >
                <Home class="w-5 h-5" />
                <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'الرئيسية' : 'Home' }}</span>
            </RouterLink>

            <RouterLink
                to="/shop"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition-colors"
                :class="isActive('/shop') ? 'text-[#FE831C]' : 'text-slate-400'"
            >
                <Store class="w-5 h-5" />
                <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'المتجر' : 'Shop' }}</span>
            </RouterLink>

            <RouterLink
                to="/stack-builder"
                class="flex flex-col items-center justify-center -mt-4"
            >
                <span
                    class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-[0_8px_20px_rgba(254,131,28,0.45)] border-2 border-[#0D0F13] transition-transform active:scale-95"
                    :class="isActive('/stack-builder') ? 'bg-white text-[#0D0F13]' : 'bg-[#FE831C] text-[#0D0F13]'"
                >
                    <Layers class="w-5 h-5 stroke-[2.5]" />
                </span>
                <span class="text-[10px] font-extrabold mt-0.5" :class="isActive('/stack-builder') ? 'text-white' : 'text-[#FE831C]'">
                    {{ state.lang === 'ar' ? 'كورسك' : 'Stack' }}
                </span>
            </RouterLink>

            <RouterLink
                to="/categories"
                class="flex flex-col items-center justify-center gap-1 py-1 rounded-xl transition-colors"
                :class="isActive('/categories') ? 'text-[#FE831C]' : 'text-slate-400'"
            >
                <LayoutGrid class="w-5 h-5" />
                <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'الأقسام' : 'Categories' }}</span>
            </RouterLink>

            <button
                type="button"
                @click="state.cartOpen = true"
                class="relative flex flex-col items-center justify-center gap-1 py-1 rounded-xl cursor-pointer transition-colors"
                :class="state.cartOpen ? 'text-[#FE831C]' : 'text-slate-400'"
            >
                <div class="relative">
                    <ShoppingBag class="w-5 h-5" />
                    <span
                        v-if="cartCount > 0"
                        class="absolute -top-1.5 -end-2.5 min-w-4.5 h-4.5 px-1 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold flex items-center justify-center tabular-nums"
                    >
                        {{ cartCount }}
                    </span>
                </div>
                <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'السلة' : 'Cart' }}</span>
            </button>
        </div>
    </nav>
</template>
