<script setup>
import { ref } from 'vue';
import { Sliders, Plus, Edit3, Trash2, X, Palette } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, isAr, t, can, canAny, createAttribute, updateAttribute, deleteAttribute } = useAdminStore();

const modalOpen = ref(false);
const editing = ref(null);
const saving = ref(false);

const form = ref({
    name: '',
    name_ar: '',
    type: 'pills',
    preset_values: [],
    is_active: true,
});

const newPreset = ref({ label: '', label_ar: '', color: '#FE831C' });

const openCreate = () => {
    editing.value = null;
    form.value = { name: '', name_ar: '', type: 'pills', preset_values: [], is_active: true };
    newPreset.value = { label: '', label_ar: '', color: '#FE831C' };
    modalOpen.value = true;
};

const openEdit = (attr) => {
    editing.value = attr;
    form.value = {
        name: attr.name || '',
        name_ar: attr.name_ar || '',
        type: attr.type || 'pills',
        preset_values: Array.isArray(attr.preset_values) ? attr.preset_values.map((v) => ({ ...v })) : [],
        is_active: Boolean(attr.is_active),
    };
    newPreset.value = { label: '', label_ar: '', color: '#FE831C' };
    modalOpen.value = true;
};

const addPreset = () => {
    const lbl = newPreset.value.label.trim();
    if (!lbl) return;
    form.value.preset_values.push({
        label: lbl,
        label_ar: newPreset.value.label_ar.trim() || null,
        color: form.value.type === 'swatch' ? newPreset.value.color : null,
    });
    newPreset.value = { label: '', label_ar: '', color: '#FE831C' };
};

const removePreset = (idx) => {
    form.value.preset_values.splice(idx, 1);
};

const submit = async () => {
    saving.value = true;
    const payload = {
        name: form.value.name,
        name_ar: form.value.name_ar || null,
        type: form.value.type,
        preset_values: form.value.preset_values,
        is_active: Boolean(form.value.is_active),
    };
    const res = editing.value
        ? await updateAttribute(editing.value.id, payload)
        : await createAttribute(payload);
    saving.value = false;
    if (res) modalOpen.value = false;
};

const handleDelete = async (attr) => {
    if (!confirm(t(`هل تريد حذف الخاصية "${attr.name}"؟`, `Delete attribute "${attr.name}"?`))) return;
    await deleteAttribute(attr);
};
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display font-extrabold text-xl text-[#0D0F13] flex items-center gap-2">
                    <Sliders class="w-5 h-5 text-[#FE831C]" />
                    <span>{{ t('خصائص وخيارات المنتجات الديناميكية', 'Dynamic Product Attributes') }}</span>
                </h3>
                <p class="text-xs text-slate-500">
                    {{ t('أضف أي خاصية تريدها بحرية (مثل الوزن، الطعم، اللون، المقاس، العبوة...) ثم اخترها وخصصها داخل كل منتج.', 'Create any custom attribute you want (e.g. Size, Weight, Flavor, Color, Pack...) and attach it to any product.') }}
                </p>
            </div>
            <button
                v-if="canAny(['products.create', 'products.edit', 'categories.manage'])"
                type="button"
                @click="openCreate"
                class="h-10 px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>{{ t('إضافة خاصية جديدة', 'Create Attribute') }}</span>
            </button>
        </div>

        <div v-if="!(adminState.attributes?.length)" class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center space-y-3">
            <Sliders class="w-10 h-10 mx-auto text-slate-300" />
            <div class="font-extrabold text-sm text-[#0D0F13]">
                {{ t('لم تضف أي خصائص ديناميكية بعد', 'No dynamic attributes created yet') }}
            </div>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                {{ t('ابدأ بإضافة الخصائص التي تناسب منتجات متجرك (أزرار، ألوان، قائمة منسدلة) ثم اربطها بأي منتج بالأسعار والمخزون الخاص بها.', 'Create attributes tailored to your store (buttons, color swatches, or dropdowns), then assign them per product with custom prices and stock.') }}
            </p>
            <button
                v-if="canAny(['products.create', 'products.edit', 'categories.manage'])"
                type="button"
                @click="openCreate"
                class="h-10 px-5 rounded-xl bg-[#0D0F13] text-[#FE831C] font-extrabold text-xs cursor-pointer"
            >
                + {{ t('أضف أول خاصية الآن', 'Add Your First Attribute') }}
            </button>
        </div>

        <div v-else class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="attr in adminState.attributes"
                :key="attr.id"
                class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4"
            >
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="font-extrabold text-base text-[#0D0F13]">
                                {{ isAr && attr.name_ar ? attr.name_ar : attr.name }}
                            </div>
                            <div v-if="attr.name_ar" class="text-[11px] text-slate-400">
                                {{ isAr ? attr.name : attr.name_ar }}
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-[#E1EBFF] text-[#1C61E7] text-[10px] font-extrabold uppercase">
                            {{ attr.type }}
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <span
                            v-for="(val, i) in (attr.preset_values || [])"
                            :key="i"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F6F7F9] border border-slate-200 text-[11px] font-bold text-[#0D0F13]"
                        >
                            <span
                                v-if="val.color"
                                class="w-3 h-3 rounded-full border border-black/15 shrink-0"
                                :style="{ backgroundColor: val.color }"
                            />
                            <span>{{ isAr && val.label_ar ? val.label_ar : val.label }}</span>
                        </span>
                        <span v-if="!(attr.preset_values?.length)" class="text-[11px] text-slate-400">
                            {{ t('قيم مفتوحة لكل منتج', 'Custom values per product') }}
                        </span>
                    </div>
                </div>

                <div v-if="canAny(['products.edit', 'categories.manage'])" class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="openEdit(attr)"
                        class="flex-1 h-9 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <Edit3 class="w-3.5 h-3.5" />
                        <span>{{ t('تعديل', 'Edit') }}</span>
                    </button>
                    <button
                        v-if="canAny(['products.delete', 'categories.manage'])"
                        type="button"
                        @click="handleDelete(attr)"
                        class="h-9 w-9 rounded-xl bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Create / Edit Attribute Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="modalOpen = false"
        >
            <form @submit.prevent="submit" class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-3xl p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">
                        {{ editing ? t('تعديل الخاصية', 'Edit Attribute') : t('إنشاء خاصية ديناميكية جديدة', 'Create Dynamic Attribute') }}
                    </h3>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg bg-slate-100 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-bold mb-1">{{ t('اسم الخاصية (EN) *', 'Attribute Name (EN) *') }}</label>
                        <input v-model="form.name" required placeholder="e.g. Flavor / Size / Color" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('اسم الخاصية (بالعربية)', 'Attribute Name (AR)') }}</label>
                        <input v-model="form.name_ar" placeholder="مثال: النكهة / المقاس / اللون" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold mb-1">{{ t('شكل العرض في المتجر', 'Display Style on Storefront') }}</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                v-for="opt in [
                                    { id: 'pills', label: t('أزرار (Pills)', 'Pill Buttons') },
                                    { id: 'swatch', label: t('دوائر ألوان', 'Color Swatch') },
                                    { id: 'select', label: t('قائمة منسدلة', 'Dropdown') },
                                ]"
                                :key="opt.id"
                                type="button"
                                @click="form.type = opt.id"
                                class="h-10 rounded-xl border font-bold text-xs cursor-pointer transition-all"
                                :class="form.type === opt.id ? 'bg-[#0D0F13] text-[#FE831C] border-[#0D0F13]' : 'bg-white border-slate-200 text-slate-600'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Reusable Preset Values -->
                <div class="space-y-2.5 pt-2 border-t border-slate-100">
                    <div class="text-xs font-extrabold text-[#0D0F13] flex items-center gap-1.5">
                        <Palette class="w-4 h-4 text-[#FE831C]" />
                        <span>{{ t('قيم مقترحة سريعة (اختياري - تسهل الاختيار داخل المنتجات)', 'Quick Preset Values (optional - reusable across products)') }}</span>
                    </div>

                    <div class="flex flex-wrap gap-2 items-center">
                        <input
                            v-model="newPreset.label"
                            type="text"
                            :placeholder="t('القيمة (EN)', 'Value (EN)')"
                            class="flex-1 min-w-[110px] h-9 px-3 rounded-xl border border-slate-200 text-xs"
                            @keydown.enter.prevent="addPreset"
                        />
                        <input
                            v-model="newPreset.label_ar"
                            type="text"
                            :placeholder="t('بالعربي (اختياري)', 'Arabic (opt)')"
                            class="flex-1 min-w-[110px] h-9 px-3 rounded-xl border border-slate-200 text-xs"
                            @keydown.enter.prevent="addPreset"
                        />
                        <input
                            v-if="form.type === 'swatch'"
                            v-model="newPreset.color"
                            type="color"
                            class="w-9 h-9 rounded-lg border border-slate-200 cursor-pointer p-0.5"
                        />
                        <button
                            type="button"
                            @click="addPreset"
                            class="h-9 px-3.5 rounded-xl bg-[#0D0F13] text-white text-xs font-bold cursor-pointer"
                        >
                            + {{ t('أضف', 'Add') }}
                        </button>
                    </div>

                    <div v-if="form.preset_values.length" class="flex flex-wrap gap-1.5 pt-1">
                        <span
                            v-for="(v, idx) in form.preset_values"
                            :key="idx"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F6F7F9] border border-slate-200 text-xs font-bold"
                        >
                            <span v-if="v.color" class="w-3 h-3 rounded-full border border-black/20" :style="{ backgroundColor: v.color }" />
                            <span>{{ v.label }}{{ v.label_ar ? ` (${v.label_ar})` : '' }}</span>
                            <button type="button" @click="removePreset(idx)" class="text-rose-500 hover:text-rose-700 cursor-pointer">
                                <X class="w-3 h-3" />
                            </button>
                        </span>
                    </div>
                </div>

                <button
                    type="submit"
                    :disabled="saving"
                    class="w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm cursor-pointer"
                >
                    {{ t('حفظ الخاصية', 'Save Attribute') }}
                </button>
            </form>
        </div>
    </div>
</template>
