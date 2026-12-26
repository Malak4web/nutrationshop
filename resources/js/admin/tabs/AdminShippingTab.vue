<script setup>
import { ref, computed, watch } from 'vue';
import {
    Truck,
    MapPin,
    Save,
    Search,
    RotateCcw,
    CopyCheck,
    CreditCard,
    CheckCircle2,
    SlidersHorizontal,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t, can, saveShippingConfig, formatPrice, notify } = useAdminStore();

const paymentOptions = [
    { id: 'cod', ar: 'عند الاستلام (COD)', en: 'Cash on Delivery' },
    { id: 'instapay', ar: 'إنستا باي', en: 'InstaPay' },
    { id: 'vodafone_cash', ar: 'فودافون كاش', en: 'Vodafone Cash' },
    { id: 'whatsapp', ar: 'واتساب', en: 'WhatsApp' },
];

const zones = ref([]);
const governorates = ref([]);
const freeShippingByAmountEnabled = ref(true);
const freeShippingThreshold = ref(2500);
const freeShippingByQtyEnabled = ref(false);
const freeShippingMinQty = ref(3);

const unifiedFeeInput = ref('');
const clearOverridesOnUnified = ref(false);
const saving = ref(false);
const searchQuery = ref('');
const activeZoneFilter = ref('all');

const syncFromStore = () => {
    const cfg = adminState.shippingConfig;
    if (cfg && Array.isArray(cfg.zones) && Array.isArray(cfg.governorates)) {
        zones.value = cfg.zones.map((z) => ({
            ...z,
            shipping_fee: Number(z.shipping_fee ?? 0),
            payment_methods: Array.isArray(z.payment_methods) ? [...z.payment_methods] : ['cod'],
        }));
        governorates.value = cfg.governorates.map((g) => ({
            ...g,
            custom_shipping_fee:
                g.custom_shipping_fee !== null && g.custom_shipping_fee !== undefined && g.custom_shipping_fee !== ''
                    ? Number(g.custom_shipping_fee)
                    : '',
            custom_payment_methods: Array.isArray(g.custom_payment_methods)
                ? [...g.custom_payment_methods]
                : null,
            is_active: g.is_active !== false,
        }));
    }
    if (adminState.settings) {
        freeShippingByAmountEnabled.value = (adminState.settings.free_shipping_by_amount_enabled ?? '1') === '1';
        freeShippingThreshold.value = Number(adminState.settings.free_shipping_threshold || 0);
        freeShippingByQtyEnabled.value = (adminState.settings.free_shipping_by_qty_enabled ?? '0') === '1';
        freeShippingMinQty.value = Math.max(1, Number(adminState.settings.free_shipping_min_qty || 3));
    }
};

watch(
    () => [adminState.shippingConfig, adminState.settings],
    syncFromStore,
    { immediate: true, deep: true }
);

const zonesByKey = computed(() => {
    const map = {};
    for (const z of zones.value) map[z.key] = z;
    return map;
});

const govCountByZone = (zoneKey) =>
    governorates.value.filter((g) => g.zone === zoneKey).length;

const customOverridesCount = computed(
    () =>
        governorates.value.filter(
            (g) =>
                (g.custom_shipping_fee !== '' && g.custom_shipping_fee !== null) ||
                g.custom_payment_methods !== null ||
                g.is_active === false
        ).length
);

const filteredGovernorates = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return governorates.value.filter((g) => {
        if (activeZoneFilter.value !== 'all' && g.zone !== activeZoneFilter.value) {
            return false;
        }
        if (!q) return true;
        return (
            g.name_en.toLowerCase().includes(q) ||
            g.name_ar.toLowerCase().includes(q)
        );
    });
});

const applyPriceToAllZones = (price, resetOverrides = false) => {
    const num = Number(price);
    if (Number.isNaN(num) || num < 0) {
        notify(t('يرجى إدخال سعر شحن صحيح.', 'Please enter a valid shipping fee.'), 'error');
        return;
    }
    zones.value.forEach((z) => {
        z.shipping_fee = num;
    });
    if (resetOverrides) {
        governorates.value.forEach((g) => {
            g.custom_shipping_fee = '';
        });
    }
    notify(
        t(
            `تم تطبيق سعر ${num} ج.م على جميع المناطق بنجاح (اضغط حفظ للتأكيد).`,
            `Applied ${num} EGP to all zones (click Save to persist).`
        )
    );
};

const applyUnifiedFee = () => {
    if (unifiedFeeInput.value === '' || unifiedFeeInput.value === null) return;
    applyPriceToAllZones(unifiedFeeInput.value, clearOverridesOnUnified.value);
};

const toggleZonePayment = (zone, methodId) => {
    if (!can('settings.manage')) return;
    const idx = zone.payment_methods.indexOf(methodId);
    if (idx === -1) {
        zone.payment_methods.push(methodId);
    } else if (zone.payment_methods.length > 1) {
        zone.payment_methods.splice(idx, 1);
    } else {
        notify(t('يجب تفعيل طريقة دفع واحدة على الأقل لكل منطقة.', 'At least one payment method must remain enabled.'), 'error');
    }
};

const applyZonePaymentsToAll = (sourceZone) => {
    if (!can('settings.manage')) return;
    zones.value.forEach((z) => {
        z.payment_methods = [...sourceZone.payment_methods];
    });
    notify(
        t(
            `تم تطبيق طرق دفع "${sourceZone.name_ar}" على جميع المناطق.`,
            `Applied ${sourceZone.name_en} payment methods to all zones.`
        )
    );
};

const enableCustomGovPayments = (gov) => {
    if (!can('settings.manage')) return;
    const zone = zonesByKey.value[gov.zone];
    gov.custom_payment_methods = zone ? [...zone.payment_methods] : ['cod', 'instapay', 'vodafone_cash', 'whatsapp'];
};

const resetGovPaymentsToZone = (gov) => {
    if (!can('settings.manage')) return;
    gov.custom_payment_methods = null;
};

const toggleGovPayment = (gov, methodId) => {
    if (!can('settings.manage') || !Array.isArray(gov.custom_payment_methods)) return;
    const idx = gov.custom_payment_methods.indexOf(methodId);
    if (idx === -1) {
        gov.custom_payment_methods.push(methodId);
    } else if (gov.custom_payment_methods.length > 1) {
        gov.custom_payment_methods.splice(idx, 1);
    } else {
        notify(t('يجب تفعيل طريقة دفع واحدة على الأقل.', 'At least one payment method is required.'), 'error');
    }
};

const resetGovernorate = (gov) => {
    if (!can('settings.manage')) return;
    gov.custom_shipping_fee = '';
    gov.custom_payment_methods = null;
    gov.is_active = true;
};

const effectiveFeeFor = (gov) => {
    if (gov.custom_shipping_fee !== '' && gov.custom_shipping_fee !== null && !Number.isNaN(Number(gov.custom_shipping_fee))) {
        return Number(gov.custom_shipping_fee);
    }
    return Number(zonesByKey.value[gov.zone]?.shipping_fee ?? 0);
};

const handleSave = async () => {
    if (!can('settings.manage')) return;
    saving.value = true;
    const payload = {
        free_shipping_by_amount_enabled: Boolean(freeShippingByAmountEnabled.value),
        free_shipping_threshold: Number(freeShippingThreshold.value || 0),
        free_shipping_by_qty_enabled: Boolean(freeShippingByQtyEnabled.value),
        free_shipping_min_qty: Math.max(1, Math.round(Number(freeShippingMinQty.value || 1))),
        zones: zones.value.map((z) => ({
            key: z.key,
            shipping_fee: Number(z.shipping_fee || 0),
            payment_methods: z.payment_methods,
        })),
        governorates: governorates.value.map((g) => ({
            name_en: g.name_en,
            zone: g.zone,
            custom_shipping_fee:
                g.custom_shipping_fee === '' || g.custom_shipping_fee === null
                    ? null
                    : Number(g.custom_shipping_fee),
            custom_payment_methods: Array.isArray(g.custom_payment_methods)
                ? g.custom_payment_methods
                : null,
            is_active: Boolean(g.is_active),
        })),
    };
    await saveShippingConfig(payload);
    saving.value = false;
};
</script>

<template>
    <div class="space-y-5">
        <!-- Top Action & Quick Unified Price Bar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#FE831C]/15 text-[#FE831C] flex items-center justify-center shrink-0">
                        <Truck class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="font-display font-extrabold text-lg text-[#0D0F13]">
                            {{ t('إدارة الشحن والمحافظات وطرق الدفع حسب المنطقة', 'Shipping Zones, Governorates & Regional Payments') }}
                        </h2>
                        <p class="text-xs text-slate-500">
                            {{ t('حدّد سعر الشحن وطرق الدفع لكل منطقة (القاهرة، الجيزة، الدلتا، الصعيد)، أو طبّق سعر واحد على كل المناطق، أو خصّص أي محافظة بمفردها.', 'Configure shipping rates and allowed payment methods per region, apply a unified fee to all zones, or override individual governorates.') }}
                        </p>
                    </div>
                </div>

                <button
                    v-if="can('settings.manage')"
                    type="button"
                    :disabled="saving"
                    @click="handleSave"
                    class="h-11 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] disabled:opacity-60 text-[#0D0F13] font-extrabold text-sm flex items-center gap-2 cursor-pointer shadow-md shadow-[#FE831C]/20 transition-all"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ saving ? t('جاري الحفظ...', 'Saving...') : t('حفظ إعدادات الشحن', 'Save Shipping Config') }}</span>
                </button>
            </div>

            <!-- Quick Unified Rate + Free Shipping Threshold -->
            <div class="grid md:grid-cols-12 gap-4 items-end text-xs">
                <div class="md:col-span-7 p-4 rounded-2xl bg-[#F6F7F9] border border-slate-200/80 space-y-2.5">
                    <div class="font-extrabold text-[#0D0F13] flex items-center gap-1.5">
                        <CopyCheck class="w-4 h-4 text-[#1C61E7]" />
                        <span>{{ t('تطبيق سعر شحن موحّد على كل المناطق بضغطة واحدة', 'Apply One Unified Shipping Price to All Zones') }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            v-model="unifiedFeeInput"
                            type="number"
                            min="0"
                            step="1"
                            :disabled="!can('settings.manage')"
                            :placeholder="t('مثال: 75 ج.م', 'e.g. 75 EGP')"
                            class="w-36 h-10 px-3 rounded-xl border border-slate-200 bg-white font-extrabold text-sm tabular-nums"
                        />
                        <button
                            type="button"
                            :disabled="!can('settings.manage') || unifiedFeeInput === ''"
                            @click="applyUnifiedFee"
                            class="h-10 px-4 rounded-xl bg-[#0D0F13] hover:bg-[#1C61E7] disabled:opacity-40 text-white font-bold text-xs cursor-pointer transition-colors"
                        >
                            {{ t('تطبيق على كل المناطق', 'Apply to All Zones') }}
                        </button>
                        <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600 cursor-pointer">
                            <input
                                v-model="clearOverridesOnUnified"
                                type="checkbox"
                                :disabled="!can('settings.manage')"
                                class="w-3.5 h-3.5 accent-[#FE831C]"
                            />
                            <span>{{ t('مع إلغاء الأسعار المخصصة للمحافظات', 'Also clear custom governorate prices') }}</span>
                        </label>
                    </div>
                </div>

                <div class="md:col-span-5 p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 space-y-3">
                    <div class="font-extrabold text-emerald-900">
                        {{ t('عروض الشحن المجاني (بمبلغ الطلب أو بعدد القطع)', 'Free Shipping Offers (By Order Amount OR Item Count)') }}
                    </div>

                    <!-- Rule 1: By Order Amount -->
                    <div class="p-2.5 rounded-xl bg-white/90 border border-emerald-200/80 space-y-1.5">
                        <label class="flex items-center justify-between gap-2 font-bold text-emerald-900 cursor-pointer">
                            <span>{{ t('شحن مجاني بمبلغ الأوردر (EGP)', 'Free Shipping by Order Amount (EGP)') }}</span>
                            <input
                                v-model="freeShippingByAmountEnabled"
                                type="checkbox"
                                :disabled="!can('settings.manage')"
                                class="w-4 h-4 accent-emerald-600 cursor-pointer"
                            />
                        </label>
                        <input
                            v-model.number="freeShippingThreshold"
                            type="number"
                            min="0"
                            step="50"
                            :disabled="!can('settings.manage') || !freeShippingByAmountEnabled"
                            class="w-full h-9 px-3 rounded-lg border border-emerald-200 bg-white font-extrabold text-sm tabular-nums text-emerald-900 disabled:opacity-45"
                        />
                    </div>

                    <!-- Rule 2: By Item Quantity -->
                    <div class="p-2.5 rounded-xl bg-white/90 border border-emerald-200/80 space-y-1.5">
                        <label class="flex items-center justify-between gap-2 font-bold text-emerald-900 cursor-pointer">
                            <span>{{ t('شحن مجاني عند شراء عدد قطع معين', 'Free Shipping by Minimum Items Count') }}</span>
                            <input
                                v-model="freeShippingByQtyEnabled"
                                type="checkbox"
                                :disabled="!can('settings.manage')"
                                class="w-4 h-4 accent-emerald-600 cursor-pointer"
                            />
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                v-model.number="freeShippingMinQty"
                                type="number"
                                min="1"
                                max="500"
                                step="1"
                                :disabled="!can('settings.manage') || !freeShippingByQtyEnabled"
                                class="w-full h-9 px-3 rounded-lg border border-emerald-200 bg-white font-extrabold text-sm tabular-nums text-emerald-900 disabled:opacity-45"
                            />
                            <span class="text-[11px] font-extrabold text-emerald-800 shrink-0">{{ t('قطعة فأكثر', 'items+') }}</span>
                        </div>
                    </div>

                    <p class="text-[11px] text-emerald-700 leading-snug">
                        {{ t('عند تفعيل العرضين معاً، يحصل العميل على شحن مجاني تلقائياً بمجرد تحقيق أي منهما (المبلغ أو عدد القطع).', 'When both offers are active, customers get FREE shipping as soon as they reach either the amount OR item count.') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- 4 Main Regional Zone Cards -->
        <div class="grid md:grid-cols-2 gap-4">
            <div
                v-for="zone in zones"
                :key="zone.key"
                class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4 shadow-2xs"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#0D0F13] text-[#FE831C] flex items-center justify-center shrink-0">
                            <MapPin class="w-4.5 h-4.5" />
                        </div>
                        <div>
                            <h3 class="font-display font-extrabold text-base text-[#0D0F13]">
                                {{ t(zone.name_ar, zone.name_en) }}
                            </h3>
                            <div class="text-[11px] font-bold text-slate-400">
                                {{ govCountByZone(zone.key) }} {{ t('محافظة', 'governorate(s)') }}
                            </div>
                        </div>
                    </div>

                    <button
                        v-if="can('settings.manage')"
                        type="button"
                        @click="applyPriceToAllZones(zone.shipping_fee, false)"
                        class="px-2.5 py-1.5 rounded-lg bg-[#E1EBFF] hover:bg-[#1C61E7] text-[#1C61E7] hover:text-white text-[11px] font-extrabold cursor-pointer transition-colors"
                        :title="t('تطبيق هذا السعر على القاهرة والجيزة والدلتا والصعيد', 'Apply this price to all 4 zones')"
                    >
                        {{ t('تطبيق السعر على الكل', 'Apply Fee to All') }}
                    </button>
                </div>

                <!-- Zone Shipping Fee -->
                <div class="text-xs">
                    <label class="block font-bold text-slate-600 mb-1">
                        {{ t('سعر الشحن للمنطقة (ج.م)', 'Zone Shipping Fee (EGP)') }}
                    </label>
                    <div class="relative">
                        <input
                            v-model.number="zone.shipping_fee"
                            type="number"
                            min="0"
                            step="1"
                            :disabled="!can('settings.manage')"
                            class="w-full h-11 px-3.5 rounded-xl border border-slate-200 font-display font-extrabold text-lg text-[#0D0F13] tabular-nums focus:outline-none focus:border-[#FE831C]"
                        />
                        <span class="absolute end-3 top-1/2 -translate-y-1/2 text-xs font-extrabold text-slate-400">EGP</span>
                    </div>
                </div>

                <!-- Zone Payment Methods -->
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-600 flex items-center gap-1">
                            <CreditCard class="w-3.5 h-3.5 text-[#FE831C]" />
                            <span>{{ t('طرق الدفع المتاحة في هذه المنطقة', 'Allowed Payment Methods') }}</span>
                        </span>
                        <button
                            v-if="can('settings.manage')"
                            type="button"
                            @click="applyZonePaymentsToAll(zone)"
                            class="text-[10px] font-bold text-[#1C61E7] hover:underline cursor-pointer"
                        >
                            {{ t('تعميم على الكل', 'Apply to all') }}
                        </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button
                            v-for="pm in paymentOptions"
                            :key="pm.id"
                            type="button"
                            :disabled="!can('settings.manage')"
                            @click="toggleZonePayment(zone, pm.id)"
                            class="h-9 px-2.5 rounded-xl border text-[11px] font-bold flex items-center justify-between gap-1.5 cursor-pointer transition-all"
                            :class="
                                zone.payment_methods.includes(pm.id)
                                    ? 'bg-[#0D0F13] text-white border-[#0D0F13]'
                                    : 'bg-slate-50 text-slate-400 border-slate-200 hover:border-slate-300'
                            "
                        >
                            <span class="truncate">{{ t(pm.ar, pm.en) }}</span>
                            <CheckCircle2 v-if="zone.payment_methods.includes(pm.id)" class="w-3.5 h-3.5 text-[#FE831C] shrink-0" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Per-Governorate Fine-Grained Overrides -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <SlidersHorizontal class="w-5 h-5 text-[#1C61E7]" />
                    <div>
                        <h3 class="font-display font-extrabold text-base text-[#0D0F13]">
                            {{ t('تخصيص كل محافظة على حدة (27 محافظة)', 'Individual Governorate Overrides (27 Governorates)') }}
                        </h3>
                        <p class="text-[11px] text-slate-500">
                            {{ t('اترك السعر فارغاً ليتم تطبيق سعر المنطقة تلقائياً، أو أدخل سعراً خاصاً أو طرق دفع مخصصة لأي محافظة.', 'Leave custom fee blank to inherit its zone fee, or customize price & payment methods for any specific governorate.') }}
                        </p>
                    </div>
                </div>
                <span
                    v-if="customOverridesCount > 0"
                    class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-800 text-xs font-extrabold"
                >
                    {{ customOverridesCount }} {{ t('محافظة مخصصة', 'customized') }}
                </span>
            </div>

            <!-- Search & Zone Filter Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="relative flex-1 min-w-52 max-w-sm">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        :placeholder="t('ابحث عن محافظة (مثال: الإسكندرية، أسوان...)', 'Search governorate...')"
                        class="w-full h-9 ps-9 pe-3 rounded-xl border border-slate-200 text-xs focus:outline-none focus:border-[#FE831C]"
                    />
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button
                        type="button"
                        @click="activeZoneFilter = 'all'"
                        class="h-8 px-3 rounded-lg text-xs font-bold cursor-pointer transition-colors"
                        :class="activeZoneFilter === 'all' ? 'bg-[#0D0F13] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    >
                        {{ t('الكل', 'All') }} ({{ governorates.length }})
                    </button>
                    <button
                        v-for="z in zones"
                        :key="z.key"
                        type="button"
                        @click="activeZoneFilter = z.key"
                        class="h-8 px-3 rounded-lg text-xs font-bold cursor-pointer transition-colors"
                        :class="activeZoneFilter === z.key ? 'bg-[#FE831C] text-[#0D0F13]' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                    >
                        {{ t(z.name_ar, z.name_en) }} ({{ govCountByZone(z.key) }})
                    </button>
                </div>
            </div>

            <!-- Governorates Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 text-start">
                            <th class="py-2.5 px-2 text-start font-extrabold">{{ t('مفعّل', 'Active') }}</th>
                            <th class="py-2.5 px-2 text-start font-extrabold">{{ t('المحافظة', 'Governorate') }}</th>
                            <th class="py-2.5 px-2 text-start font-extrabold">{{ t('المنطقة', 'Zone') }}</th>
                            <th class="py-2.5 px-2 text-start font-extrabold">{{ t('سعر شحن مخصص (اختياري)', 'Custom Fee (optional)') }}</th>
                            <th class="py-2.5 px-2 text-start font-extrabold">{{ t('السعر الفعلي', 'Effective') }}</th>
                            <th class="py-2.5 px-2 text-start font-extrabold">{{ t('طرق الدفع', 'Payment Methods') }}</th>
                            <th class="py-2.5 px-2 text-end font-extrabold"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr
                            v-for="gov in filteredGovernorates"
                            :key="gov.name_en"
                            :class="!gov.is_active ? 'opacity-55 bg-slate-50/70' : 'hover:bg-slate-50/60'"
                        >
                            <!-- Active Toggle -->
                            <td class="py-3 px-2">
                                <input
                                    v-model="gov.is_active"
                                    type="checkbox"
                                    :disabled="!can('settings.manage')"
                                    class="w-4 h-4 accent-[#FE831C] cursor-pointer"
                                />
                            </td>

                            <!-- Name -->
                            <td class="py-3 px-2">
                                <div class="font-extrabold text-[#0D0F13]">{{ gov.name_ar }}</div>
                                <div class="text-[10px] text-slate-400">{{ gov.name_en }}</div>
                            </td>

                            <!-- Zone Selector -->
                            <td class="py-3 px-2">
                                <select
                                    v-model="gov.zone"
                                    :disabled="!can('settings.manage')"
                                    class="h-8 px-2 rounded-lg border border-slate-200 bg-white font-bold text-[11px]"
                                >
                                    <option v-for="z in zones" :key="z.key" :value="z.key">
                                        {{ t(z.name_ar, z.name_en) }}
                                    </option>
                                </select>
                            </td>

                            <!-- Custom Shipping Fee -->
                            <td class="py-3 px-2">
                                <input
                                    v-model="gov.custom_shipping_fee"
                                    type="number"
                                    min="0"
                                    step="1"
                                    :disabled="!can('settings.manage')"
                                    :placeholder="t(`تلقائي (${zonesByKey[gov.zone]?.shipping_fee ?? 0})`, `Auto (${zonesByKey[gov.zone]?.shipping_fee ?? 0})`)"
                                    class="w-32 h-8 px-2.5 rounded-lg border text-xs font-bold tabular-nums"
                                    :class="
                                        gov.custom_shipping_fee !== '' && gov.custom_shipping_fee !== null
                                            ? 'border-[#FE831C] bg-orange-50/50 text-[#0D0F13]'
                                            : 'border-slate-200 bg-white text-slate-600'
                                    "
                                />
                            </td>

                            <!-- Effective Fee Badge -->
                            <td class="py-3 px-2">
                                <span
                                    class="inline-flex items-center px-2 py-1 rounded-lg font-extrabold tabular-nums"
                                    :class="
                                        gov.custom_shipping_fee !== '' && gov.custom_shipping_fee !== null
                                            ? 'bg-[#FE831C]/15 text-[#C65D07]'
                                            : 'bg-slate-100 text-slate-700'
                                    "
                                >
                                    {{ formatPrice(effectiveFeeFor(gov)) }}
                                </span>
                            </td>

                            <!-- Payment Methods Override -->
                            <td class="py-3 px-2">
                                <div v-if="gov.custom_payment_methods === null" class="flex items-center gap-2">
                                    <span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold">
                                        {{ t('حسب المنطقة', 'Zone Default') }}
                                        ({{ zonesByKey[gov.zone]?.payment_methods?.length || 0 }})
                                    </span>
                                    <button
                                        v-if="can('settings.manage')"
                                        type="button"
                                        @click="enableCustomGovPayments(gov)"
                                        class="text-[11px] font-bold text-[#1C61E7] hover:underline cursor-pointer"
                                    >
                                        {{ t('تخصيص', 'Customize') }}
                                    </button>
                                </div>
                                <div v-else class="flex flex-wrap items-center gap-1">
                                    <button
                                        v-for="pm in paymentOptions"
                                        :key="pm.id"
                                        type="button"
                                        :disabled="!can('settings.manage')"
                                        @click="toggleGovPayment(gov, pm.id)"
                                        class="px-2 py-1 rounded-md text-[10px] font-bold border cursor-pointer transition-colors"
                                        :class="
                                            gov.custom_payment_methods.includes(pm.id)
                                                ? 'bg-[#0D0F13] text-white border-[#0D0F13]'
                                                : 'bg-white text-slate-400 border-slate-200'
                                        "
                                    >
                                        {{ t(pm.ar, pm.en) }}
                                    </button>
                                    <button
                                        v-if="can('settings.manage')"
                                        type="button"
                                        @click="resetGovPaymentsToZone(gov)"
                                        class="text-[10px] font-bold text-rose-600 hover:underline ms-1 cursor-pointer"
                                    >
                                        {{ t('افتراضي', 'Inherit') }}
                                    </button>
                                </div>
                            </td>

                            <!-- Reset Row -->
                            <td class="py-3 px-2 text-end">
                                <button
                                    v-if="
                                        can('settings.manage') &&
                                        ((gov.custom_shipping_fee !== '' && gov.custom_shipping_fee !== null) ||
                                            gov.custom_payment_methods !== null ||
                                            !gov.is_active)
                                    "
                                    type="button"
                                    @click="resetGovernorate(gov)"
                                    class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 cursor-pointer"
                                    :title="t('إعادة المحافظة للوضع الافتراضي للمنطقة', 'Reset to zone defaults')"
                                >
                                    <RotateCcw class="w-3.5 h-3.5" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Sticky Bottom Save Button -->
            <div v-if="can('settings.manage')" class="pt-3 border-t border-slate-100 flex justify-end">
                <button
                    type="button"
                    :disabled="saving"
                    @click="handleSave"
                    class="h-11 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] disabled:opacity-60 text-[#0D0F13] font-extrabold text-sm flex items-center gap-2 cursor-pointer transition-all"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ saving ? t('جاري الحفظ...', 'Saving...') : t('حفظ جميع تغييرات الشحن والمحافظات', 'Save All Shipping & Zone Changes') }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
