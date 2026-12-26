<script setup>
import { ref, computed } from 'vue';
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router';
import {
    Home,
    Compass,
    LayoutGrid,
    Layers,
    PackageSearch,
    ShoppingBag,
    ChevronLeft,
    Search,
    Heart,
    Globe,
    MapPin,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import MobileSearchOverlay from './components/MobileSearchOverlay.vue';
import MobileHomeScreen from './screens/MobileHomeScreen.vue';
import MobileShopScreen from './screens/MobileShopScreen.vue';
import MobileCategoriesScreen from './screens/MobileCategoriesScreen.vue';
import MobileCategoryDetailScreen from './screens/MobileCategoryDetailScreen.vue';
import MobileProductScreen from './screens/MobileProductScreen.vue';
import MobileStackScreen from './screens/MobileStackScreen.vue';
import MobileTrackOrderScreen from './screens/MobileTrackOrderScreen.vue';
import MobileWishlistScreen from './screens/MobileWishlistScreen.vue';
import MobileContactScreen from './screens/MobileContactScreen.vue';

const route = useRoute();
const router = useRouter();
const { state, toggleLang, cartCount } = useStore();

const searchOpen = ref(false);

const isHome = computed(() => route.name === 'home');
const isPdp = computed(() => route.name === 'product-detail');
const isCheckoutFlow = computed(() => ['checkout', 'checkout-success'].includes(route.name));

const screenTitle = computed(() => {
    const ar = state.lang === 'ar';
    switch (route.name) {
        case 'shop': return ar ? 'استكشف المتجر' : 'Explore Store';
        case 'categories': return ar ? 'التصنيفات' : 'Categories';
        case 'category-detail': {
            const cat = state.categories.find((c) => c.slug === route.params.slug);
            return ar && cat?.name_ar ? cat.name_ar : (cat?.name || route.params.slug);
        }
        case 'brands': return ar ? 'البراندات الأصلية' : 'Authentic Brands';
        case 'brand-detail': return String(route.params.slug || '').replace(/-/g, ' ');
        case 'guides': return ar ? 'أدلة الشراء والمقارنات' : 'Buying Guides';
        case 'guide-detail': return ar ? 'دليل الشراء' : 'Buying Guide';
        case 'stack-builder': return ar ? 'صمّم كورسك (-10%)' : 'Stack Builder';
        case 'checkout': return ar ? 'إتمام الطلب والدفع' : 'Express Checkout';
        case 'checkout-success': return ar ? 'تم تأكيد الطلب' : 'Order Confirmed';
        case 'track-order': return ar ? 'تتبع طلبك' : 'Track Order';
        case 'wishlist': return ar ? 'المفضلة' : 'Wishlist';
        case 'contact': return ar ? 'الدعم والضمان' : 'Support & Guarantee';
        default: return 'NUTRITION SHOP';
    }
});

const isActive = (name) => {
    if (name === 'home') return route.name === 'home';
    if (name === 'categories') return ['categories', 'category-detail'].includes(route.name);
    return route.name === name;
};
</script>

<template>
    <div class="min-h-screen bg-[#F3F5F8] text-[#0D0F13] flex flex-col">
        <!-- NATIVE TOP APP BAR (Hidden on PDP because PDP has immersive edge-to-edge photo header!) -->
        <header
            v-if="!isPdp"
            class="sticky top-0 z-30 bg-white/92 backdrop-blur-xl border-b border-slate-200/70 px-4 h-15 flex items-center justify-between gap-2"
        >
            <!-- Home App Header -->
            <template v-if="isHome">
                <div class="flex items-center gap-2.5 min-w-0">
                    <img :src="state.store.logo" alt="Nutrition Shop" width="36" height="36" class="h-9 w-9 rounded-xl object-contain bg-[#F6F7F9] p-0.5 shrink-0" />
                    <div class="leading-tight min-w-0">
                        <div class="font-display font-extrabold text-sm text-[#0D0F13] truncate">
                            NUTRITION <span class="text-[#B84E00]">SHOP</span>
                        </div>
                        <div class="flex items-center gap-1 text-[10px] font-semibold text-[#5C6370]">
                            <MapPin class="w-3 h-3 text-[#FE831C] shrink-0" />
                            <span>{{ state.lang === 'ar' ? 'شحن سريع لكل مصر' : 'Express · All Egypt' }}</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    <RouterLink
                        to="/track-order"
                        class="w-9 h-9 rounded-full bg-[#F3F5F8] text-[#0D0F13] flex items-center justify-center active:scale-95"
                        :title="state.lang === 'ar' ? 'تتبع طلبك' : 'Track Order'"
                    >
                        <PackageSearch class="w-4 h-4" />
                    </RouterLink>
                    <button
                        type="button"
                        @click="toggleLang"
                        class="h-9 px-2.5 rounded-full bg-[#E1EBFF] text-[#154BB8] text-[11px] font-extrabold flex items-center gap-1 active:scale-95"
                    >
                        <Globe class="w-3.5 h-3.5" />
                        <span>{{ state.lang === 'en' ? 'عربي' : 'EN' }}</span>
                    </button>
                    <RouterLink
                        to="/wishlist"
                        :aria-label="state.lang === 'ar' ? 'المفضلة' : 'Wishlist'"
                        class="relative w-9 h-9 rounded-full bg-[#F3F5F8] text-[#0D0F13] flex items-center justify-center active:scale-95"
                    >
                        <Heart class="w-4.5 h-4.5" />
                        <span
                            v-if="state.wishlist.length"
                            class="absolute -top-0.5 -end-0.5 min-w-4 h-4 px-1 rounded-full bg-rose-500 text-white text-[9px] font-extrabold flex items-center justify-center tabular-nums"
                        >
                            {{ state.wishlist.length }}
                        </span>
                    </RouterLink>
                </div>
            </template>

            <!-- Inner Screen Native Back Header -->
            <template v-else>
                <button
                    type="button"
                    @click="router.back()"
                    class="w-9 h-9 rounded-full bg-[#F3F5F8] text-[#0D0F13] flex items-center justify-center active:scale-90 shrink-0"
                    aria-label="Back"
                >
                    <ChevronLeft class="w-5 h-5 rtl:rotate-180" />
                </button>
                <h1 class="font-display font-extrabold text-base text-[#0D0F13] truncate">
                    {{ screenTitle }}
                </h1>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        @click="searchOpen = true"
                        class="w-9 h-9 rounded-full bg-[#F3F5F8] text-[#0D0F13] flex items-center justify-center active:scale-90"
                    >
                        <Search class="w-4 h-4" />
                    </button>
                    <button
                        type="button"
                        @click="toggleLang"
                        class="h-9 px-2.5 rounded-full bg-[#E1EBFF] text-[#154BB8] text-[11px] font-extrabold"
                    >
                        {{ state.lang === 'en' ? 'عربي' : 'EN' }}
                    </button>
                </div>
            </template>
        </header>

        <!-- DEDICATED MOBILE SCREENS -->
        <main class="flex-1" :class="isPdp ? 'pb-24' : 'pb-24'">
            <MobileHomeScreen v-if="route.name === 'home'" @open-search="searchOpen = true" />
            <MobileShopScreen v-else-if="route.name === 'shop'" @open-search="searchOpen = true" />
            <MobileCategoriesScreen v-else-if="route.name === 'categories'" />
            <MobileCategoryDetailScreen v-else-if="route.name === 'category-detail'" />
            <MobileProductScreen v-else-if="route.name === 'product-detail'" />
            <MobileStackScreen v-else-if="route.name === 'stack-builder'" />
            <MobileTrackOrderScreen v-else-if="route.name === 'track-order'" />
            <MobileWishlistScreen v-else-if="route.name === 'wishlist'" />
            <MobileContactScreen v-else-if="route.name === 'contact'" />
            <RouterView v-else-if="['brands', 'brand-detail', 'guides', 'guide-detail', 'checkout', 'checkout-success'].includes(route.name)" />
            <MobileHomeScreen v-else @open-search="searchOpen = true" />
        </main>

        <!-- FLOATING NATIVE APP BOTTOM DOCK (Hidden on PDP & Checkout where dedicated CTAs take over cleanly!) -->
        <nav
            v-if="!isPdp && !isCheckoutFlow"
            aria-label="App Navigation"
            class="fixed bottom-3 inset-x-3 z-40 bg-[#0D0F13]/96 backdrop-blur-xl rounded-[26px] border border-white/12 shadow-[0_14px_36px_rgba(13,15,19,0.42)] px-2 py-2"
        >
            <div class="grid grid-cols-5 items-center">
                <RouterLink
                    to="/"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all"
                    :class="isActive('home') ? 'bg-white/10 text-[#FE831C]' : 'text-slate-400'"
                >
                    <Home class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'الرئيسية' : 'Home' }}</span>
                </RouterLink>

                <RouterLink
                    to="/categories"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all"
                    :class="isActive('categories') ? 'bg-white/10 text-[#FE831C]' : 'text-slate-400'"
                >
                    <LayoutGrid class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'التصنيفات' : 'Categories' }}</span>
                </RouterLink>

                <RouterLink
                    to="/shop"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all"
                    :class="isActive('shop') ? 'bg-white/10 text-[#FE831C]' : 'text-slate-400'"
                >
                    <Compass class="w-5 h-5" />
                    <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'المتجر' : 'Shop' }}</span>
                </RouterLink>

                <RouterLink
                    to="/stack-builder"
                    class="flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all"
                    :class="isActive('stack-builder') ? 'bg-[#FE831C] text-[#0D0F13]' : 'text-[#FE831C]'"
                >
                    <Layers class="w-5 h-5" />
                    <span class="text-[10px] font-extrabold">{{ state.lang === 'ar' ? 'كورسك' : 'Stack' }}</span>
                </RouterLink>

                <button
                    type="button"
                    @click="state.cartOpen = true"
                    class="relative flex flex-col items-center justify-center gap-0.5 py-1.5 rounded-2xl transition-all cursor-pointer"
                    :class="state.cartOpen ? 'bg-white/10 text-[#FE831C]' : 'text-slate-400'"
                >
                    <div class="relative">
                        <ShoppingBag class="w-5 h-5" />
                        <span
                            v-if="cartCount > 0"
                            class="absolute -top-1.5 -end-2 min-w-4.5 h-4.5 px-1 rounded-full bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold flex items-center justify-center tabular-nums"
                        >
                            {{ cartCount }}
                        </span>
                    </div>
                    <span class="text-[10px] font-bold">{{ state.lang === 'ar' ? 'السلة' : 'Bag' }}</span>
                </button>
            </div>
        </nav>

        <!-- Full-Screen Native Search Overlay -->
        <MobileSearchOverlay :open="searchOpen" @close="searchOpen = false" />
    </div>
</template>
