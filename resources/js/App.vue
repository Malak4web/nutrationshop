<script setup>
import { onMounted, computed, defineAsyncComponent } from 'vue';
import { RouterLink, RouterView, useRoute } from 'vue-router';
import {
    MessageCircle,
    Phone,
    Truck,
    ShieldCheck,
    CheckCircle2,
} from 'lucide-vue-next';
import { useStore } from './store/useStore';
import { useViewport } from './composables/useViewport';
import Navbar from './components/Navbar.vue';

const ProductModal = defineAsyncComponent(() => import('./components/ProductModal.vue'));
const CartDrawer = defineAsyncComponent(() => import('./components/CartDrawer.vue'));
const CompareModal = defineAsyncComponent(() => import('./components/CompareModal.vue'));
const MobileAppShell = defineAsyncComponent(() => import('./mobile/MobileAppShell.vue'));

const route = useRoute();
const { state, bootstrap, buildWhatsAppOrderUrl } = useStore();
const { isMobile } = useViewport();

const isAdminLayout = computed(() => route.meta.layout === 'admin');

onMounted(() => {
    bootstrap();
});
</script>

<template>
    <!-- 1. COMPLETELY ISOLATED ADMIN PORTAL -->
    <template v-if="isAdminLayout">
        <RouterView />
    </template>

    <!-- 2. COMPLETELY INDEPENDENT NATIVE MOBILE APP DESIGN (< 768px) -->
    <template v-else-if="isMobile">
        <MobileAppShell />
        <ProductModal />
        <CartDrawer />
    </template>

    <!-- 3. DESKTOP FLAGSHIP STOREFRONT (>= 768px) -->
    <div v-else class="min-h-screen flex flex-col">
        <Navbar />

        <main class="flex-1">
            <RouterView />
        </main>

        <!-- Flagship Desktop Footer -->
        <footer class="bg-[#0D0F13] text-slate-300 border-t border-white/10 mt-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-12 gap-8">
                <div class="md:col-span-4 space-y-4">
                    <div class="flex items-center gap-3">
                        <img
                            :src="state.store.logo"
                            alt="Nutrition Shop"
                            width="56"
                            height="56"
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
                        {{ state.lang === 'ar'
                            ? 'المتجر الرائد للمكملات الغذائية الأصلية في مصر. منتجات مختومة 100% من أكبر البراندات العالمية والمحلية مع شحن سريع لجميع محافظات مصر.'
                            : "Egypt's high-performance sports nutrition flagship. 100% authentic, factory-sealed international and local supplements shipped fast to all 27 Egyptian governorates." }}
                    </p>
                </div>

                <div class="md:col-span-3 space-y-2.5">
                    <h2 class="font-display font-bold text-lg text-white uppercase">
                        {{ state.lang === 'ar' ? 'صفحات المتجر' : 'Store Pages' }}
                    </h2>
                    <ul class="space-y-1 text-xs">
                        <li><RouterLink to="/shop" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'تصفح كل المكملات' : 'Shop All Supplements' }}</RouterLink></li>
                        <li><RouterLink to="/categories" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'كل التصنيفات' : 'All Categories' }}</RouterLink></li>
                        <li><RouterLink to="/brands" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'البراندات الأصلية' : 'Authentic Brands' }}</RouterLink></li>
                        <li><RouterLink to="/guides" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'أدلة الشراء والمقارنات' : 'Buying Guides & Comparisons' }}</RouterLink></li>
                        <li><RouterLink to="/calculator" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'حاسبة البروتين والكرياتين' : 'Protein & Creatine Calculator' }}</RouterLink></li>
                        <li><RouterLink to="/stack-builder" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'صمّم كورسك (-10%)' : 'Stack Builder (-10%)' }}</RouterLink></li>
                        <li><RouterLink to="/track-order" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'تتبع طلبك' : 'Track Your Order' }}</RouterLink></li>
                        <li><RouterLink to="/return-policy" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'سياسة الاسترجاع والاستبدال' : 'Return & Refund Policy' }}</RouterLink></li>
                        <li><RouterLink to="/contact" class="inline-flex items-center min-h-6 py-0.5 hover:text-[#FE831C] transition-colors">{{ state.lang === 'ar' ? 'الدعم والضمان' : 'Authenticity & Support' }}</RouterLink></li>
                    </ul>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <h2 class="font-display font-bold text-lg text-white uppercase">
                        {{ state.lang === 'ar' ? 'خدمة العملاء' : 'Customer Care' }}
                    </h2>
                    <a
                        :href="`tel:${state.store.phone.replace(/\s+/g, '')}`"
                        class="flex items-center gap-2 text-sm font-bold text-[#FE831C] hover:underline tabular-nums"
                    >
                        <Phone class="w-4 h-4" />
                        <span dir="ltr">{{ state.store.phone }}</span>
                    </a>
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <Truck class="w-4 h-4 text-[#1C61E7] shrink-0" />
                        <span>{{ state.lang === 'ar' ? 'توصيل نفس اليوم القاهرة والجيزة · 24–48 ساعة لكل مصر' : 'Same-day Cairo & Giza · 24–48h All Egypt' }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <ShieldCheck class="w-4 h-4 text-emerald-400 shrink-0" />
                        <span>{{ state.lang === 'ar' ? 'أصلي ومختوم 100% · دفع عند الاستلام' : '100% Sealed Originals · Cash on Delivery' }}</span>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-3">
                    <h2 class="font-display font-bold text-lg text-white uppercase">
                        {{ state.lang === 'ar' ? 'أكواد الخصم' : 'Promo Codes' }}
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/10 text-xs font-bold text-[#FE831C]">NS10</span>
                        <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/10 text-xs font-bold text-white">STRENGTH15</span>
                        <span class="px-2.5 py-1 rounded-lg bg-white/8 border border-white/10 text-xs font-bold text-white">STACK10</span>
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-xs text-slate-400">
                © {{ new Date().getFullYear() }} NUTRITION SHOP (nutritionshop4me.com) — {{ state.lang === 'ar' ? 'جميع الحقوق محفوظة' : 'All rights reserved.' }}
            </div>
        </footer>

        <ProductModal />
        <CartDrawer />
        <CompareModal />

        <a
            :href="buildWhatsAppOrderUrl('Hello Nutrition Shop! I need help choosing the right supplement stack.')"
            target="_blank"
            rel="noopener"
            class="fixed bottom-5 end-5 z-30 h-13 px-4 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-[#0D0F13] font-extrabold text-xs shadow-[0_10px_28px_rgba(37,211,102,0.4)] flex items-center gap-2 transition-transform hover:scale-105"
        >
            <MessageCircle class="w-5 h-5" />
            <span>{{ state.lang === 'ar' ? 'مساعد المكملات' : 'WhatsApp Coach' }}</span>
        </a>
    </div>

    <!-- Global Toast Stack -->
    <div class="fixed top-18 md:top-auto md:bottom-5 start-4 end-4 md:end-auto md:start-5 z-50 space-y-2 pointer-events-none flex flex-col items-center md:items-start">
        <div
            v-for="toast in state.toasts"
            :key="toast.id"
            class="px-4 py-3 rounded-2xl shadow-2xl text-xs font-bold flex items-center gap-2 pointer-events-auto border"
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
