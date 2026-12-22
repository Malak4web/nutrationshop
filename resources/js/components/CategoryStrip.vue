<script setup>
import { ArrowUpRight } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const emit = defineEmits(['select-category']);
const { state, t } = useStore();

const activeCategories = () =>
    state.categories.filter((c) => c.products_count > 0);

const pickCategory = (slug) => {
    emit('select-category', slug);
    const el = document.getElementById('catalog');
    if (el) el.scrollIntoView({ behavior: 'smooth' });
};
</script>

<template>
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
            <div>
                <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0D0F13] uppercase tracking-tight">
                    {{ t('categoriesTitle') }}
                </h2>
                <p class="text-sm text-[#5C6370] mt-1">{{ t('categoriesSub') }}</p>
            </div>
            <button
                type="button"
                @click="pickCategory('all')"
                class="text-sm font-bold text-[#1C61E7] hover:text-[#FE831C] flex items-center gap-1 cursor-pointer transition-colors self-start sm:self-auto"
            >
                <span>{{ t('viewAll') }} ({{ state.stats.total_products }})</span>
                <ArrowUpRight class="w-4 h-4" />
            </button>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3.5">
            <button
                v-for="cat in activeCategories()"
                :key="cat.id"
                type="button"
                @click="pickCategory(cat.slug)"
                class="group relative bg-white rounded-2xl border border-slate-200/90 hover:border-[#FE831C] p-4 text-start transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_14px_30px_rgba(13,15,19,0.08)] cursor-pointer flex flex-col justify-between"
            >
                <div class="aspect-[4/3] w-full rounded-xl bg-[#F6F7F9] mb-3.5 flex items-center justify-center p-3 overflow-hidden">
                    <img
                        v-if="cat.display_image"
                        :src="cat.display_image"
                        :alt="cat.name"
                        loading="lazy"
                        class="w-full h-full object-contain transition-transform duration-300 group-hover:scale-110"
                    />
                </div>
                <div class="flex items-end justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-sm text-[#181A20] group-hover:text-[#FE831C] transition-colors truncate">
                            {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
                        </div>
                        <div class="text-xs text-[#5C6370] mt-0.5 tabular-nums">
                            {{ cat.products_count }} {{ state.lang === 'ar' ? 'منتج' : 'formulas' }}
                        </div>
                    </div>
                    <span class="w-7 h-7 rounded-lg bg-[#F6F7F9] group-hover:bg-[#FE831C] group-hover:text-white text-slate-500 flex items-center justify-center shrink-0 transition-colors">
                        <ArrowUpRight class="w-3.5 h-3.5" />
                    </span>
                </div>
            </button>
        </div>
    </section>
</template>
