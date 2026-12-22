<script setup>
import { ref, computed } from 'vue';
import {
    Search,
    Plus,
    Edit3,
    Save,
    Trash2,
    X,
    Star,
    Sparkles,
    Eye,
    EyeOff,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';
import ImageUploader from '../components/ImageUploader.vue';
import ProductOptionsEditor from '../components/ProductOptionsEditor.vue';

const {
    adminState,
    formatPrice,
    t,
    can,
    createProduct,
    updateProduct,
    deleteProduct,
} = useAdminStore();

const search = ref('');
const categoryFilter = ref('all');
const stockFilter = ref('all');
const savingId = ref(null);
const modalOpen = ref(false);
const editingProduct = ref(null);
const formSaving = ref(false);

const defaultForm = () => ({
    name: '',
    brand: '',
    category_id: adminState.categories[0]?.id || '',
    regular_price: 1500,
    sale_price: '',
    servings: '60 Servings',
    weight: '300 g',
    goal_tag: '',
    stock: 20,
    short_description: '',
    description: '',
    primary_image: '',
    gallery: [],
    options: [],
    highlightsText: '100% Authentic Sealed\nFast Egypt Shipping',
    is_featured: false,
    is_bestseller: false,
    is_active: true,
});

const form = ref(defaultForm());

const filteredProducts = computed(() => {
    const q = search.value.trim().toLowerCase();
    return (adminState.products || []).filter((p) => {
        if (categoryFilter.value !== 'all' && String(p.category_id) !== String(categoryFilter.value)) return false;
        if (stockFilter.value === 'low' && p.stock > 8) return false;
        if (stockFilter.value === 'out' && p.stock > 0) return false;
        if (stockFilter.value === 'featured' && !p.is_featured) return false;
        if (stockFilter.value === 'hidden' && p.is_active) return false;
        if (!q) return true;
        return (
            String(p.name || '').toLowerCase().includes(q) ||
            String(p.brand || '').toLowerCase().includes(q) ||
            String(p.category?.name || '').toLowerCase().includes(q)
        );
    });
});

const computedDiscount = computed(() => {
    const reg = Number(form.value.regular_price || 0);
    const sale = Number(form.value.sale_price || 0);
    if (reg > 0 && sale > 0 && sale < reg) {
        return Math.round(((reg - sale) / reg) * 100);
    }
    return 0;
});

const openCreate = () => {
    editingProduct.value = null;
    form.value = defaultForm();
    modalOpen.value = true;
};

const openEdit = (prod) => {
    editingProduct.value = prod;
    const galleryUrls = (prod.display_gallery || []).filter(Boolean);
    form.value = {
        name: prod.name || '',
        brand: prod.brand || '',
        category_id: prod.category_id || adminState.categories[0]?.id || '',
        regular_price: Number(prod.regular_price || prod.price || 0),
        sale_price: prod.sale_price ? Number(prod.sale_price) : '',
        servings: prod.servings || '',
        weight: prod.weight || '',
        goal_tag: prod.goal_tag || '',
        stock: Number(prod.stock || 0),
        short_description: prod.short_description || '',
        description: prod.description || '',
        primary_image: prod.display_image || prod.primary_image || '',
        gallery: galleryUrls.length ? galleryUrls : (prod.display_image ? [prod.display_image] : []),
        options: Array.isArray(prod.options) ? JSON.parse(JSON.stringify(prod.options)) : [],
        highlightsText: Array.isArray(prod.highlights) ? prod.highlights.join('\n') : '',
        is_featured: Boolean(prod.is_featured),
        is_bestseller: Boolean(prod.is_bestseller),
        is_active: Boolean(prod.is_active),
    };
    modalOpen.value = true;
};

const saveQuickInline = async (prod) => {
    savingId.value = prod.id;
    await updateProduct(prod.id, {
        price: Number(prod.price),
        stock: Number(prod.stock),
        is_active: Boolean(prod.is_active),
    });
    savingId.value = null;
};

const submitForm = async () => {
    formSaving.value = true;
    const highlights = form.value.highlightsText
        .split('\n')
        .map((s) => s.trim())
        .filter(Boolean);

    const payload = {
        name: form.value.name,
        brand: form.value.brand,
        category_id: Number(form.value.category_id),
        regular_price: Number(form.value.regular_price),
        sale_price: form.value.sale_price ? Number(form.value.sale_price) : null,
        servings: form.value.servings || null,
        weight: form.value.weight || null,
        goal_tag: form.value.goal_tag || null,
        stock: Number(form.value.stock),
        short_description: form.value.short_description,
        description: form.value.description || form.value.short_description,
        primary_image: form.value.primary_image || form.value.gallery[0] || '/images/brand/logo.png',
        gallery: form.value.gallery,
        options: form.value.options,
        highlights,
        is_featured: Boolean(form.value.is_featured),
        is_bestseller: Boolean(form.value.is_bestseller),
        is_active: Boolean(form.value.is_active),
    };

    const res = editingProduct.value
        ? await updateProduct(editingProduct.value.id, payload)
        : await createProduct(payload);

    formSaving.value = false;
    if (res) {
        modalOpen.value = false;
    }
};

const handleDelete = async (prod) => {
    if (!confirm(t(`هل تريد حذف "${prod.name}" نهائياً؟`, `Permanently delete "${prod.name}"?`))) return;
    await deleteProduct(prod);
};

defineExpose({ openCreate });
</script>

<template>
    <div class="space-y-4">
        <!-- Filters & Create Button -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-60">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('ابحث باسم المنتج أو البراند...', 'Search product or brand...')"
                        class="w-full h-9 ps-9 pe-3 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#FE831C]"
                    />
                </div>
                <select v-model="categoryFilter" class="h-9 px-3 rounded-xl bg-white border border-slate-200 text-xs font-bold">
                    <option value="all">{{ t('كل التصنيفات', 'All Categories') }}</option>
                    <option v-for="cat in adminState.categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                </select>
                <select v-model="stockFilter" class="h-9 px-3 rounded-xl bg-white border border-slate-200 text-xs font-bold">
                    <option value="all">{{ t('كل المخزون', 'All Stock') }}</option>
                    <option value="low">{{ t('مخزون منخفض (≤8)', 'Low Stock (≤8)') }}</option>
                    <option value="out">{{ t('نفد من المخزون', 'Out of Stock') }}</option>
                    <option value="featured">{{ t('المنتجات المميزة', 'Featured Only') }}</option>
                    <option value="hidden">{{ t('مخفية / غير مفعلة', 'Hidden / Inactive') }}</option>
                </select>
            </div>

            <button
                v-if="can('products.create')"
                type="button"
                @click="openCreate"
                class="h-9 px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>{{ t('إضافة منتج جديد', 'Add New Product') }}</span>
            </button>
        </div>

        <!-- Products Table -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                    <tr>
                        <th class="p-3.5 text-start">{{ t('المنتج', 'Product') }}</th>
                        <th class="p-3.5 text-start">{{ t('التصنيف', 'Category') }}</th>
                        <th class="p-3.5 text-start">{{ t('السعر (EGP)', 'Price (EGP)') }}</th>
                        <th class="p-3.5 text-start">{{ t('المخزون', 'Stock') }}</th>
                        <th class="p-3.5 text-start">{{ t('الحالة', 'Status') }}</th>
                        <th class="p-3.5 text-start">{{ t('إجراءات', 'Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-if="!filteredProducts.length">
                        <td colspan="6" class="p-8 text-center text-slate-400">{{ t('لا توجد منتجات مطابقة.', 'No matching products.') }}</td>
                    </tr>
                    <tr v-for="prod in filteredProducts" :key="prod.id" class="hover:bg-[#F6F7F9]/60">
                        <td class="p-3.5">
                            <div class="flex items-center gap-3">
                                <img
                                    :src="prod.display_image || '/images/brand/logo.png'"
                                    class="w-11 h-11 rounded-xl bg-white border border-slate-200 object-contain p-1 shrink-0"
                                />
                                <div class="min-w-0">
                                    <div class="font-bold text-[#0D0F13] line-clamp-1 max-w-[260px]">{{ prod.name }}</div>
                                    <div class="flex items-center gap-1.5 mt-0.5 text-[10px] text-slate-500">
                                        <span>{{ prod.brand }}</span>
                                        <span v-if="prod.discount_percent > 0" class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-600 font-extrabold">
                                            -{{ prod.discount_percent }}%
                                        </span>
                                        <span v-if="prod.is_featured" class="px-1.5 py-0.2 rounded bg-amber-100 text-amber-700 font-extrabold">
                                            ★ {{ t('مميز', 'Featured') }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="p-3.5 font-semibold text-slate-600">{{ prod.category?.name }}</td>
                        <td class="p-3.5">
                            <input
                                v-if="can('products.edit')"
                                v-model.number="prod.price"
                                type="number"
                                class="w-24 h-8 px-2 rounded-lg border border-slate-200 font-bold tabular-nums"
                            />
                            <span v-else class="font-extrabold tabular-nums">{{ formatPrice(prod.price) }}</span>
                        </td>
                        <td class="p-3.5">
                            <input
                                v-if="can('products.edit')"
                                v-model.number="prod.stock"
                                type="number"
                                class="w-18 h-8 px-2 rounded-lg border font-bold tabular-nums"
                                :class="prod.stock <= 5 ? 'border-rose-300 bg-rose-50 text-rose-700' : 'border-slate-200'"
                            />
                            <span v-else class="font-bold tabular-nums">{{ prod.stock }}</span>
                        </td>
                        <td class="p-3.5">
                            <button
                                v-if="can('products.edit')"
                                type="button"
                                @click="prod.is_active = !prod.is_active; saveQuickInline(prod)"
                                class="h-7 px-2.5 rounded-lg text-[11px] font-bold flex items-center gap-1 cursor-pointer"
                                :class="prod.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                            >
                                <Eye v-if="prod.is_active" class="w-3 h-3" />
                                <EyeOff v-else class="w-3 h-3" />
                                <span>{{ prod.is_active ? t('مفعّل', 'Active') : t('مخفي', 'Hidden') }}</span>
                            </button>
                            <span v-else class="text-[11px] font-bold">{{ prod.is_active ? 'Active' : 'Hidden' }}</span>
                        </td>
                        <td class="p-3.5">
                            <div class="flex items-center gap-1.5">
                                <button
                                    v-if="can('products.edit')"
                                    type="button"
                                    :disabled="savingId === prod.id"
                                    @click="saveQuickInline(prod)"
                                    class="h-8 px-2.5 rounded-lg bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-bold flex items-center gap-1 cursor-pointer"
                                    :title="t('حفظ السعر والمخزون', 'Quick Save')"
                                >
                                    <Save class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    v-if="can('products.edit')"
                                    type="button"
                                    @click="openEdit(prod)"
                                    class="h-8 px-2.5 rounded-lg bg-[#0D0F13] hover:bg-[#1C61E7] text-white font-bold flex items-center gap-1 cursor-pointer transition-colors"
                                >
                                    <Edit3 class="w-3.5 h-3.5" />
                                    <span>{{ t('تعديل كامل', 'Edit') }}</span>
                                </button>
                                <button
                                    v-if="can('products.delete')"
                                    type="button"
                                    @click="handleDelete(prod)"
                                    class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- SLEEK SLIDE-OVER SIDE DRAWER FOR ADD / EDIT PRODUCT (with Gallery + Clipboard Paste + Dynamic Attributes!) -->
        <Transition name="fade">
            <div
                v-if="modalOpen"
                class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs"
                @click.self="modalOpen = false"
            >
                <Transition name="slide-right" appear>
                    <form
                        @submit.prevent="submitForm"
                        class="fixed inset-y-0 end-0 w-full max-w-2xl bg-white sm:rounded-s-[28px] shadow-[0_24px_64px_rgba(0,0,0,0.45)] flex flex-col overflow-hidden"
                    >
                        <!-- Sticky Sleek Dark Drawer Header -->
                        <div class="px-6 py-4 bg-[#0D0F13] text-white flex items-center justify-between gap-3 shrink-0">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-display font-extrabold text-xl sm:text-2xl uppercase">
                                        {{ editingProduct ? t('تعديل المنتج ومعرض الصور', 'Edit Product & Gallery') : t('إضافة منتج جديد', 'Add New Supplement') }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-md bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold tabular-nums">
                                        {{ form.gallery.length }} {{ t('صور', 'photos') }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-400 mt-0.5">
                                    {{ t('ارفع عدة صور للمعرض أو الصق مباشرة بـ Ctrl+V، وخصص الخصائص الديناميكية', 'Upload multiple gallery photos or paste with Ctrl+V, and configure dynamic options') }}
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="modalOpen = false"
                                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-[#FE831C] hover:text-[#0D0F13] text-white flex items-center justify-center cursor-pointer transition-colors shrink-0"
                            >
                                <X class="w-5 h-5" />
                            </button>
                        </div>

                        <!-- Scrollable Drawer Body -->
                        <div class="flex-1 overflow-y-auto p-6 space-y-5">
                            <!-- Product Gallery & Clipboard Paste Section -->
                            <div class="space-y-2">
                                <label class="block text-xs font-extrabold text-[#0D0F13]">
                                    {{ t('الصورة الرئيسية ومعرض صور المنتج (رفع متعدد + لصق Ctrl+V + سحب وإفلات)', 'Main Photo & Product Gallery (Multi-Upload + Paste Ctrl+V + Drag & Drop)') }}
                                </label>
                                <ImageUploader
                                    v-model:primary-image="form.primary_image"
                                    v-model:gallery="form.gallery"
                                    :multiple="true"
                                    :listen-global-paste="true"
                                />
                            </div>

                            <div class="grid sm:grid-cols-2 gap-3.5">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold mb-1">{{ t('اسم المنتج *', 'Product Name *') }}</label>
                                    <input v-model="form.name" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('البراند *', 'Brand *') }}</label>
                                    <input v-model="form.brand" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('التصنيف *', 'Category *') }}</label>
                                    <select v-model="form.category_id" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm bg-white focus:outline-none focus:border-[#FE831C]">
                                        <option v-for="cat in adminState.categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('السعر الأساسي (EGP) *', 'Regular Price (EGP) *') }}</label>
                                    <input v-model.number="form.regular_price" type="number" min="1" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm font-bold" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1 flex items-center justify-between">
                                        <span>{{ t('سعر الخصم (اختياري)', 'Sale Price (optional)') }}</span>
                                        <span v-if="computedDiscount > 0" class="text-[10px] text-rose-600 font-extrabold">-{{ computedDiscount }}%</span>
                                    </label>
                                    <input v-model.number="form.sale_price" type="number" min="1" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm font-bold" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('المخزون *', 'Stock *') }}</label>
                                    <input v-model.number="form.stock" type="number" min="0" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm font-bold" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('الوزن', 'Weight') }}</label>
                                    <input v-model="form.weight" placeholder="2.27 kg / 300 g" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('عدد الجرعات', 'Servings') }}</label>
                                    <input v-model="form.servings" placeholder="60 Servings" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold mb-1">{{ t('الهدف التدريبي', 'Goal Tag') }}</label>
                                    <input v-model="form.goal_tag" placeholder="lean-muscle / fat-loss / strength" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold mb-1">{{ t('وصف مختصر', 'Short Description') }}</label>
                                    <textarea v-model="form.short_description" rows="2" class="w-full p-3 rounded-xl border border-slate-200 text-xs" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold mb-1">{{ t('المميزات (ميزة في كل سطر)', 'Highlights (one per line)') }}</label>
                                    <textarea v-model="form.highlightsText" rows="2" class="w-full p-3 rounded-xl border border-slate-200 text-xs" />
                                </div>
                            </div>

                            <!-- Dynamic Attributes & Options Builder -->
                            <ProductOptionsEditor v-model="form.options" />

                            <!-- Toggles -->
                            <div class="flex flex-wrap gap-4 pt-1">
                                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                                    <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                                    <span>{{ t('مفعّل في المتجر', 'Active in Store') }}</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                                    <input v-model="form.is_featured" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                                    <Star class="w-3.5 h-3.5 text-amber-500" />
                                    <span>{{ t('منتج مميز', 'Featured') }}</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                                    <input v-model="form.is_bestseller" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                                    <Sparkles class="w-3.5 h-3.5 text-[#1C61E7]" />
                                    <span>{{ t('الأكثر مبيعاً', 'Bestseller') }}</span>
                                </label>
                            </div>
                        </div>

                        <!-- Sticky Bottom Action Bar -->
                        <div class="px-6 py-4 bg-[#F8F9FB] border-t border-slate-200 flex items-center justify-end gap-2.5 shrink-0">
                            <button type="button" @click="modalOpen = false" class="h-11 px-5 rounded-xl bg-white border border-slate-200 text-xs font-bold cursor-pointer">
                                {{ t('إلغاء', 'Cancel') }}
                            </button>
                            <button
                                type="submit"
                                :disabled="formSaving"
                                class="h-11 px-7 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm shadow-lg shadow-[#FE831C]/25 cursor-pointer transition-colors"
                            >
                                {{ editingProduct ? t('حفظ التعديلات', 'Save Changes') : t('إضافة المنتج', 'Create Product') }}
                            </button>
                        </div>
                    </form>
                </Transition>
            </div>
        </Transition>
    </div>
</template>
