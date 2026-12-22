<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { ArrowUpRight, Layers } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state } = useStore();

const categoriesWithPreviews = computed(() =>
    state.categories
        .filter((c) => c.products_count > 0)
        .map((cat) => ({
            ...cat,
            sampleProducts: state.products
                .filter((p) => p.category_id === cat.id)
                .slice(0, 3),
        }))
);
</script>

<template>
    <div>
        <!-- Dark Athletic Header Band -->
        <section class="hero-mesh text-white py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div>
                    <h1 class="font-display font-extrabold text-4xl sm:text-6xl uppercase tracking-tight">
                        {{ state.lang === 'ar' ? 'جميع تصنيفات المكملات' : 'All Supplement Categories' }}
                    </h1>
                    <p class="text-slate-300 text-sm sm:text-base mt-2 max-w-2xl">
                        {{ state.lang === 'ar'
                            ? 'تصفح كل قسم على حدة لاختيار المكمل الأنسب لهدفك التدريبي — كل المنتجات أصلية ومختومة.'
                            : 'Explore every performance category stocked fresh in Egypt — from fast-absorbing Whey Isolates to Creapure Creatine, Pre-Workouts, and Fat Burners.' }}
                    </p>
                </div>
                <RouterLink
                    to="/stack-builder"
                    class="h-12 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center gap-2 self-start shrink-0 transition-colors"
                >
                    <Layers class="w-4.5 h-4.5" />
                    <span>Build Custom Stack (-10%)</span>
                </RouterLink>
            </div>
        </section>

        <!-- Categories Directory Grid -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid md:grid-cols-2 gap-6">
                <RouterLink
                    v-for="cat in categoriesWithPreviews"
                    :key="cat.id"
                    :to="`/categories/${cat.slug}`"
                    class="group bg-white rounded-3xl border border-slate-200 hover:border-[#FE831C] p-6 transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_18px_36px_rgba(13,15,19,0.08)] flex flex-col justify-between gap-5"
                >
                    <div class="flex items-start gap-5">
                        <div class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl bg-[#F6F7F9] border border-slate-100 p-3 flex items-center justify-center shrink-0">
                            <img
                                v-if="cat.display_image"
                                :src="cat.display_image"
                                :alt="cat.name"
                                class="w-full h-full object-contain group-hover:scale-110 transition-transform duration-300"
                            />
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] group-hover:text-[#FE831C] transition-colors">
                                    {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
                                </h2>
                                <span class="px-3 py-1 rounded-full bg-[#E1EBFF] text-[#1C61E7] text-xs font-extrabold tabular-nums shrink-0">
                                    {{ cat.products_count }} items
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-[#5C6370] mt-2 line-clamp-2 leading-relaxed">
                                {{ cat.description }}
                            </p>
                        </div>
                    </div>

                    <!-- Preview Strip of Products Inside -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                        <div class="flex items-center -space-x-2 rtl:space-x-reverse">
                            <img
                                v-for="p in cat.sampleProducts"
                                :key="p.id"
                                :src="p.display_image"
                                :alt="p.name"
                                class="w-10 h-10 rounded-full bg-white border-2 border-slate-200 object-contain p-1"
                            />
                        </div>
                        <span class="text-xs font-extrabold text-[#0D0F13] group-hover:text-[#FE831C] flex items-center gap-1 transition-colors">
                            <span>Shop {{ cat.name }}</span>
                            <ArrowUpRight class="w-4 h-4" />
                        </span>
                    </div>
                </RouterLink>
            </div>
        </section>
    </div>
</template>
