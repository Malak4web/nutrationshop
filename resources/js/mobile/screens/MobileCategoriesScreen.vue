<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { Layers, ChevronRight } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';

const { state } = useStore();

const categories = computed(() =>
    state.categories.filter((c) => c.products_count > 0)
);
</script>

<template>
    <div class="p-4 space-y-4">
        <RouterLink
            to="/stack-builder"
            class="flex items-center justify-between gap-3 p-4 rounded-[22px] bg-[#0D0F13] text-white shadow-md active:scale-[0.99]"
        >
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-[#FE831C] text-[#0D0F13] flex items-center justify-center shrink-0">
                    <Layers class="w-5 h-5" />
                </span>
                <div>
                    <div class="text-xs font-extrabold">{{ state.lang === 'ar' ? 'صمّم كورسك بخصم 10%' : 'Build Your Stack (-10%)' }}</div>
                    <div class="text-[11px] text-slate-400">{{ state.lang === 'ar' ? 'اختار هدفك وهنرشحلك الأنسب' : 'Auto-matched 3-item bundle' }}</div>
                </div>
            </div>
            <ChevronRight class="w-4.5 h-4.5 text-[#FE831C] rtl:rotate-180" />
        </RouterLink>

        <div class="grid grid-cols-2 gap-3">
            <RouterLink
                v-for="cat in categories"
                :key="cat.id"
                :to="`/categories/${cat.slug}`"
                class="relative rounded-[22px] overflow-hidden bg-white border border-slate-100 shadow-[0_2px_12px_rgba(13,15,19,0.05)] active:scale-[0.98] transition-transform flex flex-col"
            >
                <div
                    class="aspect-[4/3.4] overflow-hidden flex items-center justify-center"
                    :class="cat.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-[#F7F8FA] p-4'"
                >
                    <img
                        v-if="cat.display_image"
                        :src="cat.display_image"
                        :alt="cat.name"
                        class="w-full h-full"
                        :class="cat.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                    />
                </div>
                <div class="p-3 flex items-center justify-between gap-1">
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-[#0D0F13] truncate">
                            {{ state.lang === 'ar' && cat.name_ar ? cat.name_ar : cat.name }}
                        </div>
                        <div class="text-[10px] font-semibold text-[#5C6370] tabular-nums">
                            {{ cat.products_count }} {{ state.lang === 'ar' ? (cat.products_count >= 3 && cat.products_count <= 10 ? 'منتجات' : 'منتج') : 'items' }}
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-slate-400 rtl:rotate-180 shrink-0" />
                </div>
            </RouterLink>
        </div>
    </div>
</template>
