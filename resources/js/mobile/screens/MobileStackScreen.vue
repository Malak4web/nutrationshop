<script setup>
import { ref, onMounted, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { Dumbbell, Flame, Zap, HeartPulse, TrendingUp, ShoppingBag, Sparkles } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';

const { state, formatPrice, addStackToCart } = useStore();

const goals = [
    { id: 'lean-muscle', labelEn: 'Lean Muscle', labelAr: 'عضل صافي', icon: Dumbbell },
    { id: 'bulk-mass', labelEn: 'Bulk & Mass', labelAr: 'تضخيم', icon: TrendingUp },
    { id: 'fat-loss', labelEn: 'Fat Loss', labelAr: 'تنشيف', icon: Flame },
    { id: 'strength-power', labelEn: 'Strength', labelAr: 'قوة وطاقة', icon: Zap },
    { id: 'health-recovery', labelEn: 'Recovery', labelAr: 'استشفاء', icon: HeartPulse },
];

const levels = [
    { id: 'starter', labelEn: 'Starter', labelAr: 'اقتصادية' },
    { id: 'intermediate', labelEn: 'Pro', labelAr: 'الأكثر مبيعاً' },
    { id: 'pro', labelEn: 'Elite', labelAr: 'احترافية' },
];

const selectedGoal = ref('lean-muscle');
const selectedLevel = ref('intermediate');
const stackData = ref(null);
const loading = ref(false);

const fetchStack = async () => {
    loading.value = true;
    try {
        const res = await fetch(`/api/store/stack-builder?goal=${selectedGoal.value}&level=${selectedLevel.value}`);
        stackData.value = await res.json();
    } finally {
        loading.value = false;
    }
};

watch([selectedGoal, selectedLevel], fetchStack);
onMounted(fetchStack);
</script>

<template>
    <div class="p-4 space-y-5">
        <!-- Segmented Tier Switcher -->
        <div class="grid grid-cols-3 p-1 rounded-2xl bg-white border border-slate-200/80">
            <button
                v-for="lvl in levels"
                :key="lvl.id"
                type="button"
                @click="selectedLevel = lvl.id"
                class="h-9 rounded-xl text-xs font-extrabold transition-all"
                :class="selectedLevel === lvl.id ? 'bg-[#0D0F13] text-[#FE831C]' : 'text-[#5C6370]'"
            >
                {{ state.lang === 'ar' ? lvl.labelAr : lvl.labelEn }}
            </button>
        </div>

        <!-- Goal Chips -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4">
            <button
                v-for="g in goals"
                :key="g.id"
                type="button"
                @click="selectedGoal = g.id"
                class="h-10 px-4 rounded-2xl text-xs font-extrabold flex items-center gap-2 shrink-0 transition-all"
                :class="selectedGoal === g.id ? 'bg-[#FE831C] text-[#0D0F13] shadow-md' : 'bg-white border border-slate-200 text-[#0D0F13]'"
            >
                <component :is="g.icon" class="w-4 h-4" />
                <span>{{ state.lang === 'ar' ? g.labelAr : g.labelEn }}</span>
            </button>
        </div>

        <!-- Curated 3-Item Vertical App Stack -->
        <div v-if="stackData?.items?.length" class="space-y-3">
            <RouterLink
                v-for="(item, idx) in stackData.items"
                :key="item.id"
                :to="`/product/${item.slug}`"
                class="bg-white rounded-[22px] p-3 border border-slate-100 shadow-xs flex items-center gap-3.5 active:scale-[0.99]"
            >
                <div
                    class="w-18 h-18 rounded-2xl overflow-hidden shrink-0 flex items-center justify-center"
                    :class="item.display_image?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-[#F6F7F9] p-1.5'"
                >
                    <img
                        :src="item.display_image"
                        class="w-full h-full"
                        :class="item.display_image?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                    />
                </div>
                <div class="flex-1 min-w-0">
                    <span class="text-[10px] font-extrabold uppercase text-[#FE831C]">
                        #{{ idx + 1 }} · {{ state.lang === 'ar' && item.category?.name_ar ? item.category.name_ar : item.category?.name }}
                    </span>
                    <div dir="ltr" class="text-xs font-bold text-[#0D0F13] rtl:text-right line-clamp-2 mt-0.5">
                        {{ item.name }}
                    </div>
                    <div class="text-sm font-extrabold text-[#0D0F13] mt-1 tabular-nums">
                        {{ formatPrice(item.price) }}
                    </div>
                </div>
            </RouterLink>

            <!-- Obsidian Bundle Summary & 1-Tap CTA -->
            <div class="rounded-[24px] bg-[#0D0F13] text-white p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between text-xs">
                    <span class="flex items-center gap-1.5 text-[#FE831C] font-extrabold">
                        <Sparkles class="w-4 h-4" />
                        <span>{{ state.lang === 'ar' ? 'خصم الكورس الفوري (-10%)' : 'Instant Stack Discount (-10%)' }}</span>
                    </span>
                    <span class="text-emerald-400 font-extrabold tabular-nums">
                        -{{ formatPrice(stackData.bundle_discount) }}
                    </span>
                </div>

                <div class="flex items-baseline justify-between border-t border-white/10 pt-3">
                    <span class="text-xs text-slate-400 line-through tabular-nums">{{ formatPrice(stackData.regular_total) }}</span>
                    <span class="font-display font-extrabold text-3xl text-white tabular-nums">{{ formatPrice(stackData.bundle_total) }}</span>
                </div>

                <button
                    type="button"
                    :disabled="loading"
                    @click="addStackToCart(stackData.items)"
                    class="w-full h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 active:scale-[0.98]"
                >
                    <ShoppingBag class="w-4.5 h-4.5" />
                    <span>{{ state.lang === 'ar' ? 'أضف الكورس بالكامل للسلة' : 'Add Full Stack to Bag' }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
