<script setup>
import { ref } from 'vue';
import { Trash2, Tag, Plus } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, formatPrice, t, can, createCoupon, toggleCoupon, deleteCoupon } = useAdminStore();

const form = ref({
    code: '',
    title: '',
    type: 'percent',
    value: 10,
    min_order_amount: 1000,
    max_uses: '',
    expires_at: '',
});

const submit = async () => {
    const res = await createCoupon({
        ...form.value,
        max_uses: form.value.max_uses ? Number(form.value.max_uses) : null,
        expires_at: form.value.expires_at || null,
    });
    if (res) {
        form.value = { code: '', title: '', type: 'percent', value: 10, min_order_amount: 1000, max_uses: '', expires_at: '' };
    }
};

const handleDelete = async (c) => {
    if (!confirm(t(`حذف كود الخصم ${c.code}؟`, `Delete promo code ${c.code}?`))) return;
    await deleteCoupon(c);
};
</script>

<template>
    <div class="space-y-5">
        <form
            v-if="can('coupons.manage')"
            @submit.prevent="submit"
            class="bg-white rounded-2xl border border-slate-200 p-5 grid sm:grid-cols-6 gap-3 items-end"
        >
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ t('الكود', 'Code') }}</label>
                <input v-model="form.code" required placeholder="GYM20" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs font-bold uppercase" />
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ t('العنوان', 'Title') }}</label>
                <input v-model="form.title" required placeholder="20% Weekend Promo" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs" />
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ t('النوع والقيمة', 'Type & Value') }}</label>
                <div class="flex gap-1.5">
                    <select v-model="form.type" class="h-9 px-2 rounded-lg border border-slate-200 text-xs font-bold bg-white">
                        <option value="percent">%</option>
                        <option value="fixed">EGP</option>
                    </select>
                    <input v-model.number="form.value" type="number" min="1" required class="w-full h-9 px-2 rounded-lg border border-slate-200 text-xs font-bold" />
                </div>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ t('أقل طلب (EGP)', 'Min Order') }}</label>
                <input v-model.number="form.min_order_amount" type="number" min="0" required class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs font-bold" />
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-600 mb-1">{{ t('أقصى استخدام', 'Max Uses') }}</label>
                <input v-model="form.max_uses" type="number" min="1" :placeholder="t('غير محدود', 'Unlimited')" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs" />
            </div>
            <button type="submit" class="h-9 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold text-xs flex items-center justify-center gap-1 cursor-pointer transition-colors">
                <Plus class="w-3.5 h-3.5" />
                <span>{{ t('إنشاء كود', 'Create') }}</span>
            </button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
            <div v-if="!adminState.coupons.length" class="p-8 text-center text-xs text-slate-400">
                {{ t('لا توجد أكواد خصم حالياً.', 'No promo codes yet.') }}
            </div>
            <div v-for="c in adminState.coupons" :key="c.id" class="p-4 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="px-2.5 py-1 rounded-lg bg-[#FE831C]/15 text-[#FE831C] font-extrabold flex items-center gap-1">
                        <Tag class="w-3.5 h-3.5" />
                        <span>{{ c.code }}</span>
                    </span>
                    <span class="font-bold text-[#0D0F13]">{{ c.title }}</span>
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold tabular-nums">
                        {{ c.type === 'percent' ? `${c.value}%` : formatPrice(c.value) }}
                    </span>
                    <span class="text-slate-500">({{ t('أقل طلب:', 'Min') }} {{ formatPrice(c.min_order_amount) }})</span>
                    <span class="text-[11px] text-[#1C61E7] font-bold tabular-nums">
                        {{ t('استُخدم:', 'Used:') }} {{ c.used_count || 0 }}{{ c.max_uses ? ` / ${c.max_uses}` : '' }}
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        v-if="can('coupons.manage')"
                        type="button"
                        @click="toggleCoupon(c)"
                        class="px-3 py-1.5 rounded-lg font-bold cursor-pointer"
                        :class="c.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                    >
                        {{ c.is_active ? t('مفعّل', 'Active') : t('متوقف', 'Paused') }}
                    </button>
                    <button
                        v-if="can('coupons.manage')"
                        type="button"
                        @click="handleDelete(c)"
                        class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
