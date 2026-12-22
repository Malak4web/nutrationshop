<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { ChevronRight, ShieldCheck } from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import ProductCard from '../components/ProductCard.vue';
import FaqAccordion from '../components/FaqAccordion.vue';

const route = useRoute();
const { state, formatPrice } = useStore();

const loading = ref(true);
const brand = ref(null);
const products = ref([]);
const faqs = ref([]);

const loadBrand = async (slug) => {
    loading.value = true;
    try {
        const res = await fetch(`/api/store/brands/${slug}`);
        if (res.ok) {
            const data = await res.json();
            brand.value = data.brand;
            products.value = data.products || [];
            faqs.value = data.faqs || [];
            document.title = `${data.brand.name} Original Supplements in Egypt | NUTRITION SHOP`;
        } else {
            brand.value = null;
        }
    } finally {
        loading.value = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

watch(() => route.params.slug, (newSlug) => {
    if (newSlug) loadBrand(newSlug);
});

onMounted(() => loadBrand(route.params.slug));
</script>

<template>
    <div>
        <div v-if="loading" class="max-w-7xl mx-auto px-4 py-12 animate-pulse space-y-6">
            <div class="h-36 rounded-3xl bg-slate-200" />
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                <div v-for="i in 4" :key="i" class="h-72 rounded-3xl bg-slate-200" />
            </div>
        </div>

        <div v-else-if="!brand" class="max-w-3xl mx-auto px-4 py-16 text-center space-y-4">
            <h1 class="font-display font-extrabold text-3xl text-[#0D0F13]">
                {{ state.lang === 'ar' ? 'البراند غير موجود' : 'Brand Not Found' }}
            </h1>
            <RouterLink to="/brands" class="inline-flex h-11 px-6 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm items-center">
                {{ state.lang === 'ar' ? 'كل البراندات' : 'Browse All Brands' }}
            </RouterLink>
        </div>

        <template v-else>
            <section class="hero-mesh text-white py-10 sm:py-14">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-5">
                        <RouterLink to="/" class="hover:text-[#FE831C]">{{ state.lang === 'ar' ? 'الرئيسية' : 'Home' }}</RouterLink>
                        <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                        <RouterLink to="/brands" class="hover:text-[#FE831C]">{{ state.lang === 'ar' ? 'البراندات' : 'Brands' }}</RouterLink>
                        <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                        <span class="text-white">{{ brand.name }}</span>
                    </nav>

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-[11px] font-bold text-[#FE831C]">
                                <ShieldCheck class="w-3.5 h-3.5" />
                                <span>{{ brand.origin }} · {{ state.lang === 'ar' ? 'أصلي ومختوم 100%' : '100% Authentic Sealed' }}</span>
                            </div>
                            <h1 class="font-display font-extrabold text-4xl sm:text-5xl uppercase tracking-tight">
                                {{ brand.name }} {{ state.lang === 'ar' ? 'في مصر' : 'in Egypt' }}
                            </h1>
                            <p class="text-sm text-slate-300 max-w-2xl leading-relaxed">
                                {{ state.lang === 'ar' ? brand.summary_ar : brand.summary_en }}
                            </p>
                        </div>

                        <div class="px-4 py-3 rounded-2xl bg-white/10 border border-white/15 text-xs space-y-1 shrink-0 self-start">
                            <div class="font-extrabold text-base text-white tabular-nums">
                                {{ brand.products_count }} {{ state.lang === 'ar' ? 'منتج متوفر' : 'Products In Stock' }}
                            </div>
                            <div class="text-slate-300 tabular-nums">
                                {{ formatPrice(brand.min_price) }} – {{ formatPrice(brand.max_price) }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                    <ProductCard v-for="p in products" :key="p.id" :product="p" />
                </div>

                <FaqAccordion
                    :faqs="faqs"
                    :title-en="`${brand.name} Egypt — Frequently Asked Questions`"
                    :title-ar="`الأسئلة الشائعة عن ${brand.name} في مصر`"
                />
            </section>
        </template>
    </div>
</template>
