<script setup>
import { ref, watch, computed } from 'vue';
import { Check } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const props = defineProps({
    options: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:selected', 'update:priceDelta']);

const { state, formatPrice } = useStore();
const ar = computed(() => state.lang === 'ar');

const selections = ref({});

const emitSelection = () => {
    const list = [];
    let delta = 0;
    for (const group of props.options || []) {
        const chosen = selections.value[group.name];
        if (chosen) {
            delta += Number(chosen.price_delta || 0);
            list.push({
                attribute_id: group.attribute_id || null,
                name: group.name,
                name_ar: group.name_ar || null,
                value: chosen.label,
                value_ar: chosen.label_ar || null,
                color: chosen.color || null,
                price_delta: Number(chosen.price_delta || 0),
            });
        }
    }
    emit('update:selected', list);
    emit('update:priceDelta', delta);
};

watch(
    () => props.options,
    (groups) => {
        const next = {};
        for (const group of groups || []) {
            if (group.values?.length) {
                next[group.name] = group.values[0];
            }
        }
        selections.value = next;
        emitSelection();
    },
    { immediate: true, deep: true }
);

const pick = (group, val) => {
    selections.value = {
        ...selections.value,
        [group.name]: val,
    };
    emitSelection();
};
</script>

<template>
    <div v-if="options && options.length" class="space-y-4">
        <div v-for="group in options" :key="group.name" class="space-y-2">
            <div class="flex items-center justify-between text-xs">
                <span class="font-extrabold text-[#0D0F13]">
                    {{ ar && group.name_ar ? group.name_ar : group.name }}
                    <span v-if="group.required" class="text-rose-500">*</span>
                </span>
                <span v-if="selections[group.name]" class="font-bold text-[#FE831C]">
                    {{ ar && selections[group.name].label_ar ? selections[group.name].label_ar : selections[group.name].label }}
                </span>
            </div>

            <!-- Color Swatches -->
            <div v-if="group.type === 'swatch'" class="flex flex-wrap gap-2.5">
                <button
                    v-for="val in group.values"
                    :key="val.label"
                    type="button"
                    @click="pick(group, val)"
                    class="group flex items-center gap-2 px-3 py-1.5 rounded-xl border-2 text-xs font-bold cursor-pointer transition-all"
                    :class="
                        selections[group.name]?.label === val.label
                            ? 'border-[#FE831C] bg-[#FE831C]/10 text-[#0D0F13]'
                            : 'border-slate-200 bg-white text-slate-600 hover:border-slate-400'
                    "
                >
                    <span
                        class="w-5 h-5 rounded-full border border-black/15 flex items-center justify-center shrink-0 shadow-inner"
                        :style="{ backgroundColor: val.color || '#0D0F13' }"
                    >
                        <Check v-if="selections[group.name]?.label === val.label" class="w-3 h-3 text-white drop-shadow" />
                    </span>
                    <span>{{ ar && val.label_ar ? val.label_ar : val.label }}</span>
                    <span v-if="Number(val.price_delta) !== 0" class="text-[10px] font-extrabold text-emerald-700" dir="ltr">
                        {{ Number(val.price_delta) > 0 ? `+${formatPrice(val.price_delta)}` : formatPrice(val.price_delta) }}
                    </span>
                </button>
            </div>

            <!-- Dropdown Select -->
            <select
                v-else-if="group.type === 'select'"
                :value="selections[group.name]?.label"
                @change="pick(group, group.values.find((v) => v.label === $event.target.value))"
                class="w-full h-11 px-3.5 rounded-xl border border-slate-200 bg-white text-xs font-bold focus:outline-none focus:border-[#FE831C]"
            >
                <option v-for="val in group.values" :key="val.label" :value="val.label">
                    {{ ar && val.label_ar ? val.label_ar : val.label }}
                    {{ Number(val.price_delta) > 0 ? ` (+${val.price_delta} EGP)` : Number(val.price_delta) < 0 ? ` (${val.price_delta} EGP)` : '' }}
                </option>
            </select>

            <!-- Modern Pill Buttons (Default) -->
            <div v-else class="flex flex-wrap gap-2">
                <button
                    v-for="val in group.values"
                    :key="val.label"
                    type="button"
                    @click="pick(group, val)"
                    class="h-10 px-3.5 rounded-xl border-2 text-xs font-extrabold flex items-center gap-1.5 cursor-pointer transition-all active:scale-95"
                    :class="
                        selections[group.name]?.label === val.label
                            ? 'border-[#0D0F13] bg-[#0D0F13] text-[#FE831C] shadow-sm'
                            : 'border-slate-200 bg-white text-[#181A20] hover:border-[#FE831C]'
                    "
                >
                    <span>{{ ar && val.label_ar ? val.label_ar : val.label }}</span>
                    <span
                        v-if="Number(val.price_delta) !== 0"
                        class="text-[10px] px-1.5 py-0.5 rounded-md tabular-nums"
                        :class="selections[group.name]?.label === val.label ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-600'"
                        dir="ltr"
                    >
                        {{ Number(val.price_delta) > 0 ? `+${val.price_delta}` : val.price_delta }}
                    </span>
                </button>
            </div>
        </div>
    </div>
</template>
