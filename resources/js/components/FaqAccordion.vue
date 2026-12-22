<script setup>
import { ref } from 'vue';
import { ChevronDown, HelpCircle } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

defineProps({
    titleEn: { type: String, default: 'Frequently Asked Questions' },
    titleAr: { type: String, default: 'الأسئلة الشائعة' },
    faqs: { type: Array, default: () => [] },
});

const { state } = useStore();
const openIndex = ref(0);
</script>

<template>
    <section v-if="faqs && faqs.length" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8">
        <div class="flex items-center gap-2.5 mb-5">
            <span class="w-9 h-9 rounded-xl bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center shrink-0">
                <HelpCircle class="w-5 h-5" />
            </span>
            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] uppercase">
                {{ state.lang === 'ar' ? titleAr : titleEn }}
            </h2>
        </div>

        <div class="divide-y divide-slate-100">
            <div v-for="(item, idx) in faqs" :key="idx" class="py-3.5 first:pt-0 last:pb-0">
                <button
                    type="button"
                    @click="openIndex = openIndex === idx ? -1 : idx"
                    class="w-full flex items-center justify-between gap-4 text-start cursor-pointer group"
                >
                    <h3 class="text-sm sm:text-base font-bold text-[#0D0F13] group-hover:text-[#FE831C] transition-colors">
                        {{ state.lang === 'ar' ? item.q_ar : item.q_en }}
                    </h3>
                    <ChevronDown
                        class="w-4.5 h-4.5 text-slate-400 shrink-0 transition-transform duration-200"
                        :class="{ 'rotate-180 text-[#FE831C]': openIndex === idx }"
                    />
                </button>
                <p
                    v-show="openIndex === idx"
                    class="mt-2.5 text-xs sm:text-sm text-[#5C6370] leading-relaxed"
                >
                    {{ state.lang === 'ar' ? item.a_ar : item.a_en }}
                </p>
            </div>
        </div>
    </section>
</template>
