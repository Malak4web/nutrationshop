<script setup>
import { ref, computed } from 'vue';
import { RouterLink, useRouter, useRoute } from 'vue-router';
import {
    Search,
    ShoppingBag,
    Phone,
    Truck,
    ArrowLeftRight,
    ShieldCheck,
    Globe,
    X,
    Heart,
    Plus,
    Layers,
    PackageSearch,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const router = useRouter();
const route = useRoute();
const { state, t, formatPrice, toggleLang, addToCart, cartCount, cartTotal } = useStore();

const searchQuery = ref('');
const searchFocused = ref(false);

const quickResults = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (q.length < 2) return [];
    return state.products
        .filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.brand && p.brand.toLowerCase().includes(q)) ||
                (p.category?.name && p.category.name.toLowerCase().includes(q))
        )
        .slice(0, 6);
});

const handlePickProduct = (product) => {
    searchFocused.value = false;
    router.push(`/product/${product.slug}`);
};

const handleSearchEnter = () => {
    searchFocused.value = false;
    router.push({ path: '/shop', query: searchQuery.value.trim() ? { q: searchQuery.value.trim() } : {} });
};

const navLinks = computed(() => [
    { to: '/', label: state.lang === 'ar' ? 'الرئيسية' : 'Home' },
    { to: '/shop', label: state.lang === 'ar' ? 'المتجر الكامل' : 'Shop All' },
    { to: '/categories', label: state.lang === 'ar' ? 'التصنيفات' : 'Categories' },
    { to: '/stack-builder', label: state.lang === 'ar' ? 'صمّم كورسك (-10%)' : 'Stack Builder (-10%)', highlight: true },
    { to: '/track-order', label: state.lang === 'ar' ? 'تتبع طلبك' : 'Track Order' },
    { to: '/contact', label: state.lang === 'ar' ? 'الدعم والضمان' : 'Support & Guarantee' },
]);
</script>

<template>
    <header class="sticky top-0 z-40">
        <!-- Top Announcement Strip -->
        <div class="bg-[#0D0F13] text-white border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2 truncate">
                    <Truck class="w-3.5 h-3.5 text-[#FE831C] shrink-0" />
                    <span class="font-medium tracking-wide truncate">{{ t('topShipping') }}</span>
                </div>
                <div class="hidden md:flex items-center gap-5 shrink-0">
                    <a
                        :href="`tel:${state.store.phone.replace(/\s+/g, '')}`"
                        class="flex items-center gap-1.5 text-white/80 hover:text-[#FE831C] transition-colors"
                    >
                        <Phone class="w-3.5 h-3.5 text-[#FE831C]" />
                        <span class="tabular-nums font-semibold">{{ state.store.phone }}</span>
                        <span class="text-white/50">· {{ t('support24') }}</span>
                    </a>
                    <span class="flex items-center gap-1.5 text-[#6EA2FF] font-medium">
                        <ShieldCheck class="w-3.5 h-3.5" />
                        {{ t('allEgypt') }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Main Header Bar -->
        <div class="bg-white/95 backdrop-blur-md border-b border-slate-200/80">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 sm:h-20 flex items-center justify-between gap-3 sm:gap-6">
                <!-- Brand Logo -->
                <RouterLink to="/" class="flex items-center gap-3 shrink-0 group">
                    <img
                        :src="state.store.logo"
                        alt="Nutrition Shop Logo"
                        class="h-12 sm:h-14 w-auto object-contain transition-transform duration-300 group-hover:scale-105"
                    />
                    <div class="hidden xl:block leading-tight">
                        <div class="font-display font-extrabold text-xl tracking-tight text-[#0D0F13]">
                            NUTRITION <span class="text-[#FE831C]">SHOP</span>
                        </div>
                        <div class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#5C6370]">
                            {{ state.lang === 'ar' ? state.store.tagline_ar : state.store.tagline }}
                        </div>
                    </div>
                </RouterLink>

                <!-- Instant Live Search -->
                <div class="relative flex-1 max-w-xl">
                    <div class="relative flex items-center">
                        <Search class="w-4 h-4 text-slate-400 absolute start-3.5 pointer-events-none" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            :placeholder="t('searchPlaceholder')"
                            @focus="searchFocused = true"
                            @keydown.enter="handleSearchEnter"
                            class="w-full h-11 ps-10 pe-10 rounded-xl bg-[#F4F6FA] border border-slate-200/90 text-sm text-[#181A20] placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#FE831C] focus:ring-2 focus:ring-[#FE831C]/20 transition-all"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            class="absolute end-3 text-slate-400 hover:text-slate-700 cursor-pointer"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>

                    <div
                        v-if="searchFocused && quickResults.length > 0"
                        class="absolute top-full mt-2 inset-x-0 bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden z-50"
                    >
                        <div class="p-2 divide-y divide-slate-100">
                            <div
                                v-for="item in quickResults"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 p-2.5 hover:bg-[#F6F7F9] rounded-xl transition-colors"
                            >
                                <button
                                    type="button"
                                    @click="handlePickProduct(item)"
                                    class="flex items-center gap-3 flex-1 min-w-0 text-start cursor-pointer"
                                >
                                    <img
                                        :src="item.display_image"
                                        :alt="item.name"
                                        class="w-11 h-11 rounded-lg object-contain bg-white border border-slate-100 p-1 shrink-0"
                                    />
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-[#181A20] truncate">{{ item.name }}</div>
                                        <div class="text-[11px] text-[#5C6370] flex items-center gap-2 mt-0.5">
                                            <span>{{ item.brand }}</span>
                                            <span class="font-bold text-[#FE831C] tabular-nums">{{ formatPrice(item.price) }}</span>
                                        </div>
                                    </div>
                                </button>
                                <button
                                    type="button"
                                    @click="addToCart(item, 1, false)"
                                    class="w-8 h-8 rounded-lg bg-[#FE831C] hover:bg-[#E06B0A] text-white flex items-center justify-center shrink-0 cursor-pointer"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="handleSearchEnter"
                            class="w-full py-2.5 bg-[#E1EBFF] hover:bg-[#d3e2ff] text-[#1C61E7] text-xs font-semibold cursor-pointer"
                        >
                            View all matches in Shop →
                        </button>
                    </div>
                    <div v-if="searchFocused && quickResults.length > 0" @click="searchFocused = false" class="fixed inset-0 z-40" />
                </div>

                <!-- Right Storefront Controls (NO Admin button here!) -->
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="toggleLang"
                        class="h-10 px-3 rounded-xl bg-[#E1EBFF] hover:bg-[#d4e3ff] text-[#1C61E7] text-xs font-bold flex items-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <Globe class="w-3.5 h-3.5" />
                        <span>{{ state.lang === 'en' ? 'عربي' : 'EN' }}</span>
                    </button>

                    <RouterLink
                        to="/wishlist"
                        class="relative h-10 w-10 rounded-xl border border-slate-200 hover:border-rose-400 text-slate-700 hover:text-rose-500 flex items-center justify-center transition-colors"
                        title="Wishlist"
                    >
                        <Heart class="w-4 h-4" />
                        <span
                            v-if="state.wishlist.length"
                            class="absolute -top-1.5 -end-1.5 min-w-5 h-5 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center tabular-nums"
                        >
                            {{ state.wishlist.length }}
                        </span>
                    </RouterLink>

                    <button
                        type="button"
                        @click="state.compareOpen = true"
                        class="relative h-10 w-10 rounded-xl border border-slate-200 hover:border-[#1C61E7] text-slate-700 hover:text-[#1C61E7] flex items-center justify-center cursor-pointer transition-colors"
                        :title="t('compare')"
                    >
                        <ArrowLeftRight class="w-4 h-4" />
                        <span
                            v-if="state.compareIds.length"
                            class="absolute -top-1.5 -end-1.5 min-w-5 h-5 px-1 rounded-full bg-[#1C61E7] text-white text-[10px] font-bold flex items-center justify-center tabular-nums"
                        >
                            {{ state.compareIds.length }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="state.cartOpen = true"
                        class="h-10 sm:h-11 px-3.5 sm:px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-white font-bold text-xs sm:text-sm flex items-center gap-2 shadow-[0_6px_18px_rgba(254,131,28,0.32)] cursor-pointer transition-all"
                    >
                        <div class="relative">
                            <ShoppingBag class="w-4 h-4" />
                            <span
                                v-if="cartCount > 0"
                                class="absolute -top-2 -end-2 min-w-4.5 h-4.5 px-1 rounded-full bg-[#0D0F13] text-white text-[10px] font-extrabold flex items-center justify-center tabular-nums"
                            >
                                {{ cartCount }}
                            </span>
                        </div>
                        <span class="hidden md:inline tabular-nums">{{ formatPrice(cartTotal) }}</span>
                    </button>
                </div>
            </div>

            <!-- Dedicated Multi-Page Navigation Strip -->
            <nav class="bg-[#E1EBFF]/60 border-t border-slate-200/70">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-11 flex items-center gap-1 sm:gap-2 overflow-x-auto">
                    <RouterLink
                        v-for="link in navLinks"
                        :key="link.to"
                        :to="link.to"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold whitespace-nowrap flex items-center gap-1.5 transition-colors"
                        :class="
                            route.path === link.to || (link.to !== '/' && route.path.startsWith(link.to))
                                ? 'bg-[#0D0F13] text-white'
                                : link.highlight
                                    ? 'text-[#E06B0A] hover:bg-white'
                                    : 'text-[#181A20] hover:bg-white hover:text-[#1C61E7]'
                        "
                    >
                        <Layers v-if="link.to === '/stack-builder'" class="w-3.5 h-3.5" />
                        <PackageSearch v-else-if="link.to === '/track-order'" class="w-3.5 h-3.5" />
                        <span>{{ link.label }}</span>
                    </RouterLink>
                </div>
            </nav>
        </div>
    </header>
</template>
