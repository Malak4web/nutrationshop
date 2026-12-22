<script setup>
import { onMounted, computed } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import {
    MessageCircle,
    Phone,
    Truck,
    ShieldCheck,
    CheckCircle2,
} from 'lucide-vue-next';
import { useStore } from './store/useStore';
import Navbar from './components/Navbar.vue';
import ProductModal from './components/ProductModal.vue';
import CartDrawer from './components/CartDrawer.vue';
import CompareModal from './components/CompareModal.vue';

const route = useRoute();
const { state, bootstrap, buildWhatsAppOrderUrl } = useStore();

const isAdminLayout = computed(() => route.meta.layout === 'admin');

onMounted(() => {
    bootstrap();
});
</script>

<template>
    <!-- COMPLETELY ISOLATED ADMIN LAYOUT -->
    <template v-if="isAdminLayout">
        <RouterView />
    </template>

    <!-- PUBLIC STOREFRONT LAYOUT -->
    <div v-else class="min-h-screen flex flex-col">
        <Navbar />

        <main class="flex-1">
            <RouterView />
        </main>

        <!-- Flagship Footer -->
        <footer class="bg-[#0D0F13] text-slate-300 border-t border-white/10 mt-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-12 gap-8">
                <div class="md:col-span-4 space-y-4">
                    <div class="flex items-center gap-3">
                        <img
                            :src="state.store.logo"
                            alt="Nutrition Shop"
                            class="h-14 w-auto bg-white rounded-xl p-1.5"
                        />
                        <div>
                            <div class="font-display font-extrabold text-2xl text-white">
                                NUTRITION <span class="text-[#FE831C]">SHOP</span>
                            </div>
                            <div class="text-xs text-slate-400 uppercase tracking-widest">
                                {{ state.store.tagline }}
                            </div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-sm">
                        Egypt's high-performance sports nutrition flagship. 100% authentic, factory-sealed international and local supplements shipped fast to all 27 Egyptian governorates.
                    </p>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <h4 class="font-display font-bold text-lg text-white uppercase">Store Pages</h4>
                    <ul class="space-y-1.5 text-xs">
                        <li><RouterLink to="/shop" class="hover:text-[#FE831C] transition-colors">Shop All Supplements</RouterLink></li>
                        <li><RouterLink to="/categories" class="hover:text-[#FE831C] transition-colors">All Categories</RouterLink></li>
                        <li><RouterLink to="/stack-builder" class="hover:text-[#FE831C] transition-colors">Stack Builder (-10%)</RouterLink></li>
                        <li><RouterLink to="/track-order" class="hover:text-[#FE831C] transition-colors">Track Your Order</RouterLink></li>
                        <li><RouterLink to="/wishlist" class="hover:text-[#FE831C] transition-colors">Saved Wishlist</RouterLink></li>
                        <li><RouterLink to="/contact" class="hover:text-[#FE831C] transition-colors">Authenticity & Support</RouterLink></li>
                    </ul>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <h4 class="font-display font-bold text-lg text-white uppercase">Customer Care</h4>
                    <a
                        :href="`tel:${state.store.phone.replace(/\s+/g, '')}`"
                        class="flex items-center gap-2 text-sm font-bold text-[#FE831C] hover:underline tabular-nums"
                    >
                        <Phone class="w-4 h-4" />
                        {{ state.store.phone }}
                    </a>
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <Truck class="w-4 h-4 text-[#1C61E7]" />
                        <span>Same-day Cairo & Giza · 24–48h All Egypt</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <ShieldCheck class="w-4 h-4 text-emerald-400" />
                        <span>100% Sealed Originals · Cash on Delivery</span>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-3">
                    <h4 class="font-display font-bold text-lg text-white uppercase">Promo Codes</h4>
                    <div class="flex flex-wrap gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/10 text-xs font-bold text-[#FE831C]">NS10</span>
                        <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/10 text-xs font-bold text-white">STRENGTH15</span>
                        <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/10 text-xs font-bold text-white">STACK10</span>
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-xs text-slate-500">
                © {{ new Date().getFullYear() }} NUTRITION SHOP (nutritionshop4me.com) — Powered by Laravel + Vue 3 + MySQL.
            </div>
        </footer>

        <ProductModal />
        <CartDrawer />
        <CompareModal />

        <a
            :href="buildWhatsAppOrderUrl('Hello Nutrition Shop! I need help choosing the right supplement stack.')"
            target="_blank"
            rel="noopener"
            class="fixed bottom-5 end-5 z-30 h-13 px-4 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-white font-bold text-xs shadow-[0_10px_28px_rgba(37,211,102,0.4)] flex items-center gap-2 transition-transform hover:scale-105"
        >
            <MessageCircle class="w-5 h-5" />
            <span class="hidden sm:inline">WhatsApp Coach</span>
        </a>
    </div>

    <!-- Global Toast Stack -->
    <div class="fixed bottom-5 start-5 z-50 space-y-2 pointer-events-none">
        <div
            v-for="toast in state.toasts"
            :key="toast.id"
            class="px-4 py-3 rounded-xl shadow-2xl text-xs font-bold flex items-center gap-2 pointer-events-auto border"
            :class="
                toast.tone === 'error'
                    ? 'bg-rose-600 text-white border-rose-500'
                    : 'bg-[#0D0F13] text-white border-[#FE831C]/50'
            "
        >
            <CheckCircle2 class="w-4 h-4 text-[#FE831C] shrink-0" />
            <span>{{ toast.text }}</span>
        </div>
    </div>
</template>
