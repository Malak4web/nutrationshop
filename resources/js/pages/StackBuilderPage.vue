<script setup>
import StackBuilder from '../components/StackBuilder.vue';
import { CheckCircle2, Layers, ShieldCheck } from 'lucide-vue-next';
</script>

<template>
    <div>
        <section class="hero-mesh text-white py-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <h1 class="font-display font-extrabold text-4xl sm:text-6xl uppercase tracking-tight">
                    Custom Supplement <span class="text-[#FE831C]">Stack Builder</span>
                </h1>
                <p class="text-slate-300 text-sm sm:text-base mt-2 max-w-2xl">
                    Tell us your training goal and budget tier — get a complete, synergistic 3-product stack with an automatic 10% bundle discount (`STACK10`).
                </p>
            </div>
        </section>

        <StackBuilder />

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-14">
            <div class="grid md:grid-cols-3 gap-5">
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-2">
                    <Layers class="w-6 h-6 text-[#FE831C]" />
                    <h3 class="font-bold text-base text-[#0D0F13]">Zero Guesswork Synergy</h3>
                    <p class="text-xs text-[#5C6370] leading-relaxed">
                        Every stack pairs complementary mechanisms — e.g. fast Whey Isolate + Creatine Monohydrate + Intra-Workout EAAs — so nothing overlaps unnecessarily.
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-2">
                    <CheckCircle2 class="w-6 h-6 text-emerald-600" />
                    <h3 class="font-bold text-base text-[#0D0F13]">Instant 10% Bundle Discount</h3>
                    <p class="text-xs text-[#5C6370] leading-relaxed">
                        Adding a complete stack automatically unlocks `STACK10` in your cart, plus Free Express Shipping over 2,500 EGP and a Free Pro Shaker over 3,500 EGP.
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-2">
                    <ShieldCheck class="w-6 h-6 text-[#1C61E7]" />
                    <h3 class="font-bold text-base text-[#0D0F13]">100% Live MySQL Stock</h3>
                    <p class="text-xs text-[#5C6370] leading-relaxed">
                        Recommendations are pulled directly from real in-stock inventory ready for immediate dispatch across Egypt.
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
