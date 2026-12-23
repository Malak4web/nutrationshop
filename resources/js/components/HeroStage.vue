<script setup>
import { ref, computed, watch } from 'vue';
import { RouterLink } from 'vue-router';
import {
    ArrowRight,
    Layers,
    ShieldCheck,
    Truck,
    CreditCard,
    ShoppingBag,
    Flame,
    CheckCircle2,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, t, formatPrice, addToCart } = useStore();

const activeIdx = ref(0);

const spotlightProducts = computed(() => {
    const list = state.featured.length ? state.featured : state.products.slice(0, 4);
    return list.slice(0, 4);
});

const activeSpotlight = computed(() => spotlightProducts.value[activeIdx.value] || null);

watch(spotlightProducts, () => {
    if (activeIdx.value >= spotlightProducts.value.length) activeIdx.value = 0;
});
</script>

<template>
    <section class="hero-mesh text-white relative overflow-hidden">
        <!-- Cinematic Editorial Studio Backdrop -->
        <img
            src="/images/studio/banner-editorial-lab.jpg"
            alt=""
            width="1200"
            height="675"
            fetchpriority="high"
            decoding="sync"
            class="absolute inset-0 w-full h-full object-cover opacity-22 mix-blend-luminosity pointer-events-none"
        />
        <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-[#0D0F13] via-[#0D0F13]/88 to-[#0D0F13]/65 pointer-events-none" />

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16">
            <div class="grid lg:grid-cols-12 gap-7 lg:gap-12 items-center">
                <div class="lg:col-span-6 space-y-4 sm:space-y-6">
                    <h1 class="font-display font-extrabold text-[2.35rem] sm:text-5xl lg:text-[4.2rem] leading-[0.95] tracking-tight uppercase">
                        <span class="block text-white">{{ t('heroTitle1') }}</span>
                        <span class="block text-[#FE831C]">{{ t('heroTitle2') }}</span>
                    </h1>

                    <p class="text-sm sm:text-lg text-slate-300 max-w-xl leading-relaxed">
                        {{ t('heroSub') }}
                    </p>

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3.5 pt-1">
                        <RouterLink
                            to="/shop"
                            class="h-12 sm:h-13 px-4 sm:px-7 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs sm:text-base flex items-center justify-center gap-2 shadow-[0_10px_28px_rgba(254,131,28,0.35)] transition-all active:scale-[0.97]"
                        >
                            <span>{{ t('shopNow') }}</span>
                            <ArrowRight class="w-4 h-4 rtl:rotate-180 shrink-0" />
                        </RouterLink>

                        <RouterLink
                            to="/stack-builder"
                            class="h-12 sm:h-13 px-4 sm:px-6 rounded-xl bg-white/10 hover:bg-white/16 border border-white/15 text-white font-bold text-xs sm:text-base flex items-center justify-center gap-2 transition-all active:scale-[0.97]"
                        >
                            <Layers class="w-4 h-4 text-[#FE831C] shrink-0" />
                            <span class="truncate">{{ t('buildStack') }}</span>
                        </RouterLink>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-5 border-t border-white/10">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center shrink-0">
                                <ShieldCheck class="w-4.5 h-4.5" />
                            </div>
                            <span class="text-xs font-semibold text-slate-200">{{ t('authenticBadge') }}</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-[#1C61E7]/20 text-[#6EA2FF] flex items-center justify-center shrink-0">
                                <Truck class="w-4.5 h-4.5" />
                            </div>
                            <span class="text-xs font-semibold text-slate-200">{{ t('fastDispatch') }}</span>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-lg bg-emerald-500/15 text-emerald-400 flex items-center justify-center shrink-0">
                                <CreditCard class="w-4.5 h-4.5" />
                            </div>
                            <span class="text-xs font-semibold text-slate-200">{{ t('codAvailable') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Right Interactive Product Spotlight Stage -->
                <div class="lg:col-span-6 min-h-[380px] sm:min-h-[430px]">
                    <div
                        v-if="activeSpotlight"
                        class="relative rounded-3xl bg-[#161920] border border-white/10 p-5 sm:p-7 shadow-[0_24px_64px_rgba(0,0,0,0.45)]"
                    >
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <RouterLink
                                v-if="activeSpotlight.category"
                                :to="`/categories/${activeSpotlight.category.slug}`"
                                class="px-3 py-1 rounded-full bg-[#FE831C]/15 text-[#FE831C] hover:bg-[#FE831C]/25 text-xs font-bold uppercase tracking-wider transition-colors"
                            >
                                {{ activeSpotlight.brand }} · {{ state.lang === 'ar' && activeSpotlight.category.name_ar ? activeSpotlight.category.name_ar : activeSpotlight.category.name }}
                            </RouterLink>
                            <span
                                v-if="activeSpotlight.discount_percent > 0"
                                dir="ltr"
                                class="px-3 py-1 rounded-full bg-[#FE831C] text-[#0D0F13] text-xs font-extrabold flex items-center gap-1 tabular-nums"
                            >
                                <Flame class="w-3.5 h-3.5" />
                                -{{ activeSpotlight.discount_percent }}%
                            </span>
                        </div>

                        <div class="grid sm:grid-cols-12 gap-5 items-center">
                            <div class="sm:col-span-6">
                                <RouterLink
                                    :to="`/product/${activeSpotlight.slug}`"
                                    class="w-full aspect-square rounded-2xl flex items-center justify-center group overflow-hidden border border-white/10"
                                    :class="activeSpotlight.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-white p-5'"
                                >
                                    <img
                                        :src="activeSpotlight.display_image"
                                        :alt="activeSpotlight.name"
                                        width="400"
                                        height="400"
                                        fetchpriority="high"
                                        class="w-full h-full transition-transform duration-500 group-hover:scale-106"
                                        :class="activeSpotlight.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                                    />
                                </RouterLink>
                            </div>

                            <div class="sm:col-span-6 space-y-4">
                                <RouterLink
                                    :to="`/product/${activeSpotlight.slug}`"
                                    class="block font-display font-bold text-2xl sm:text-3xl leading-tight text-white hover:text-[#FE831C] transition-colors"
                                >
                                    {{ activeSpotlight.name }}
                                </RouterLink>

                                <ul v-if="activeSpotlight.highlights?.length" class="space-y-1.5">
                                    <li
                                        v-for="(h, i) in activeSpotlight.highlights.slice(0, 3)"
                                        :key="i"
                                        class="flex items-center gap-2 text-xs text-slate-300"
                                    >
                                        <CheckCircle2 class="w-3.5 h-3.5 text-[#FE831C] shrink-0" />
                                        <span>{{ h }}</span>
                                    </li>
                                </ul>

                                <div class="pt-2 border-t border-white/10">
                                    <div class="flex items-baseline gap-2.5">
                                        <span class="text-2xl sm:text-3xl font-extrabold text-[#FE831C] tabular-nums">
                                            {{ formatPrice(activeSpotlight.price) }}
                                        </span>
                                        <span
                                            v-if="activeSpotlight.sale_price"
                                            class="text-sm text-slate-400 line-through tabular-nums"
                                        >
                                            {{ formatPrice(activeSpotlight.regular_price) }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        @click="addToCart(activeSpotlight, 1, true)"
                                        class="mt-3 w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 cursor-pointer transition-all"
                                    >
                                        <ShoppingBag class="w-4 h-4" />
                                        <span>{{ t('addToCart') }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-4 gap-2.5 mt-5 pt-4 border-t border-white/10">
                            <button
                                v-for="(item, idx) in spotlightProducts"
                                :key="item.id"
                                type="button"
                                @click="activeIdx = idx"
                                class="p-2 rounded-xl border text-start flex items-center gap-2 cursor-pointer transition-all"
                                :class="
                                    activeIdx === idx
                                        ? 'bg-white/12 border-[#FE831C]'
                                        : 'bg-white/4 border-white/8 hover:bg-white/8'
                                "
                            >
                                <img
                                    :src="item.display_image"
                                    :alt="item.name"
                                    class="w-9 h-9 rounded-lg bg-white object-contain p-0.5 shrink-0"
                                />
                                <div class="min-w-0 hidden sm:block">
                                    <div class="text-[11px] font-bold text-white truncate">{{ item.brand }}</div>
                                    <div class="text-[10px] text-[#FE831C] font-semibold tabular-nums">
                                        {{ formatPrice(item.price) }}
                                    </div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
