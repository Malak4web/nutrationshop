<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute, RouterLink } from 'vue-router';
import { ChevronRight, CheckCircle2, Sparkles, Clock, ShoppingBag, ArrowUpRight } from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import FaqAccordion from '../components/FaqAccordion.vue';

const route = useRoute();
const { state, formatPrice, addToCart } = useStore();

const loading = ref(true);
const guide = ref(null);

const loadGuide = async (slug) => {
    loading.value = true;
    try {
        const res = await fetch(`/api/store/guides/${slug}`);
        if (res.ok) {
            const data = await res.json();
            guide.value = data.guide;
            document.title = `${state.lang === 'ar' ? data.guide.title_ar : data.guide.title_en} | NUTRITION SHOP`;
        } else {
            guide.value = null;
        }
    } finally {
        loading.value = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

watch(() => route.params.slug, (newSlug) => {
    if (newSlug) loadGuide(newSlug);
});

onMounted(() => loadGuide(route.params.slug));
</script>

<template>
    <div>
        <div v-if="loading" class="max-w-5xl mx-auto px-4 py-12 animate-pulse space-y-5">
            <div class="h-40 rounded-3xl bg-slate-200" />
            <div class="h-64 rounded-3xl bg-slate-200" />
        </div>

        <div v-else-if="!guide" class="max-w-3xl mx-auto px-4 py-16 text-center space-y-4">
            <h1 class="font-display font-extrabold text-3xl text-[#0D0F13]">
                {{ state.lang === 'ar' ? 'الدليل غير موجود' : 'Guide Not Found' }}
            </h1>
            <RouterLink to="/guides" class="inline-flex h-11 px-6 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm items-center">
                {{ state.lang === 'ar' ? 'كل الأدلة' : 'All Buying Guides' }}
            </RouterLink>
        </div>

        <template v-else>
            <section class="hero-mesh text-white py-10 sm:py-14">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                    <nav class="flex items-center flex-wrap gap-2 text-xs font-semibold text-slate-400 mb-5">
                        <RouterLink to="/" class="hover:text-[#FE831C]">{{ state.lang === 'ar' ? 'الرئيسية' : 'Home' }}</RouterLink>
                        <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                        <RouterLink to="/guides" class="hover:text-[#FE831C]">{{ state.lang === 'ar' ? 'الأدلة' : 'Buying Guides' }}</RouterLink>
                        <ChevronRight class="w-3.5 h-3.5 rtl:rotate-180" />
                        <span class="text-white truncate max-w-sm">{{ state.lang === 'ar' ? guide.title_ar : guide.title_en }}</span>
                    </nav>

                    <div class="flex items-center gap-3 text-xs font-bold text-[#FE831C] mb-3">
                        <span>{{ state.lang === 'ar' ? 'محدث:' : 'Updated:' }} {{ guide.updated_at }}</span>
                        <span>·</span>
                        <span class="inline-flex items-center gap-1">
                            <Clock class="w-3.5 h-3.5" />
                            {{ guide.reading_minutes }} {{ state.lang === 'ar' ? 'دقائق قراءة' : 'min read' }}
                        </span>
                    </div>

                    <h1 class="font-display font-extrabold text-3xl sm:text-5xl tracking-tight leading-tight">
                        {{ state.lang === 'ar' ? guide.title_ar : guide.title_en }}
                    </h1>
                </div>
            </section>

            <article class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-8">
                <!-- Answer-First Quick Summary Box (AEO / GEO Featured Snippet Magnet) -->
                <aside class="bg-[#0D0F13] text-white rounded-3xl p-6 sm:p-8 border border-[#FE831C]/40 shadow-xl">
                    <div class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-[#FE831C] mb-2.5">
                        <Sparkles class="w-4 h-4" />
                        <span>{{ state.lang === 'ar' ? 'الإجابة المختصرة (الخلاصة)' : 'Quick Answer — Key Takeaway' }}</span>
                    </div>
                    <p class="text-sm sm:text-base text-slate-100 leading-relaxed font-medium">
                        {{ state.lang === 'ar' ? guide.quick_answer_ar : guide.quick_answer_en }}
                    </p>
                </aside>

                <!-- Live Egypt Price Comparison Table -->
                <section v-if="guide.products?.length" class="bg-white rounded-3xl border border-slate-200 overflow-hidden">
                    <div class="p-6 border-b border-slate-100 flex items-center justify-between gap-4">
                        <h2 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">
                            {{ state.lang === 'ar' ? 'مقارنة الأسعار الحية في مصر' : 'Live Egypt Price Comparison' }}
                        </h2>
                        <RouterLink
                            :to="`/categories/${guide.category_slug}`"
                            class="text-xs font-bold text-[#1C61E7] hover:text-[#FE831C] flex items-center gap-1"
                        >
                            <span>{{ state.lang === 'ar' ? 'عرض القسم بالكامل' : 'View Full Category' }}</span>
                            <ArrowUpRight class="w-3.5 h-3.5 rtl:-scale-x-100" />
                        </RouterLink>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs sm:text-sm">
                            <thead class="bg-[#F6F7F9] text-[#5C6370] text-[11px] uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-start">{{ state.lang === 'ar' ? 'المنتج' : 'Product' }}</th>
                                    <th class="px-4 py-3 text-start">{{ state.lang === 'ar' ? 'البراند' : 'Brand' }}</th>
                                    <th class="px-4 py-3 text-start">{{ state.lang === 'ar' ? 'الحصص / الوزن' : 'Servings' }}</th>
                                    <th class="px-4 py-3 text-start">{{ state.lang === 'ar' ? 'السعر في مصر' : 'Price (EGP)' }}</th>
                                    <th class="px-5 py-3 text-end">{{ state.lang === 'ar' ? 'الطلب' : 'Action' }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="p in guide.products" :key="p.id" class="hover:bg-[#F6F7F9]/60">
                                    <td class="px-5 py-3.5 font-bold text-[#0D0F13]">
                                        <RouterLink :to="`/product/${p.slug}`" class="flex items-center gap-3 hover:text-[#FE831C]">
                                            <img :src="p.display_image" :alt="p.name" loading="lazy" class="w-10 h-10 rounded-lg object-contain bg-white border border-slate-100 p-1 shrink-0" />
                                            <span class="line-clamp-2">{{ p.name }}</span>
                                        </RouterLink>
                                    </td>
                                    <td class="px-4 py-3.5 text-[#5C6370] font-semibold">{{ p.brand }}</td>
                                    <td class="px-4 py-3.5 text-[#5C6370]">{{ p.servings || p.weight || '—' }}</td>
                                    <td class="px-4 py-3.5 font-extrabold text-[#0D0F13] tabular-nums whitespace-nowrap">{{ formatPrice(p.price) }}</td>
                                    <td class="px-5 py-3.5 text-end">
                                        <button
                                            type="button"
                                            @click="addToCart(p, 1, true)"
                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-[11px] cursor-pointer"
                                        >
                                            <ShoppingBag class="w-3.5 h-3.5" />
                                            <span>{{ state.lang === 'ar' ? 'أضف' : 'Add' }}</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Structured Article Sections -->
                <section
                    v-for="(sec, idx) in guide.sections"
                    :key="idx"
                    class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-4"
                >
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13]">
                        {{ state.lang === 'ar' ? sec.h2_ar : sec.h2_en }}
                    </h2>
                    <p class="text-sm sm:text-base text-[#5C6370] leading-relaxed">
                        {{ state.lang === 'ar' ? sec.body_ar : sec.body_en }}
                    </p>
                    <ul class="space-y-2.5 pt-2">
                        <li
                            v-for="(bullet, bIdx) in (state.lang === 'ar' ? sec.bullets_ar : sec.bullets_en)"
                            :key="bIdx"
                            class="flex items-start gap-2.5 text-sm text-[#181A20] font-medium"
                        >
                            <CheckCircle2 class="w-4.5 h-4.5 text-[#FE831C] shrink-0 mt-0.5" />
                            <span>{{ bullet }}</span>
                        </li>
                    </ul>
                </section>

                <!-- Guide FAQs -->
                <FaqAccordion
                    v-if="guide.faqs?.length"
                    :faqs="guide.faqs"
                    title-en="Frequently Asked Questions"
                    title-ar="الأسئلة الشائعة حول هذا الدليل"
                />
            </article>
        </template>
    </div>
</template>
