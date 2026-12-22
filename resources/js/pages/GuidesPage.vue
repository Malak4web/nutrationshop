<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { BookOpen, Clock, ArrowUpRight, Sparkles } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state } = useStore();
const guides = ref([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await fetch('/api/store/guides');
        if (res.ok) {
            const data = await res.json();
            guides.value = data.guides || [];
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
                    <BookOpen class="w-3.5 h-3.5" />
                    <span>{{ state.lang === 'ar' ? 'أدلة علمية محدثة بأسعار مصر 2026' : '2026 Egypt Data-Backed Supplement Guides' }}</span>
                </div>
                <h1 class="font-display font-extrabold text-4xl sm:text-5xl uppercase tracking-tight">
                    {{ state.lang === 'ar' ? 'أدلة الشراء والمقارنات' : 'Supplement Buying Guides' }}
                </h1>
                <p class="text-sm text-slate-300 mt-2 max-w-2xl leading-relaxed">
                    {{ state.lang === 'ar'
                        ? 'مقارنات واضحة بالأسعار الحية لأفضل الواي بروتين والكرياتين والـ SARMs في مصر، وكيف تفرق بين المكمل الأصلي والمضروب.'
                        : 'Clear side-by-side comparisons with live EGP pricing, dosage protocols, authenticity checklists, and beginner stacks tailored for Egypt.' }}
                </p>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
            <div v-if="loading" class="grid md:grid-cols-2 lg:grid-cols-3 gap-5 animate-pulse">
                <div v-for="i in 6" :key="i" class="h-56 rounded-3xl bg-slate-200" />
            </div>

            <div v-else class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
                <RouterLink
                    v-for="guide in guides"
                    :key="guide.slug"
                    :to="`/guides/${guide.slug}`"
                    class="group bg-white rounded-3xl border border-slate-200/90 hover:border-[#FE831C] p-6 flex flex-col justify-between gap-4 transition-all hover:shadow-lg"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between text-[11px] font-bold text-[#5C6370]">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#FE831C]/12 text-[#E06B0A]">
                                <Sparkles class="w-3 h-3" />
                                {{ guide.updated_at }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                                <Clock class="w-3.5 h-3.5" />
                                {{ guide.reading_minutes }} {{ state.lang === 'ar' ? 'دقائق' : 'min read' }}
                            </span>
                        </div>

                        <h2 class="font-display font-extrabold text-xl text-[#0D0F13] group-hover:text-[#FE831C] transition-colors leading-snug">
                            {{ state.lang === 'ar' ? guide.title_ar : guide.title_en }}
                        </h2>

                        <p class="text-xs text-[#5C6370] leading-relaxed line-clamp-3">
                            {{ state.lang === 'ar' ? guide.quick_answer_ar : guide.quick_answer_en }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs font-extrabold text-[#1C61E7] group-hover:text-[#FE831C]">
                        <span>{{ state.lang === 'ar' ? 'اقرأ الدليل والمقارنة' : 'Read Guide & Compare Prices' }}</span>
                        <ArrowUpRight class="w-4 h-4 rtl:-scale-x-100" />
                    </div>
                </RouterLink>
            </div>
        </section>
    </div>
</template>
