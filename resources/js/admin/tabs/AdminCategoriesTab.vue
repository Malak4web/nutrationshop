<script setup>
import { ref } from 'vue';
import { Plus, Edit3, Trash2, X, LayoutGrid } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';
import ImageUploader from '../components/ImageUploader.vue';

const { adminState, t, can, createCategory, updateCategory, deleteCategory } = useAdminStore();

const modalOpen = ref(false);
const editing = ref(null);
const saving = ref(false);

const form = ref({
    name: '',
    name_ar: '',
    description: '',
    local_image: '',
    gallery: [],
    goal_tag: '',
    sort_order: 1,
    is_featured: true,
});

const openCreate = () => {
    editing.value = null;
    form.value = {
        name: '',
        name_ar: '',
        description: '',
        local_image: '',
        gallery: [],
        goal_tag: '',
        sort_order: (adminState.categories?.length || 0) + 1,
        is_featured: true,
    };
    modalOpen.value = true;
};

const openEdit = (cat) => {
    editing.value = cat;
    const img = cat.display_image || cat.local_image || cat.image_url || '';
    form.value = {
        name: cat.name || '',
        name_ar: cat.name_ar || '',
        description: cat.description || '',
        local_image: img,
        gallery: img ? [img] : [],
        goal_tag: cat.goal_tag || '',
        sort_order: cat.sort_order ?? 1,
        is_featured: Boolean(cat.is_featured),
    };
    modalOpen.value = true;
};

const submit = async () => {
    saving.value = true;
    const payload = {
        name: form.value.name,
        name_ar: form.value.name_ar || null,
        description: form.value.description || null,
        local_image: form.value.local_image || null,
        goal_tag: form.value.goal_tag || null,
        sort_order: Number(form.value.sort_order || 0),
        is_featured: Boolean(form.value.is_featured),
    };
    const res = editing.value
        ? await updateCategory(editing.value.id, payload)
        : await createCategory(payload);
    saving.value = false;
    if (res) modalOpen.value = false;
};

const handleDelete = async (cat) => {
    if (!confirm(t(`حذف التصنيف "${cat.name}"؟`, `Delete category "${cat.name}"?`))) return;
    await deleteCategory(cat);
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="font-display font-extrabold text-lg text-[#0D0F13] flex items-center gap-2">
                <LayoutGrid class="w-4 h-4 text-[#FE831C]" />
                <span>{{ t('إدارة التصنيفات', 'Store Categories') }} ({{ adminState.categories.length }})</span>
            </h3>
            <button
                v-if="can('categories.manage')"
                type="button"
                @click="openCreate"
                class="h-9 px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>{{ t('تصنيف جديد', 'New Category') }}</span>
            </button>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="cat in adminState.categories"
                :key="cat.id"
                class="bg-white rounded-2xl border border-slate-200 p-4 flex items-center gap-3.5"
            >
                <img
                    :src="cat.display_image || '/images/brand/logo.png'"
                    class="w-16 h-16 rounded-xl bg-[#F8F9FB] border border-slate-100 object-contain p-1.5 shrink-0"
                />
                <div class="flex-1 min-w-0">
                    <div class="font-extrabold text-sm text-[#0D0F13] truncate">{{ cat.name }}</div>
                    <div class="text-xs text-slate-500 truncate">{{ cat.name_ar || '—' }}</div>
                    <div class="flex items-center gap-2 mt-1.5 text-[10px] font-bold">
                        <span class="px-2 py-0.5 rounded-md bg-[#E1EBFF] text-[#1C61E7] tabular-nums">
                            {{ cat.products_count || 0 }} {{ t('منتج', 'items') }}
                        </span>
                        <span class="text-slate-400">#{{ cat.sort_order }}</span>
                    </div>
                </div>
                <div v-if="can('categories.manage')" class="flex flex-col gap-1.5">
                    <button
                        type="button"
                        @click="openEdit(cat)"
                        class="h-8 w-8 rounded-lg bg-[#F3F5F8] hover:bg-[#0D0F13] hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Edit3 class="w-3.5 h-3.5" />
                    </button>
                    <button
                        type="button"
                        @click="handleDelete(cat)"
                        class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Category Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="modalOpen = false"
        >
            <form @submit.prevent="submit" class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-3xl p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">
                        {{ editing ? t('تعديل التصنيف', 'Edit Category') : t('تصنيف جديد', 'New Category') }}
                    </h3>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg bg-slate-100 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <ImageUploader
                    v-model:primary-image="form.local_image"
                    v-model:gallery="form.gallery"
                    :multiple="false"
                />

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ t('الاسم بالإنجليزية *', 'Name (EN) *') }}</label>
                        <input v-model="form.name" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ t('الاسم بالعربية', 'Name (AR)') }}</label>
                        <input v-model="form.name_ar" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ t('ترتيب الظهور', 'Sort Order') }}</label>
                        <input v-model.number="form.sort_order" type="number" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">{{ t('وسم الهدف', 'Goal Tag') }}</label>
                        <input v-model="form.goal_tag" placeholder="lean-muscle" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold mb-1">{{ t('الوصف', 'Description') }}</label>
                        <textarea v-model="form.description" rows="2" class="w-full p-3 rounded-xl border border-slate-200 text-xs" />
                    </div>
                </div>

                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer">
                    <input v-model="form.is_featured" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                    <span>{{ t('إظهار في الواجهة الرئيسية', 'Featured on Homepage') }}</span>
                </label>

                <button
                    type="submit"
                    :disabled="saving"
                    class="w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm cursor-pointer"
                >
                    {{ t('حفظ التصنيف', 'Save Category') }}
                </button>
            </form>
        </div>
    </div>
</template>
