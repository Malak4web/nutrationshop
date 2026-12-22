<script setup>
import { ref, computed } from 'vue';
import {
    Search,
    Plus,
    Minus,
    Edit3,
    Trash2,
    X,
    Save,
    Eye,
    EyeOff,
} from 'lucide-vue-next';
import { useAdminStore } from '../../admin/useAdminStore';
import ImageUploader from '../../admin/components/ImageUploader.vue';
import ProductOptionsEditor from '../../admin/components/ProductOptionsEditor.vue';

const { adminState, formatPrice, t, can, createProduct, updateProduct, deleteProduct } = useAdminStore();

const search = ref('');
const catFilter = ref('all');
const sheetOpen = ref(false);
const editing = ref(null);
const saving = ref(false);

const defaultForm = () => ({
    name: '',
    brand: '',
    category_id: adminState.categories[0]?.id || '',
    regular_price: 1500,
    sale_price: '',
    servings: '60 Servings',
    weight: '300 g',
    stock: 20,
    short_description: '',
    primary_image: '',
    gallery: [],
    options: [],
    is_featured: false,
    is_bestseller: false,
    is_active: true,
});

const form = ref(defaultForm());

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return (adminState.products || []).filter((p) => {
        if (catFilter.value !== 'all' && String(p.category_id) !== String(catFilter.value)) return false;
        if (!q) return true;
        return (
            String(p.name || '').toLowerCase().includes(q) ||
            String(p.brand || '').toLowerCase().includes(q)
        );
    });
});

const openCreate = () => {
    editing.value = null;
    form.value = defaultForm();
    sheetOpen.value = true;
};

const openEdit = (p) => {
    editing.value = p;
    const gallery = (p.display_gallery || []).filter(Boolean);
    form.value = {
        name: p.name || '',
        brand: p.brand || '',
        category_id: p.category_id || adminState.categories[0]?.id || '',
        regular_price: Number(p.regular_price || p.price || 0),
        sale_price: p.sale_price ? Number(p.sale_price) : '',
        servings: p.servings || '',
        weight: p.weight || '',
        stock: Number(p.stock || 0),
        short_description: p.short_description || '',
        primary_image: p.display_image || p.primary_image || '',
        gallery: gallery.length ? gallery : (p.display_image ? [p.display_image] : []),
        options: Array.isArray(p.options) ? JSON.parse(JSON.stringify(p.options)) : [],
        is_featured: Boolean(p.is_featured),
        is_bestseller: Boolean(p.is_bestseller),
        is_active: Boolean(p.is_active),
    };
    sheetOpen.value = true;
};

const adjustStock = async (prod, delta) => {
    const next = Math.max(0, Number(prod.stock || 0) + delta);
    prod.stock = next;
    await updateProduct(prod.id, { stock: next });
};

const submitForm = async () => {
    saving.value = true;
    const payload = {
        name: form.value.name,
        brand: form.value.brand,
        category_id: Number(form.value.category_id),
        regular_price: Number(form.value.regular_price),
        sale_price: form.value.sale_price ? Number(form.value.sale_price) : null,
        servings: form.value.servings || null,
        weight: form.value.weight || null,
        stock: Number(form.value.stock),
        short_description: form.value.short_description,
        description: form.value.short_description,
        primary_image: form.value.primary_image || form.value.gallery[0] || '/images/brand/logo.png',
        gallery: form.value.gallery,
        options: form.value.options,
        is_featured: Boolean(form.value.is_featured),
        is_bestseller: Boolean(form.value.is_bestseller),
        is_active: Boolean(form.value.is_active),
    };
    const res = editing.value
        ? await updateProduct(editing.value.id, payload)
        : await createProduct(payload);
    saving.value = false;
    if (res) sheetOpen.value = false;
};

const handleDelete = async () => {
    if (!editing.value) return;
    if (!confirm(t(`حذف "${editing.value.name}"؟`, `Delete "${editing.value.name}"?`))) return;
    const ok = await deleteProduct(editing.value);
    if (ok) sheetOpen.value = false;
};

defineExpose({ openCreate });
</script>

<template>
    <div class="px-4 py-3 space-y-3">
        <!-- Search -->
        <div class="relative">
            <Search class="w-4 h-4 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
                v-model="search"
                type="search"
                :placeholder="t('ابحث في المنتجات...', 'Search products or brands...')"
                class="w-full h-11 ps-10 pe-4 rounded-2xl bg-white border border-slate-200 text-xs font-semibold focus:outline-none focus:border-[#FE831C]"
            />
        </div>

        <!-- Category Chips -->
        <div class="flex gap-1.5 overflow-x-auto no-scrollbar pb-1">
            <button
                type="button"
                @click="catFilter = 'all'"
                class="shrink-0 h-8 px-3.5 rounded-full text-xs font-extrabold"
                :class="catFilter === 'all' ? 'bg-[#0D0F13] text-[#FE831C]' : 'bg-white border border-slate-200 text-slate-600'"
            >
                {{ t('الكل', 'All') }}
            </button>
            <button
                v-for="cat in adminState.categories"
                :key="cat.id"
                type="button"
                @click="catFilter = cat.id"
                class="shrink-0 h-8 px-3.5 rounded-full text-xs font-bold"
                :class="String(catFilter) === String(cat.id) ? 'bg-[#0D0F13] text-[#FE831C]' : 'bg-white border border-slate-200 text-slate-600'"
            >
                {{ cat.name }}
            </button>
        </div>

        <!-- Product Cards -->
        <div class="space-y-2.5">
            <div
                v-for="prod in filtered"
                :key="prod.id"
                class="bg-white rounded-2xl border border-slate-200/90 p-3.5 flex items-center gap-3"
            >
                <img
                    :src="prod.display_image || '/images/brand/logo.png'"
                    @click="can('products.edit') && openEdit(prod)"
                    class="w-16 h-16 rounded-xl bg-[#F8F9FB] border border-slate-100 object-contain p-1 shrink-0"
                />
                <div class="flex-1 min-w-0" @click="can('products.edit') && openEdit(prod)">
                    <div class="font-bold text-xs text-[#0D0F13] line-clamp-2 leading-snug">{{ prod.name }}</div>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="font-display font-extrabold text-sm text-[#FE831C] tabular-nums">{{ formatPrice(prod.price) }}</span>
                        <span
                            class="px-1.5 py-0.5 rounded text-[9px] font-extrabold"
                            :class="prod.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                        >
                            {{ prod.is_active ? t('مفعّل', 'Live') : t('مخفي', 'Hidden') }}
                        </span>
                    </div>
                </div>

                <!-- Quick Stock Stepper + Edit -->
                <div class="flex flex-col items-end gap-2 shrink-0">
                    <div v-if="can('products.edit')" class="flex items-center gap-1 bg-[#F3F5F8] rounded-xl p-1">
                        <button
                            type="button"
                            @click="adjustStock(prod, -1)"
                            class="w-7 h-7 rounded-lg bg-white text-[#0D0F13] flex items-center justify-center shadow-2xs active:scale-90"
                        >
                            <Minus class="w-3.5 h-3.5" />
                        </button>
                        <span
                            class="min-w-7 text-center text-xs font-extrabold tabular-nums"
                            :class="prod.stock <= 5 ? 'text-rose-600' : 'text-[#0D0F13]'"
                        >
                            {{ prod.stock }}
                        </span>
                        <button
                            type="button"
                            @click="adjustStock(prod, 1)"
                            class="w-7 h-7 rounded-lg bg-[#0D0F13] text-[#FE831C] flex items-center justify-center active:scale-90"
                        >
                            <Plus class="w-3.5 h-3.5" />
                        </button>
                    </div>
                    <button
                        v-if="can('products.edit')"
                        type="button"
                        @click="openEdit(prod)"
                        class="text-[11px] font-extrabold text-[#1C61E7] flex items-center gap-1"
                    >
                        <Edit3 class="w-3 h-3" />
                        <span>{{ t('تعديل وصور', 'Edit & Photos') }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Floating Action Button (+ Add Product) -->
        <button
            v-if="can('products.create')"
            type="button"
            @click="openCreate"
            class="fixed bottom-24 end-4 z-30 h-13 px-4 rounded-full bg-[#FE831C] text-[#0D0F13] font-extrabold text-xs shadow-[0_12px_28px_rgba(254,131,28,0.45)] flex items-center gap-1.5 active:scale-95 transition-transform"
        >
            <Plus class="w-5 h-5" />
            <span>{{ t('إضافة منتج', 'New Product') }}</span>
        </button>

        <!-- Native Product Add/Edit Bottom Sheet (with Upload + Paste!) -->
        <div
            v-if="sheetOpen"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-end"
            @click.self="sheetOpen = false"
        >
            <form
                @submit.prevent="submitForm"
                class="w-full max-h-[92vh] overflow-y-auto bg-white rounded-t-[30px] p-5 pb-8 space-y-4 shadow-2xl"
            >
                <div class="w-12 h-1.5 rounded-full bg-slate-200 mx-auto" />

                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">
                        {{ editing ? t('تعديل المنتج والصور', 'Edit Product') : t('إضافة منتج جديد', 'New Product') }}
                    </h3>
                    <button type="button" @click="sheetOpen = false" class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Mobile-Friendly Upload + Paste Component -->
                <ImageUploader
                    v-model:primary-image="form.primary_image"
                    v-model:gallery="form.gallery"
                    :multiple="true"
                    :listen-global-paste="true"
                />

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold mb-1">{{ t('اسم المنتج *', 'Product Name *') }}</label>
                        <input v-model="form.name" required class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-bold mb-1">{{ t('البراند *', 'Brand *') }}</label>
                            <input v-model="form.brand" required class="w-full h-11 px-3 rounded-xl border border-slate-200 text-sm" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('التصنيف *', 'Category *') }}</label>
                            <select v-model="form.category_id" required class="w-full h-11 px-3 rounded-xl border border-slate-200 bg-white text-sm">
                                <option v-for="c in adminState.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <label class="block font-bold mb-1">{{ t('السعر *', 'Price *') }}</label>
                            <input v-model.number="form.regular_price" type="number" required class="w-full h-11 px-3 rounded-xl border border-slate-200 font-bold" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('بعد الخصم', 'Sale') }}</label>
                            <input v-model.number="form.sale_price" type="number" class="w-full h-11 px-3 rounded-xl border border-slate-200 font-bold" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('المخزون *', 'Stock *') }}</label>
                            <input v-model.number="form.stock" type="number" required class="w-full h-11 px-3 rounded-xl border border-slate-200 font-bold" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block font-bold mb-1">{{ t('الوزن', 'Weight') }}</label>
                            <input v-model="form.weight" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('الجرعات', 'Servings') }}</label>
                            <input v-model="form.servings" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('الوصف', 'Description') }}</label>
                        <textarea v-model="form.short_description" rows="2" class="w-full p-3 rounded-xl border border-slate-200" />
                    </div>
                    <ProductOptionsEditor v-model="form.options" />

                    <div class="flex flex-wrap gap-4 pt-1">
                        <label class="flex items-center gap-2 font-bold">
                            <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                            <Eye v-if="form.is_active" class="w-3.5 h-3.5 text-emerald-600" />
                            <EyeOff v-else class="w-3.5 h-3.5 text-slate-400" />
                            <span>{{ t('مفعّل', 'Active') }}</span>
                        </label>
                        <label class="flex items-center gap-2 font-bold">
                            <input v-model="form.is_featured" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                            <span>{{ t('مميز', 'Featured') }}</span>
                        </label>
                        <label class="flex items-center gap-2 font-bold">
                            <input v-model="form.is_bestseller" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                            <span>{{ t('الأكثر مبيعاً', 'Bestseller') }}</span>
                        </label>
                    </div>
                </div>

                <div class="flex gap-2 pt-2">
                    <button
                        type="submit"
                        :disabled="saving"
                        class="flex-1 h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2"
                    >
                        <Save class="w-4 h-4" />
                        <span>{{ editing ? t('حفظ التعديلات', 'Save Changes') : t('إضافة المنتج', 'Create Product') }}</span>
                    </button>
                    <button
                        v-if="editing && can('products.delete')"
                        type="button"
                        @click="handleDelete"
                        class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center"
                    >
                        <Trash2 class="w-5 h-5" />
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
