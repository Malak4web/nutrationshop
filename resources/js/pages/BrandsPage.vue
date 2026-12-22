<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { ShieldCheck, ArrowUpRight, Sparkles } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, formatPrice } = useStore();
const brands = ref([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await fetch('/api/store/brands');
        if (res.ok) {
            const data = await res.json();
            brands.value = data.brands || [];
        }
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <div>
        <section class="hero-mesh text-white py-10 sm:py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold text-[#FE831C] mb-4">
                    <ShieldCheck class="w-3.5 h-3.5" />
                    <span>{{ state.lang === 'ar' ? 'وكلاء وموزعون معتمدون في مصر' : '100% Authorized & Factory-Sealed Brands' }}</span>
                </div>
                <h1 class="font-display font-extrabold text-4xl sm:text-5xl uppercase tracking-tight">
                    {{ state.lang === 'ar' ? 'براندات المكملات الأصلية في مصر' : 'Authentic Supplement Brands' }}
                </h1>
                <p class="text-sm text-slate-300 mt-2 max-w-2xl leading-relaxed">
                    {{ state.lang === 'ar'
                        ? 'تصفح أشهر شركات المكملات العالمية والمحلية الأصلية 100% مع شحن سريع لكل محافظات مصر والدفع عند الاستلام.'
                        : 'Shop Egypt’s most trusted global and local performance brands — factory-sealed with batch verification and fast nationwide Cash on Delivery.' }}
                </p>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <div v-if="loading" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 animate-pulse">
                <div v-for="i in 6" :key="i" class="h-44 rounded-3xl bg-slate-200" />
            </div>

            <div v-else class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <RouterLink
                    v-for="brand in brands"
                    :key="brand.slug"
                    :to="`/brands/${brand.slug}`"
                    class="group bg-white rounded-3xl border border-slate-200/90 hover:border-[#FE831C] p-5 flex flex-col justify-between gap-4 transition-all hover:shadow-lg"
                >
                    <div class="flex items-start gap-4">
                        <div class="w-18 h-18 rounded-2xl bg-[#F6F7F9] border border-slate-100 p-2 shrink-0 flex items-center justify-center">
                            <img
                                v-if="brand.featured_image"
                                :src="brand.featured_image"
                                :alt="brand.name"
                                loading="lazy"
                                decoding="async"
                                class="w-full h-full object-contain group-hover:scale-105 transition-transform"
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display font-extrabold text-xl text-[#0D0F13] group-hover:text-[#FE831C] transition-colors truncate">
                                    {{ brand.name }}
                                </h2>
                                <ArrowUpRight class="w-4 h-4 text-slate-400 group-hover:text-[#FE831C] shrink-0 rtl:-scale-x-100" />
                            </div>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-[#F6F7F9] text-[10px] font-bold text-[#5C6370]">
                                {{ brand.origin }}
                            </span>
                            <p class="mt-2 text-xs text-[#5C6370] line-clamp-2 leading-relaxed">
                                {{ state.lang === 'ar' ? brand.summary_ar : brand.summary_en }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs">
                        <span class="font-bold text-[#0D0F13] flex items-center gap-1">
                            <Sparkles class="w-3.5 h-3.5 text-[#FE831C]" />
                            {{ brand.products_count }} {{ state.lang === 'ar' ? 'منتج متوفر' : 'products in stock' }}
                        </span>
                        <span class="font-extrabold text-[#1C61E7] tabular-nums">
                            {{ state.lang === 'ar' ? 'يبدأ من' : 'From' }} {{ formatPrice(brand.min_price) }}
                        </span>
                    </div>
                </RouterLink>
            </div>
        </section>
    </div>
</template>
