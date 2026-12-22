<script setup>
import { ref, computed } from 'vue';
import { RouterLink } from 'vue-router';
import {
    Calculator,
    Flame,
    Dumbbell,
    Droplets,
    Sparkles,
    ShoppingBag,
    MessageCircle,
    CheckCircle2,
    ShieldCheck,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import FaqAccordion from '../components/FaqAccordion.vue';

const { state, formatPrice, addToCart, addStackToCart, buildWhatsAppOrderUrl } = useStore();
const ar = computed(() => state.lang === 'ar');

const gender = ref('male'); // 'male' | 'female'
const weight = ref(78); // kg
const height = ref(178); // cm
const age = ref(25);
const workouts = ref(4); // days/week
const goal = ref('lean'); // 'cut' | 'lean' | 'bulk' | 'maintain'

const goals = computed(() => [
    {
        id: 'cut',
        label: ar.value ? 'تنشيف وحرق دهون' : 'Fat Loss & Cutting',
        desc: ar.value ? 'عجز سعرات ذكي + بروتين عالي لحماية العضل' : 'Smart deficit + high protein to preserve lean muscle',
    },
    {
        id: 'lean',
        label: ar.value ? 'بناء عضل صافي' : 'Lean Muscle Gain',
        desc: ar.value ? 'فائض معتدل لأقصى نمو عضلي بدون دهون' : 'Controlled surplus for clean muscle growth',
    },
    {
        id: 'bulk',
        label: ar.value ? 'تضخيم وزيادة وزن' : 'Mass & Bulking',
        desc: ar.value ? 'سعرات وبروتين عالي للأوزان النحيفة' : 'High calories & carbs for hard-gainers',
    },
    {
        id: 'maintain',
        label: ar.value ? 'ثبات ولياقة عامة' : 'Maintenance & Fitness',
        desc: ar.value ? 'توازن يومي للأداء والاستشفاء' : 'Daily balance for athletic recovery',
    },
]);

const results = computed(() => {
    const w = Math.max(35, Math.min(200, Number(weight.value) || 75));
    const h = Math.max(130, Math.min(220, Number(height.value) || 175));
    const a = Math.max(15, Math.min(75, Number(age.value) || 25));

    // Mifflin-St Jeor BMR
    const bmr = gender.value === 'male'
        ? 10 * w + 6.25 * h - 5 * a + 5
        : 10 * w + 6.25 * h - 5 * a - 161;

    const activityMultiplier =
        workouts.value <= 1 ? 1.25 :
        workouts.value <= 3 ? 1.42 :
        workouts.value <= 5 ? 1.55 : 1.72;

    const tdee = Math.round(bmr * activityMultiplier);

    const calorieAdjust =
        goal.value === 'cut' ? -450 :
        goal.value === 'lean' ? 250 :
        goal.value === 'bulk' ? 500 : 0;

    const targetCalories = Math.max(1350, Math.round(tdee + calorieAdjust));

    // ISSN Sports Nutrition Protein Guidelines (g/kg)
    const proteinPerKg =
        goal.value === 'cut' ? 2.2 :
        goal.value === 'lean' ? 2.0 :
        goal.value === 'bulk' ? 1.8 : 1.6;

    const dailyProtein = Math.round(w * proteinPerKg);
    const wheyScoops = Math.max(1, Math.min(3, Math.round((dailyProtein * 0.32) / 25)));

    // Creatine Monohydrate (0.05-0.06g/kg, minimum 5g/day)
    const creatineGrams = w >= 95 ? 6 : w >= 85 ? 5.5 : 5;

    // Hydration (liters/day)
    const waterLiters = Math.max(2.5, Math.round((w * 0.042 + workouts.value * 0.1) * 10) / 10);

    return {
        bmr: Math.round(bmr),
        tdee,
        targetCalories,
        dailyProtein,
        wheyScoops,
        creatineGrams,
        waterLiters,
    };
});

const recommendedStack = computed(() => {
    const prods = state.products || [];
    if (!prods.length) return [];

    const pickByCat = (slug, keyword = null) => {
        const inCat = prods.filter((p) => p.category?.slug === slug && p.stock > 0);
        if (keyword) {
            const match = inCat.find((p) => p.name.toLowerCase().includes(keyword));
            if (match) return match;
        }
        return inCat[0] || null;
    };

    const primary =
        goal.value === 'cut'
            ? (pickByCat('whey-protein', 'iso') || pickByCat('whey-protein'))
            : goal.value === 'bulk'
                ? (pickByCat('mass-gainer') || pickByCat('whey-protein'))
                : (pickByCat('whey-protein', 'whey') || pickByCat('whey-protein'));

    const creatine = pickByCat('creatine');
    const support =
        goal.value === 'cut'
            ? (pickByCat('fat-burner') || pickByCat('vitamins'))
            : (pickByCat('vitamins') || pickByCat('amino'));

    return [primary, creatine, support].filter(Boolean);
});

const stackSubtotal = computed(() =>
    recommendedStack.value.reduce((sum, p) => sum + Number(p.price || 0), 0)
);
const stackDiscounted = computed(() => Math.round(stackSubtotal.value * 0.9));

const calculatorFaqs = computed(() => [
    {
        q_en: 'How much protein do I need per day to build muscle?',
        a_en: 'According to the International Society of Sports Nutrition (ISSN), active gym-goers need 1.6g to 2.2g of protein per kilogram of body weight daily — higher (2.2g/kg) during fat loss to protect lean muscle.',
        q_ar: 'كم جرام بروتين أحتاج يومياً لبناء العضلات؟',
        a_ar: 'وفقاً لتوصيات الجمعية الدولية للتغذية الرياضية (ISSN)، يحتاج الرياضي بين 1.6 إلى 2.2 جرام بروتين لكل كيلوجرام من وزن الجسم يومياً، وتزيد النسبة أثناء التنشيف (2.2 جم/كجم) لحماية الكتلة العضلية.',
    },
    {
        q_en: 'How many scoops of Whey Protein should I take per day?',
        a_en: 'Most athletes take 1 to 2 scoops (25–50g protein) daily to conveniently close the gap between whole-food meals and their daily protein target — ideally post-workout or between meals.',
        q_ar: 'كم سكوب واي بروتين آخذ في اليوم؟',
        a_ar: 'أغلب الرياضيين يأخذون من 1 إلى 2 سكوب يومياً (25–50 جم بروتين) لسد الفجوة بين الأكل الطبيعي والاحتياج اليومي، ويفضل بعد التمرين مباشرة أو بين الوجبات.',
    },
    {
        q_en: 'What is the right daily Creatine Monohydrate dose and do I need a loading phase?',
        a_en: 'Take 5g of Creatine Monohydrate every single day (including rest days) with plenty of water. A loading phase is NOT required — consistent 5g daily saturates muscles within 3–4 weeks with zero stomach discomfort.',
        q_ar: 'ما هي جرعة الكرياتين اليومية وهل أحتاج فترة تحميل؟',
        a_ar: 'الجرعة المثالية هي 5 جرام كرياتين مونوهيدرات يومياً (حتى أيام الراحة) مع شرب 3–4 لتر ماء. فترة التحميل غير ضرورية؛ الاستمرار على 5 جرام يومياً يعطي نفس النتيجة بدون إجهاد للمعدة.',
    },
    {
        q_en: 'Which supplement stack saves me the most money in Egypt?',
        a_en: 'Adding your 3 recommended supplements together automatically unlocks 10% bundle savings (code STACK10), FREE nationwide shipping over 2,500 EGP, and a FREE shaker over 3,500 EGP.',
        q_ar: 'كيف أوفر أكثر عند شراء كورس المكملات في مصر؟',
        a_ar: 'عند إضافة الكورس المقترح من 3 منتجات تحصل تلقائياً على خصم 10% (كود STACK10)، وشحن مجاني لكل مصر للطلبات فوق 2,500 جنيه، وشيكر هدية للطلبات فوق 3,500 جنيه.',
    },
]);

const whatsAppPlanUrl = computed(() =>
    buildWhatsAppOrderUrl(
        ar.value
            ? `أهلاً Nutrition Shop! حسبت احتياجي على الحاسبة: الوزن ${weight.value} كجم، الهدف (${goal.value})، البروتين اليومي ${results.value.dailyProtein} جم، السعرات ${results.value.targetCalories}. عايز أطلب الكورس المناسب.`
            : `Hello Nutrition Shop! My calculator results: Weight ${weight.value}kg, Goal (${goal.value}), Daily Protein ${results.value.dailyProtein}g, Calories ${results.value.targetCalories} kcal. Please confirm my recommended stack!`
    )
);
</script>

<template>
    <div>
        <!-- Hero -->
        <section class="hero-mesh text-white py-12 sm:py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#FE831C]/15 border border-[#FE831C]/40 text-[#FE831C] text-xs font-extrabold uppercase tracking-wider">
                    <Calculator class="w-3.5 h-3.5" />
                    <span>{{ ar ? 'أداة علمية مجانية 100%' : 'Free Science-Backed Tool' }}</span>
                </div>
                <h1 class="font-display font-extrabold text-3xl sm:text-5xl uppercase tracking-tight">
                    {{ ar ? 'حاسبة البروتين والسعرات والكرياتين اليومية' : 'Daily Protein, Calorie & Creatine Calculator' }}
                </h1>
                <p class="text-slate-300 text-sm sm:text-base max-w-2xl leading-relaxed">
                    {{ ar
                        ? 'احسب احتياجك اليومي الدقيق من البروتين، السعرات، الكرياتين، والماء بناءً على وزنك وهدفك الرياضي — واحصل على كورس المكملات الأصلية الأنسب لك في مصر بخصم 10% تلقائي.'
                        : 'Calculate your exact daily protein grams, calories, creatine dose, and water intake based on your body metrics and goal — plus a live authentic Egypt supplement stack with 10% off.' }}
                </p>
            </div>
        </section>

        <!-- Main Interactive Calculator -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <div class="grid lg:grid-cols-12 gap-8 items-start">
                <!-- Left Inputs Card -->
                <div class="lg:col-span-6 bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-6 shadow-sm">
                    <h2 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">
                        {{ ar ? 'أدخل بياناتك' : 'Your Body Metrics' }}
                    </h2>

                    <!-- Gender -->
                    <div class="space-y-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-[#5C6370]">
                            {{ ar ? 'النوع' : 'Gender' }}
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="gender = 'male'"
                                class="h-11 rounded-xl font-bold text-sm border transition-all cursor-pointer"
                                :class="gender === 'male' ? 'bg-[#0D0F13] text-white border-[#0D0F13]' : 'bg-[#F6F7F9] text-slate-700 border-slate-200 hover:border-slate-300'"
                            >
                                {{ ar ? 'ذكر' : 'Male' }}
                            </button>
                            <button
                                type="button"
                                @click="gender = 'female'"
                                class="h-11 rounded-xl font-bold text-sm border transition-all cursor-pointer"
                                :class="gender === 'female' ? 'bg-[#0D0F13] text-white border-[#0D0F13]' : 'bg-[#F6F7F9] text-slate-700 border-slate-200 hover:border-slate-300'"
                            >
                                {{ ar ? 'أنثى' : 'Female' }}
                            </button>
                        </div>
                    </div>

                    <!-- Weight / Height / Age -->
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-[#5C6370]">{{ ar ? 'الوزن (كجم)' : 'Weight (kg)' }}</label>
                            <input
                                v-model.number="weight"
                                type="number"
                                min="35"
                                max="200"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 font-extrabold text-[#0D0F13] tabular-nums focus:outline-none focus:border-[#FE831C] focus:bg-white"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-[#5C6370]">{{ ar ? 'الطول (سم)' : 'Height (cm)' }}</label>
                            <input
                                v-model.number="height"
                                type="number"
                                min="130"
                                max="220"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 font-extrabold text-[#0D0F13] tabular-nums focus:outline-none focus:border-[#FE831C] focus:bg-white"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-[#5C6370]">{{ ar ? 'العمر (سنة)' : 'Age (years)' }}</label>
                            <input
                                v-model.number="age"
                                type="number"
                                min="15"
                                max="75"
                                class="w-full h-11 px-3.5 rounded-xl bg-[#F6F7F9] border border-slate-200 font-extrabold text-[#0D0F13] tabular-nums focus:outline-none focus:border-[#FE831C] focus:bg-white"
                            />
                        </div>
                    </div>

                    <!-- Training Days Slider -->
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="text-[#5C6370] uppercase tracking-wider">{{ ar ? 'أيام التمرين أسبوعياً' : 'Training Days / Week' }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-[#E1EBFF] text-[#1C61E7] font-extrabold tabular-nums">
                                {{ workouts }} {{ ar ? 'أيام' : 'days' }}
                            </span>
                        </div>
                        <input
                            v-model.number="workouts"
                            type="range"
                            min="0"
                            max="7"
                            class="w-full accent-[#FE831C] cursor-pointer"
                        />
                    </div>

                    <!-- Fitness Goal -->
                    <div class="space-y-2">
                        <label class="text-xs font-bold uppercase tracking-wider text-[#5C6370]">
                            {{ ar ? 'هدفك الرياضي' : 'Your Fitness Goal' }}
                        </label>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <button
                                v-for="g in goals"
                                :key="g.id"
                                type="button"
                                @click="goal = g.id"
                                class="p-3.5 rounded-2xl border text-start transition-all cursor-pointer"
                                :class="goal === g.id ? 'bg-[#FFF5EC] border-[#FE831C] ring-2 ring-[#FE831C]/20' : 'bg-[#F6F7F9] border-slate-200 hover:border-slate-300'"
                            >
                                <div class="font-extrabold text-sm text-[#0D0F13]">{{ g.label }}</div>
                                <div class="text-[11px] text-[#5C6370] mt-0.5">{{ g.desc }}</div>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right Live Results Card -->
                <div class="lg:col-span-6 space-y-5">
                    <div class="bg-[#0D0F13] text-white rounded-3xl p-6 sm:p-8 border border-white/10 space-y-6 shadow-xl">
                        <div class="flex items-center justify-between">
                            <h2 class="font-display font-extrabold text-2xl uppercase">
                                {{ ar ? 'نتائجك اليومية الدقيقة' : 'Your Daily Targets' }}
                            </h2>
                            <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold">
                                ISSN Formula
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="p-4 rounded-2xl bg-white/6 border border-white/10">
                                <div class="flex items-center gap-2 text-xs text-slate-300 font-semibold">
                                    <Dumbbell class="w-4 h-4 text-[#FE831C]" />
                                    <span>{{ ar ? 'البروتين اليومي' : 'Daily Protein' }}</span>
                                </div>
                                <div class="font-display font-extrabold text-4xl text-[#FE831C] mt-1 tabular-nums">
                                    {{ results.dailyProtein }}g
                                </div>
                                <div class="text-[11px] text-slate-400 mt-1">
                                    {{ ar ? `≈ ${results.wheyScoops} سكوب واي بروتين + وجباتك` : `≈ ${results.wheyScoops} whey scoop(s) + whole food` }}
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/6 border border-white/10">
                                <div class="flex items-center gap-2 text-xs text-slate-300 font-semibold">
                                    <Flame class="w-4 h-4 text-rose-400" />
                                    <span>{{ ar ? 'السعرات المستهدفة' : 'Target Calories' }}</span>
                                </div>
                                <div class="font-display font-extrabold text-4xl text-white mt-1 tabular-nums">
                                    {{ results.targetCalories.toLocaleString() }}
                                </div>
                                <div class="text-[11px] text-slate-400 mt-1">
                                    {{ ar ? `سعرات الثبات: ${results.tdee.toLocaleString()} سعر` : `Maintenance TDEE: ${results.tdee.toLocaleString()} kcal` }}
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/6 border border-white/10">
                                <div class="flex items-center gap-2 text-xs text-slate-300 font-semibold">
                                    <Sparkles class="w-4 h-4 text-[#6EA2FF]" />
                                    <span>{{ ar ? 'جرعة الكرياتين' : 'Creatine Dose' }}</span>
                                </div>
                                <div class="font-display font-extrabold text-3xl text-[#6EA2FF] mt-1 tabular-nums">
                                    {{ results.creatineGrams }}g / {{ ar ? 'يوم' : 'day' }}
                                </div>
                                <div class="text-[11px] text-slate-400 mt-1">
                                    {{ ar ? 'مونوهيدرات يومياً بدون تحميل' : 'Monohydrate daily · no loading needed' }}
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white/6 border border-white/10">
                                <div class="flex items-center gap-2 text-xs text-slate-300 font-semibold">
                                    <Droplets class="w-4 h-4 text-cyan-400" />
                                    <span>{{ ar ? 'الماء اليومي' : 'Daily Hydration' }}</span>
                                </div>
                                <div class="font-display font-extrabold text-3xl text-cyan-300 mt-1 tabular-nums">
                                    {{ results.waterLiters }}L
                                </div>
                                <div class="text-[11px] text-slate-400 mt-1">
                                    {{ ar ? 'ضروري لامتصاص البروتين والكرياتين' : 'Essential for creatine & recovery' }}
                                </div>
                            </div>
                        </div>

                        <a
                            :href="whatsAppPlanUrl"
                            target="_blank"
                            rel="noopener"
                            class="w-full h-11 rounded-xl bg-[#25D366]/18 hover:bg-[#25D366]/28 border border-[#25D366]/40 text-emerald-300 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors"
                        >
                            <MessageCircle class="w-4 h-4" />
                            <span>{{ ar ? 'أرسل نتيجتك لخبير التغذية على واتساب (مجاناً)' : 'Send Your Results to Our WhatsApp Coach (Free)' }}</span>
                        </a>
                    </div>

                    <!-- Recommended Live Stack -->
                    <div v-if="recommendedStack.length" class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div>
                                <div class="text-xs font-extrabold uppercase tracking-wider text-[#FE831C]">
                                    {{ ar ? 'الكورس المثالي لنتيجتك (خصم 10%)' : 'Recommended Stack for Your Goal (-10%)' }}
                                </div>
                                <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">
                                    {{ ar ? 'مكملات أصلية مختومة متوفرة الآن في مصر' : 'In-Stock Original Egypt Supplements' }}
                                </h3>
                            </div>
                            <div class="text-end">
                                <div class="text-xs text-slate-400 line-through tabular-nums">{{ formatPrice(stackSubtotal) }}</div>
                                <div class="font-display font-extrabold text-2xl text-[#FE831C] tabular-nums">{{ formatPrice(stackDiscounted) }}</div>
                            </div>
                        </div>

                        <div class="space-y-2.5">
                            <div
                                v-for="p in recommendedStack"
                                :key="p.id"
                                class="flex items-center gap-3 p-3 rounded-2xl bg-[#F6F7F9] border border-slate-100"
                            >
                                <RouterLink :to="`/product/${p.slug}`" class="shrink-0">
                                    <img :src="p.display_image" :alt="p.name" class="w-14 h-14 rounded-xl bg-white p-1.5 object-contain border border-slate-100" />
                                </RouterLink>
                                <div class="min-w-0 flex-1">
                                    <RouterLink :to="`/product/${p.slug}`" class="font-bold text-sm text-[#0D0F13] hover:text-[#FE831C] line-clamp-1">
                                        {{ p.name }}
                                    </RouterLink>
                                    <div class="text-xs text-[#5C6370]">{{ p.brand }} · {{ p.servings || p.weight }}</div>
                                    <div class="text-sm font-extrabold text-[#FE831C] tabular-nums mt-0.5">{{ formatPrice(p.price) }}</div>
                                </div>
                                <button
                                    type="button"
                                    @click="addToCart(p, 1, true)"
                                    class="h-9 px-3 rounded-xl bg-white border border-slate-200 hover:border-[#FE831C] text-xs font-bold text-[#0D0F13] cursor-pointer shrink-0"
                                >
                                    {{ ar ? 'أضف' : '+ Add' }}
                                </button>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="addStackToCart(recommendedStack)"
                            class="w-full h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 shadow-[0_10px_24px_rgba(254,131,28,0.3)] cursor-pointer transition-all"
                        >
                            <ShoppingBag class="w-4.5 h-4.5" />
                            <span>{{ ar ? `أضف الكورس الكامل بخصم 10% (${formatPrice(stackDiscounted)})` : `Add Complete Stack & Save 10% (${formatPrice(stackDiscounted)})` }}</span>
                        </button>

                        <div class="flex flex-wrap items-center justify-center gap-4 text-[11px] font-semibold text-[#5C6370]">
                            <span class="flex items-center gap-1"><ShieldCheck class="w-3.5 h-3.5 text-emerald-600" /> {{ ar ? 'فحص الختم عند الاستلام' : 'Inspect Seal on Delivery' }}</span>
                            <span class="flex items-center gap-1"><CheckCircle2 class="w-3.5 h-3.5 text-[#1C61E7]" /> {{ ar ? 'شحن مجاني فوق 2,500 ج' : 'Free Shipping over 2,500 EGP' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- FAQs -->
        <section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
            <FaqAccordion
                :items="calculatorFaqs"
                :title="ar ? 'أسئلة شائعة حول احتياج البروتين والكرياتين' : 'Protein & Creatine Calculator FAQs'"
            />
        </section>
    </div>
</template>
