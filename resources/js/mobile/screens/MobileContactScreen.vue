<script setup>
import { Phone, MessageCircle, ShieldCheck, Truck } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';

const { state, buildWhatsAppOrderUrl } = useStore();
</script>

<template>
    <div class="p-4 space-y-4">
        <div class="rounded-[24px] bg-[#0D0F13] text-white p-5 space-y-2">
            <h2 class="font-display font-extrabold text-2xl">
                {{ state.lang === 'ar' ? 'دعم 24/7 وضمان الأصالة' : '24/7 Egypt Support' }}
            </h2>
            <p class="text-xs text-slate-300 leading-relaxed">
                {{ state.lang === 'ar' ? 'كل منتجاتنا أصلية ومختومة 100% مع شحن سريع لجميع محافظات مصر والدفع عند الاستلام.' : '100% sealed original supplements with fast delivery across all 27 Egyptian governorates.' }}
            </p>
        </div>

        <a
            :href="buildWhatsAppOrderUrl('Hello Nutrition Shop! I have a question.')"
            target="_blank"
            rel="noopener"
            class="flex items-center gap-3.5 p-4 rounded-[22px] bg-[#25D366] text-white shadow-md active:scale-[0.98]"
        >
            <MessageCircle class="w-6 h-6 shrink-0" />
            <div>
                <div class="text-sm font-extrabold">{{ state.lang === 'ar' ? 'تواصل عبر واتساب الآن' : 'Chat on WhatsApp Now' }}</div>
                <div class="text-[11px] opacity-90">{{ state.lang === 'ar' ? 'رد فوري واستشارات مكملات' : 'Instant supplement advice & orders' }}</div>
            </div>
        </a>

        <a
            :href="`tel:${state.store.phone.replace(/\s+/g, '')}`"
            class="flex items-center gap-3.5 p-4 rounded-[22px] bg-white border border-slate-200 active:scale-[0.98]"
        >
            <span class="w-11 h-11 rounded-2xl bg-[#E1EBFF] text-[#1C61E7] flex items-center justify-center shrink-0">
                <Phone class="w-5 h-5" />
            </span>
            <div>
                <div class="text-xs font-bold text-[#5C6370]">{{ state.lang === 'ar' ? 'الخط الساخن 24 ساعة' : '24/7 Direct Hotline' }}</div>
                <div dir="ltr" class="text-base font-extrabold text-[#0D0F13] tabular-nums">{{ state.store.phone }}</div>
            </div>
        </a>

        <div class="grid grid-cols-2 gap-3">
            <div class="bg-white rounded-[22px] p-4 border border-slate-100 space-y-1.5">
                <Truck class="w-5 h-5 text-[#FE831C]" />
                <div class="text-xs font-extrabold text-[#0D0F13]">{{ state.lang === 'ar' ? 'شحن 24–48 ساعة' : '24–48h Express' }}</div>
                <p class="text-[11px] text-[#5C6370]">{{ state.lang === 'ar' ? 'مجاني فوق 2,500 ج.م' : 'Free over 2,500 EGP' }}</p>
            </div>
            <div class="bg-white rounded-[22px] p-4 border border-slate-100 space-y-1.5">
                <ShieldCheck class="w-5 h-5 text-emerald-600" />
                <div class="text-xs font-extrabold text-[#0D0F13]">{{ state.lang === 'ar' ? 'أصلي 100%' : '100% Sealed' }}</div>
                <p class="text-[11px] text-[#5C6370]">{{ state.lang === 'ar' ? 'افحص العبوة قبل الدفع' : 'Inspect before paying' }}</p>
            </div>
        </div>
    </div>
</template>
