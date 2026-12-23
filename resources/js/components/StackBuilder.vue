<script setup>
import { ref, onMounted, watch } from 'vue';
import {
    Dumbbell,
    Flame,
    Zap,
    HeartPulse,
    TrendingUp,
    ShoppingBag,
    Plus,
    Sparkles,
    Check,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, t, formatPrice, addStackToCart } = useStore();

const goals = [
    { id: 'lean-muscle', labelEn: 'Lean Muscle', labelAr: 'بناء عضل صافي', icon: Dumbbell },
    { id: 'bulk-mass', labelEn: 'Bulk & Mass', labelAr: 'تضخيم وزيادة وزن', icon: TrendingUp },
    { id: 'fat-loss', labelEn: 'Fat Loss & Shred', labelAr: 'تنشيف وحرق دهون', icon: Flame },
    { id: 'strength-power', labelEn: 'Explosive Strength', labelAr: 'قوة وطاقة انفجارية', icon: Zap },
    { id: 'health-recovery', labelEn: 'Health & Recovery', labelAr: 'استشفاء وصحة عامة', icon: HeartPulse },
];

const levels = [
    { id: 'starter', labelEn: 'Starter Value', labelAr: 'باقة اقتصادية' },
    { id: 'intermediate', labelEn: 'Pro Bestsellers', labelAr: 'الأكثر مبيعاً' },
    { id: 'pro', labelEn: 'Elite Competition', labelAr: 'باقة المحترفين' },
];

const selectedGoal = ref('lean-muscle');
const selectedLevel = ref('intermediate');
const loadingStack = ref(false);
const stackData = ref(null);

const fetchStack = async () => {
    loadingStack.value = true;
    try {
        const res = await fetch(
            `/api/store/stack-builder?goal=${selectedGoal.value}&level=${selectedLevel.value}`
        );
        stackData.value = await res.json();
    } finally {
        loadingStack.value = false;
    }
};

watch([selectedGoal, selectedLevel], fetchStack);
onMounted(fetchStack);
</script>

<template>
    <section id="stack-builder" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="rounded-3xl bg-[#0D0F13] text-white p-6 sm:p-10 relative overflow-hidden border border-white/10">
            <!-- Orange ambient accent -->
            <div
                class="absolute -top-24 -end-24 w-72 h-72 rounded-full bg-[#FE831C]/20 blur-3xl pointer-events-none"
            />
            <div
                class="absolute -bottom-24 -start-24 w-72 h-72 rounded-full bg-[#1C61E7]/20 blur-3xl pointer-events-none"
            />

            <div class="relative">
                <!-- Header -->
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-8">
                    <div class="max-w-2xl">
                        <h2 class="font-display font-extrabold text-3xl sm:text-5xl uppercase tracking-tight">
                            {{ t('stackTitle') }}
                        </h2>
                        <p class="text-slate-300 text-sm sm:text-base mt-2">
                            {{ t('stackSub') }}
                        </p>
                    </div>

                    <!-- Tier selector -->
                    <div class="inline-flex p-1 rounded-xl bg-white/8 border border-white/10 self-start">
                        <button
                            v-for="lvl in levels"
                            :key="lvl.id"
                            type="button"
                            @click="selectedLevel = lvl.id"
                            class="px-3.5 py-2 rounded-lg text-xs font-bold cursor-pointer transition-all"
                            :class="
                                selectedLevel === lvl.id
                                    ? 'bg-[#FE831C] text-[#0D0F13]'
                                    : 'text-slate-300 hover:text-white'
                            "
                        >
                            {{ state.lang === 'ar' ? lvl.labelAr : lvl.labelEn }}
                        </button>
                    </div>
                </div>

                <!-- Goal Tabs (Horizontal Swipe Pills on Mobile) -->
                <div class="flex overflow-x-auto no-scrollbar gap-2 pb-1 -mx-2 px-2 sm:mx-0 sm:px-0 lg:grid lg:grid-cols-5 lg:gap-2.5 mb-6 sm:mb-8">
                    <button
                        v-for="g in goals"
                        :key="g.id"
                        type="button"
                        @click="selectedGoal = g.id"
                        class="shrink-0 lg:shrink px-4 py-3 sm:p-3.5 rounded-xl border text-start flex items-center gap-2.5 sm:gap-3 cursor-pointer transition-all"
                        :class="
                            selectedGoal === g.id
                                ? 'bg-[#FE831C] border-[#FE831C] text-[#0D0F13] shadow-[0_8px_24px_rgba(254,131,28,0.28)]'
                                : 'bg-white/5 border-white/10 text-white hover:bg-white/10'
                        "
                    >
                        <component :is="g.icon" class="w-4.5 h-4.5 sm:w-5 sm:h-5 shrink-0" />
                        <span class="text-xs sm:text-sm font-bold whitespace-nowrap lg:whitespace-normal leading-tight">
                            {{ state.lang === 'ar' ? g.labelAr : g.labelEn }}
                        </span>
                    </button>
                </div>

                <!-- Stack Result Row -->
                <div v-if="stackData && stackData.items?.length" class="grid lg:grid-cols-12 gap-6 items-center">
                    <div class="lg:col-span-8 grid sm:grid-cols-3 gap-4">
                        <div
                            v-for="(item, idx) in stackData.items"
                            :key="item.id"
                            class="relative rounded-2xl bg-[#161920] border border-white/10 p-4 flex flex-col justify-between"
                        >
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#FE831C]">
                                    {{ item.category?.name }}
                                </span>
                                <span class="text-[11px] text-slate-400">{{ item.servings }}</span>
                            </div>

                            <button
                                type="button"
                                @click="state.activeProduct = item"
                                class="aspect-square rounded-xl bg-white p-3 mb-3 flex items-center justify-center cursor-pointer overflow-hidden group"
                            >
                                <img
                                    :src="item.display_image"
                                    :alt="item.name"
                                    class="w-full h-full object-contain group-hover:scale-105 transition-transform"
                                />
                            </button>

                            <div>
                                <div class="text-xs font-bold text-white line-clamp-2 min-h-[2rem]">
                                    {{ item.name }}
                                </div>
                                <div class="text-sm font-extrabold text-[#FE831C] mt-1.5 tabular-nums">
                                    {{ formatPrice(item.price) }}
                                </div>
                            </div>

                            <!-- Connector badge -->
                            <div
                                v-if="idx < stackData.items.length - 1"
                                class="hidden sm:flex absolute top-1/2 -end-3.5 -translate-y-1/2 z-10 w-7 h-7 rounded-full bg-[#FE831C] text-[#0D0F13] items-center justify-center shadow-lg"
                            >
                                <Plus class="w-4 h-4 stroke-[3]" />
                            </div>
                        </div>
                    </div>

                    <!-- Bundle Summary Box -->
                    <div class="lg:col-span-4 rounded-2xl bg-white text-[#181A20] p-6 shadow-2xl">
                        <div class="flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider text-[#1C61E7] mb-3">
                            <Sparkles class="w-4 h-4" />
                            <span>{{ state.lang === 'ar' ? 'خصم الباكدج الفوري -10%' : '10% Instant Stack Savings' }}</span>
                        </div>

                        <div class="space-y-2 text-sm pb-4 border-b border-slate-200">
                            <div class="flex justify-between text-slate-500">
                                <span>{{ state.lang === 'ar' ? 'سعر المنتجات منفردة' : 'Individual Total' }}</span>
                                <span class="line-through tabular-nums">{{ formatPrice(stackData.regular_total) }}</span>
                            </div>
                            <div class="flex justify-between text-emerald-700 font-bold">
                                <span>{{ state.lang === 'ar' ? 'خصم الكورس (STACK10)' : 'Bundle Discount (STACK10)' }}</span>
                                <span class="tabular-nums">-{{ formatPrice(stackData.bundle_discount) }}</span>
                            </div>
                            <div class="flex justify-between items-baseline pt-2">
                                <span class="font-bold text-base">{{ t('total') }}</span>
                                <span class="font-display font-extrabold text-3xl text-[#0D0F13] tabular-nums">
                                    {{ formatPrice(stackData.bundle_total) }}
                                </span>
                            </div>
                        </div>

                        <ul class="space-y-1.5 my-4 text-xs text-slate-600">
                            <li class="flex items-center gap-2">
                                <Check class="w-3.5 h-3.5 text-emerald-600" />
                                <span>{{ state.lang === 'ar' ? 'كود STACK10 يتفعّل تلقائياً في السلة' : 'Code STACK10 auto-applied at cart' }}</span>
                            </li>
                            <li v-if="stackData.bundle_total >= 2500" class="flex items-center gap-2 font-semibold text-[#1C61E7]">
                                <Check class="w-3.5 h-3.5" />
                                <span>{{ state.lang === 'ar' ? 'شحن مجاني سريع لكل مصر!' : 'Qualifies for FREE Express Egypt Shipping!' }}</span>
                            </li>
                        </ul>

                        <button
                            type="button"
                            :disabled="loadingStack"
                            @click="addStackToCart(stackData.items)"
                            class="w-full h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 shadow-[0_8px_22px_rgba(254,131,28,0.35)] cursor-pointer transition-all active:scale-[0.98]"
                        >
                            <ShoppingBag class="w-4.5 h-4.5" />
                            <span>{{ t('addFullStack') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
