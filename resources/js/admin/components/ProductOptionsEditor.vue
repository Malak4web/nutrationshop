<script setup>
import { ref } from 'vue';
import { Sliders, Plus, Trash2, Sparkles } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);

const { adminState, isAr, t } = useAdminStore();

const selectedAttrId = ref('');
const customName = ref('');
const customNameAr = ref('');
const customType = ref('pills');

const cloneGroups = () =>
    (props.modelValue || []).map((g) => ({
        ...g,
        values: (g.values || []).map((v) => ({ ...v })),
    }));

const updateGroups = (next) => {
    emit('update:modelValue', next);
};

const addFromSavedAttribute = () => {
    const attr = (adminState.attributes || []).find((a) => String(a.id) === String(selectedAttrId.value));
    if (!attr) return;

    const next = cloneGroups();
    if (next.some((g) => g.attribute_id === attr.id || g.name.toLowerCase() === attr.name.toLowerCase())) {
        selectedAttrId.value = '';
        return;
    }

    const initialValues = (attr.preset_values || []).length
        ? attr.preset_values.map((p) => ({
              label: p.label,
              label_ar: p.label_ar || '',
              color: p.color || (attr.type === 'swatch' ? '#FE831C' : ''),
              price_delta: 0,
              stock: '',
          }))
        : [{ label: '', label_ar: '', color: attr.type === 'swatch' ? '#FE831C' : '', price_delta: 0, stock: '' }];

    next.push({
        attribute_id: attr.id,
        name: attr.name,
        name_ar: attr.name_ar || '',
        type: attr.type || 'pills',
        required: true,
        values: initialValues,
    });
    updateGroups(next);
    selectedAttrId.value = '';
};

const addCustomGroup = () => {
    const name = customName.value.trim();
    if (!name) return;
    const next = cloneGroups();
    next.push({
        attribute_id: null,
        name,
        name_ar: customNameAr.value.trim(),
        type: customType.value,
        required: true,
        values: [{ label: '', label_ar: '', color: customType.value === 'swatch' ? '#FE831C' : '', price_delta: 0, stock: '' }],
    });
    updateGroups(next);
    customName.value = '';
    customNameAr.value = '';
};

const removeGroup = (idx) => {
    const next = cloneGroups();
    next.splice(idx, 1);
    updateGroups(next);
};

const addValueRow = (groupIdx) => {
    const next = cloneGroups();
    const g = next[groupIdx];
    g.values.push({
        label: '',
        label_ar: '',
        color: g.type === 'swatch' ? '#FE831C' : '',
        price_delta: 0,
        stock: '',
    });
    updateGroups(next);
};

const removeValueRow = (groupIdx, valIdx) => {
    const next = cloneGroups();
    next[groupIdx].values.splice(valIdx, 1);
    updateGroups(next);
};

const mutateValue = (groupIdx, valIdx, field, value) => {
    const next = cloneGroups();
    next[groupIdx].values[valIdx][field] = value;
    updateGroups(next);
};

const mutateGroup = (groupIdx, field, value) => {
    const next = cloneGroups();
    next[groupIdx][field] = value;
    updateGroups(next);
};
</script>

<template>
    <div class="rounded-2xl border border-slate-200 bg-[#F8F9FB] p-4 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <Sliders class="w-4 h-4 text-[#FE831C]" />
                <span class="text-xs font-extrabold text-[#0D0F13]">
                    {{ t('خصائص وخيارات هذا المنتج (اختياري وداينمك بالكامل)', 'Dynamic Product Options & Variants') }}
                </span>
            </div>
            <span class="text-[10px] font-bold text-slate-500">
                {{ (modelValue || []).length }} {{ t('مجموعة خيارات', 'option groups') }}
            </span>
        </div>

        <!-- Attach from Saved Global Attributes -->
        <div v-if="(adminState.attributes || []).length" class="flex flex-wrap gap-2">
            <select
                v-model="selectedAttrId"
                class="flex-1 min-w-[180px] h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs font-bold"
            >
                <option value="">{{ t('اختر من الخصائص المحفوظة...', 'Attach a saved attribute...') }}</option>
                <option v-for="attr in adminState.attributes" :key="attr.id" :value="attr.id">
                    {{ isAr && attr.name_ar ? `${attr.name_ar} (${attr.name})` : attr.name }} [{{ attr.type }}]
                </option>
            </select>
            <button
                type="button"
                @click="addFromSavedAttribute"
                :disabled="!selectedAttrId"
                class="h-9 px-3.5 rounded-xl bg-[#0D0F13] disabled:opacity-40 text-[#FE831C] text-xs font-extrabold flex items-center gap-1 cursor-pointer"
            >
                <Plus class="w-3.5 h-3.5" />
                <span>{{ t('إضافة للمنتج', 'Attach') }}</span>
            </button>
        </div>

        <!-- Or Create Ad-hoc Custom Option Group -->
        <div class="flex flex-wrap gap-2 items-center">
            <input
                v-model="customName"
                type="text"
                :placeholder="t('أو أضف خاصية مخصصة (EN)...', 'Or add custom option (EN)...')"
                class="flex-1 min-w-[130px] h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs"
            />
            <input
                v-model="customNameAr"
                type="text"
                :placeholder="t('بالعربي (اختياري)', 'Arabic label (opt)')"
                class="flex-1 min-w-[120px] h-9 px-3 rounded-xl border border-slate-200 bg-white text-xs"
            />
            <select v-model="customType" class="h-9 px-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold">
                <option value="pills">{{ t('أزرار', 'Pills') }}</option>
                <option value="swatch">{{ t('لون', 'Color') }}</option>
                <option value="select">{{ t('قائمة', 'Select') }}</option>
            </select>
            <button
                type="button"
                @click="addCustomGroup"
                :disabled="!customName.trim()"
                class="h-9 px-3 rounded-xl bg-[#1C61E7] disabled:opacity-40 text-white text-xs font-bold flex items-center gap-1 cursor-pointer"
            >
                <Sparkles class="w-3.5 h-3.5" />
                <span>{{ t('إضافة', 'Add') }}</span>
            </button>
        </div>

        <!-- Configured Option Groups -->
        <div v-if="(modelValue || []).length" class="space-y-3">
            <div
                v-for="(group, gIdx) in modelValue"
                :key="`${group.name}-${gIdx}`"
                class="rounded-2xl border border-slate-200 bg-white p-3.5 space-y-3"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-xs text-[#0D0F13]">
                            {{ group.name }}{{ group.name_ar ? ` · ${group.name_ar}` : '' }}
                        </span>
                        <span class="px-2 py-0.5 rounded bg-[#E1EBFF] text-[#1C61E7] text-[10px] font-bold uppercase">
                            {{ group.type }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600 cursor-pointer">
                            <input
                                type="checkbox"
                                :checked="group.required"
                                @change="mutateGroup(gIdx, 'required', $event.target.checked)"
                                class="accent-[#FE831C]"
                            />
                            <span>{{ t('إجباري للعميل', 'Required') }}</span>
                        </label>
                        <button
                            type="button"
                            @click="removeGroup(gIdx)"
                            class="text-rose-500 hover:text-rose-700 cursor-pointer"
                        >
                            <Trash2 class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Values List -->
                <div class="space-y-2">
                    <div
                        v-for="(val, vIdx) in group.values"
                        :key="vIdx"
                        class="grid grid-cols-12 gap-1.5 items-center"
                    >
                        <input
                            :value="val.label"
                            @input="mutateValue(gIdx, vIdx, 'label', $event.target.value)"
                            :placeholder="t('الاختيار (EN)*', 'Option (EN)*')"
                            class="col-span-4 h-8 px-2.5 rounded-lg border border-slate-200 text-xs"
                        />
                        <input
                            :value="val.label_ar"
                            @input="mutateValue(gIdx, vIdx, 'label_ar', $event.target.value)"
                            :placeholder="t('بالعربي', 'Arabic')"
                            class="col-span-3 h-8 px-2.5 rounded-lg border border-slate-200 text-xs"
                        />
                        <input
                            v-if="group.type === 'swatch'"
                            type="color"
                            :value="val.color || '#FE831C'"
                            @input="mutateValue(gIdx, vIdx, 'color', $event.target.value)"
                            class="col-span-1 h-8 w-full rounded-lg border border-slate-200 cursor-pointer p-0.5"
                        />
                        <input
                            type="number"
                            :value="val.price_delta"
                            @input="mutateValue(gIdx, vIdx, 'price_delta', Number($event.target.value || 0))"
                            :placeholder="t('فرق السعر', '+/- EGP')"
                            :title="t('فرق السعر عن السعر الأساسي (+ أو -)', 'Price adjustment (+/- EGP)')"
                            :class="group.type === 'swatch' ? 'col-span-3' : 'col-span-4'"
                            class="h-8 px-2 rounded-lg border border-slate-200 text-xs font-bold tabular-nums"
                        />
                        <button
                            type="button"
                            @click="removeValueRow(gIdx, vIdx)"
                            class="col-span-1 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white flex items-center justify-center cursor-pointer"
                        >
                            <Trash2 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    @click="addValueRow(gIdx)"
                    class="text-[11px] font-extrabold text-[#1C61E7] hover:underline flex items-center gap-1 cursor-pointer"
                >
                    <Plus class="w-3.5 h-3.5" />
                    <span>{{ t('إضافة اختيار آخر', 'Add Another Value') }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
