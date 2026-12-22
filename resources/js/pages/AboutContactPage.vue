<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { Phone, MessageCircle, Truck, ShieldCheck, Clock, MapPin } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const route = useRoute();
const isReturnPolicyRoute = computed(() => route.name === 'return-policy' || route.path.includes('return-policy'));
const { state, buildWhatsAppOrderUrl } = useStore();
</script>

<template>
    <div>
        <section class="hero-mesh text-white py-14">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
                <h1 v-if="isReturnPolicyRoute" class="font-display font-extrabold text-4xl sm:text-6xl uppercase tracking-tight">
                    <template v-if="state.lang === 'ar'">سياسة الاسترجاع <span class="text-[#FE831C]">والاستبدال (14 يوماً)</span></template>
                    <template v-else>14-Day Return & <span class="text-[#FE831C]">Refund Policy</span></template>
                </h1>
                <h1 v-else class="font-display font-extrabold text-4xl sm:text-6xl uppercase tracking-tight">
                    <template v-if="state.lang === 'ar'">ضمان الأصالة <span class="text-[#FE831C]">والدعم 24/7 في مصر</span></template>
                    <template v-else>Authenticity & <span class="text-[#FE831C]">24/7 Egypt Support</span></template>
                </h1>
                <p class="text-slate-300 text-sm sm:text-base max-w-2xl">
                    <template v-if="isReturnPolicyRoute">
                        {{ state.lang === 'ar'
                            ? 'سياسة استرجاع واستبدال واضحة ومجانية خلال 14 يوماً لجميع طلبات NUTRITION SHOP مصر مع استرجاع مجاني عبر المندوب بدون أي رسوم إضافية.'
                            : 'Transparent 14-day return, exchange, and full refund policy for all NUTRITION SHOP Egypt orders — free courier return pickup nationwide with zero restocking fees.' }}
                    </template>
                    <template v-else>
                        {{ state.lang === 'ar'
                            ? 'NUTRITION SHOP — القوة تبدأ من هنا. نوفر مكملات غذائية عالمية ومحلية أصلية ومختومة 100% بشحن سريع لجميع الـ 27 محافظة مع الدفع عند الاستلام واستشارات مجانية.'
                            : 'NUTRITION SHOP — Strength Starts Here. We deliver 100% factory-sealed, authentic international & Egyptian sports nutrition across all 27 governorates with Cash on Delivery and direct specialist support.' }}
                    </template>
                </p>
            </div>
        </section>

        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid lg:grid-cols-12 gap-8">
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4">
                    <h2 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">
                        {{ state.lang === 'ar' ? 'التواصل المباشر' : 'Direct Contact' }}
                    </h2>

                    <a
                        :href="`tel:${state.store.phone.replace(/\s+/g, '')}`"
                        class="flex items-center gap-3.5 p-4 rounded-2xl bg-[#F6F7F9] hover:bg-[#E1EBFF] transition-colors"
                    >
                        <div class="w-11 h-11 rounded-xl bg-[#1C61E7] text-white flex items-center justify-center shrink-0">
                            <Phone class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="text-xs font-bold text-[#5C6370]">{{ state.lang === 'ar' ? 'الخط الساخن 24/7' : '24/7 Hotline' }}</div>
                            <div dir="ltr" class="text-base font-extrabold text-[#0D0F13] tabular-nums">{{ state.store.phone }}</div>
                        </div>
                    </a>

                    <a
                        :href="buildWhatsAppOrderUrl(state.lang === 'ar' ? 'أهلاً Nutrition Shop! عندي استفسار عن المكملات.' : 'Hello Nutrition Shop! I have a question about supplements.')"
                        target="_blank"
                        rel="noopener"
                        class="flex items-center gap-3.5 p-4 rounded-2xl bg-[#25D366]/12 hover:bg-[#25D366]/20 transition-colors"
                    >
                        <div class="w-11 h-11 rounded-xl bg-[#25D366] text-white flex items-center justify-center shrink-0">
                            <MessageCircle class="w-5 h-5" />
                        </div>
                        <div>
                            <div class="text-xs font-bold text-[#128C7E]">{{ state.lang === 'ar' ? 'خبير المكملات على واتساب' : 'WhatsApp Supplement Coach' }}</div>
                            <div class="text-base font-extrabold text-[#0D0F13]">{{ state.lang === 'ar' ? 'محادثة وطلب فوري' : 'Instant Chat & Ordering' }}</div>
                        </div>
                    </a>

                    <div class="flex items-center gap-3 text-xs text-[#5C6370] pt-2">
                        <MapPin class="w-4 h-4 text-[#FE831C] shrink-0" />
                        <span>{{ state.lang === 'ar' ? 'نخدم القاهرة، الجيزة، الإسكندرية، الدلتا، مدن القناة، الصعيد والبحر الأحمر' : 'Serving Cairo, Giza, Alexandria, Delta, Canal Cities, Upper Egypt & Red Sea' }}</span>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 space-y-5">
                <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-5">
                    <h2 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">
                        {{ state.lang === 'ar' ? 'الشحن والضمان لجميع محافظات مصر' : 'All-Egypt Shipping & Guarantee' }}
                    </h2>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-1.5">
                            <Truck class="w-5 h-5 text-[#FE831C]" />
                            <div class="font-bold text-sm text-[#0D0F13]">{{ state.lang === 'ar' ? 'شحن سريع القاهرة والجيزة' : 'Cairo & Giza Express' }}</div>
                            <p class="text-xs text-[#5C6370]">{{ state.lang === 'ar' ? 'توصيل في نفس اليوم أو اليوم التالي مباشرةً لباب المنزل.' : 'Same-day or next-day courier delivery right to your doorstep.' }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-1.5">
                            <Clock class="w-5 h-5 text-[#1C61E7]" />
                            <div class="font-bold text-sm text-[#0D0F13]">{{ state.lang === 'ar' ? 'باقي محافظات مصر' : 'All Other Governorates' }}</div>
                            <p class="text-xs text-[#5C6370]">{{ state.lang === 'ar' ? 'توصيل سريع خلال 24–48 ساعة. شحن مجاني للطلبات فوق 2,500 جنيه.' : '24–48 hours fast shipping across Egypt. Free shipping over 2,500 EGP.' }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#F6F7F9] space-y-1.5 sm:col-span-2">
                            <ShieldCheck class="w-5 h-5 text-emerald-600" />
                            <div class="font-bold text-sm text-[#0D0F13]">{{ state.lang === 'ar' ? 'تعهد الأصالة 100% — مختوم بختم المصنع' : '100% Sealed Authenticity Pledge' }}</div>
                            <p class="text-xs text-[#5C6370]">
                                {{ state.lang === 'ar'
                                    ? 'يتم فحص كل منتج من Kevin Levrone وAzgard وNutrex وMuscleTech وRedcon1 وNOW Foods وCooper Pharma وVertex قبل الشحن، ويمكنك معاينة الختم الأصلي ورقم التشغيلة عند الاستلام قبل الدفع.'
                                    : 'Every supplement from Kevin Levrone, Azgard, Nutrex, MuscleTech, Redcon1, NOW Foods, Cooper Pharma, and Vertex is inspected before dispatch. You can verify the factory seal upon delivery before paying.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Explicit 14-Day Return & Refund Policy (Required for Google Merchant Center Verification) -->
                <div id="return-policy" class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 space-y-4">
                    <h2 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">
                        {{ state.lang === 'ar' ? 'سياسة الاستبدال والاسترجاع (14 يوماً)' : '14-Day Return, Exchange & Refund Policy' }}
                    </h2>
                    <div class="space-y-2.5 text-xs sm:text-sm text-[#5C6370] leading-relaxed">
                        <p>
                            <strong class="text-[#0D0F13]">{{ state.lang === 'ar' ? 'مدة الاسترجاع والاستبدال:' : 'Return & Exchange Window:' }}</strong>
                            {{ state.lang === 'ar'
                                ? 'نقبل الاسترجاع والاستبدال خلال 14 يوماً من تاريخ الاستلام لجميع المنتجات (سواء كانت تالفة أو غير مستخدمة) في حالتها الأصلية المختومة بختم المصنع.'
                                : 'NUTRITION SHOP Egypt accepts returns and exchanges for both defective and non-defective products within 14 days of delivery, provided the item is unopened and in its original factory-sealed condition.' }}
                        </p>
                        <p>
                            <strong class="text-[#0D0F13]">{{ state.lang === 'ar' ? 'طريقة الاسترجاع والتكلفة:' : 'Return Method & Fees:' }}</strong>
                            {{ state.lang === 'ar'
                                ? 'استرجاع مجاني عبر مندوب الشحن في جميع محافظات مصر (بدون أي رسوم إعادة تخزين). لبدء طلب استرجاع، تواصل معنا عبر واتساب أو الهاتف على +20 122 828 8658 مع رقم الطلب.'
                                : 'Free return pickup via courier anywhere in Egypt with zero restocking fees. To initiate a return or exchange, contact our Cairo support team via WhatsApp or phone at +20 122 828 8658 with your order number.' }}
                        </p>
                        <p>
                            <strong class="text-[#0D0F13]">{{ state.lang === 'ar' ? 'رد المبلغ:' : 'Refund Processing:' }}</strong>
                            {{ state.lang === 'ar'
                                ? 'يتم رد المبلغ كاملاً خلال 3–5 أيام عمل عبر إنستاباي أو فودافون كاش أو نقداً عند الاستبدال.'
                                : 'Approved refunds are processed in full within 3–5 business days via InstaPay, Vodafone Cash, or cash upon exchange.' }}
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
