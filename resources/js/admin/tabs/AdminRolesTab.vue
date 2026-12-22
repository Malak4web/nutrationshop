<script setup>
import { ref, computed } from 'vue';
import { ShieldCheck, Plus, Edit3, Trash2, X, Check, Lock, Users } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, isAr, t, can, createRole, updateRole, deleteRole } = useAdminStore();

const modalOpen = ref(false);
const editingRole = ref(null);
const saving = ref(false);

const form = ref({
    name: '',
    description: '',
    isWildcard: false,
    permissions: [],
});

const catalog = computed(() => adminState.permissionCatalog || []);

const allKeys = computed(() =>
    catalog.value.flatMap((g) => g.permissions.map((p) => p.key))
);

const openCreate = () => {
    editingRole.value = null;
    form.value = {
        name: '',
        description: '',
        isWildcard: false,
        permissions: ['dashboard.view'],
    };
    modalOpen.value = true;
};

const openEdit = (role) => {
    editingRole.value = role;
    const isWildcard = (role.permissions || []).includes('*');
    form.value = {
        name: role.name || '',
        description: role.description || '',
        isWildcard,
        permissions: isWildcard ? [...allKeys.value] : [...(role.permissions || [])],
    };
    modalOpen.value = true;
};

const togglePermission = (key) => {
    if (form.value.isWildcard) return;
    const idx = form.value.permissions.indexOf(key);
    if (idx >= 0) {
        form.value.permissions.splice(idx, 1);
    } else {
        form.value.permissions.push(key);
    }
};

const isGroupFullySelected = (group) => {
    if (form.value.isWildcard) return true;
    return group.permissions.every((p) => form.value.permissions.includes(p.key));
};

const toggleGroup = (group) => {
    if (form.value.isWildcard) return;
    const keys = group.permissions.map((p) => p.key);
    if (isGroupFullySelected(group)) {
        form.value.permissions = form.value.permissions.filter((k) => !keys.includes(k));
    } else {
        form.value.permissions = Array.from(new Set([...form.value.permissions, ...keys]));
    }
};

const submit = async () => {
    saving.value = true;
    const permissions = form.value.isWildcard ? ['*'] : [...form.value.permissions];
    const payload = {
        name: form.value.name,
        description: form.value.description,
        permissions,
    };
    const res = editingRole.value
        ? await updateRole(editingRole.value.id, payload)
        : await createRole(payload);
    saving.value = false;
    if (res) modalOpen.value = false;
};

const handleDelete = async (role) => {
    if (!confirm(t(`هل تريد حذف الدور "${role.name}"؟`, `Delete role "${role.name}"?`))) return;
    await deleteRole(role);
};
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display font-extrabold text-xl text-[#0D0F13] flex items-center gap-2">
                    <ShieldCheck class="w-5 h-5 text-[#FE831C]" />
                    <span>{{ t('الأدوار والصلاحيات التفصيلية (RBAC)', 'Roles & Granular Permissions (RBAC)') }}</span>
                </h3>
                <p class="text-xs text-slate-500">
                    {{ t('تحكم كامل في صلاحيات كل دور وظيفي على مستوى كل قسم وعملية في النظام.', 'Control exact access per module and action across every staff role.') }}
                </p>
            </div>
            <button
                v-if="can('roles.manage')"
                type="button"
                @click="openCreate"
                class="h-10 px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>{{ t('إنشاء دور جديد', 'Create New Role') }}</span>
            </button>
        </div>

        <!-- Roles Grid -->
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="role in adminState.roles"
                :key="role.id"
                class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between gap-4"
            >
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h4 class="font-display font-extrabold text-base text-[#0D0F13]">{{ role.name }}</h4>
                                <span
                                    v-if="role.is_system"
                                    class="px-2 py-0.5 rounded-md bg-[#0D0F13] text-[#FE831C] text-[9px] font-extrabold uppercase"
                                >
                                    {{ t('أساسي', 'System') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">{{ role.description || '—' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-[11px] font-bold">
                        <span class="px-2.5 py-1 rounded-lg bg-[#E1EBFF] text-[#1C61E7] flex items-center gap-1">
                            <Users class="w-3.5 h-3.5" />
                            <span>{{ role.users_count || 0 }} {{ t('موظف', 'staff') }}</span>
                        </span>
                        <span class="px-2.5 py-1 rounded-lg bg-[#F3F5F8] text-[#0D0F13]">
                            {{ (role.permissions || []).includes('*')
                                ? t('كل الصلاحيات (كامل)', 'Full Wildcard Access')
                                : `${(role.permissions || []).length} ${t('صلاحية', 'permissions')}` }}
                        </span>
                    </div>

                    <!-- Preview Permission Chips -->
                    <div class="flex flex-wrap gap-1 pt-1">
                        <span
                            v-if="(role.permissions || []).includes('*')"
                            class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-700 text-[10px] font-extrabold"
                        >
                            ★ ALL PERMISSIONS (*)
                        </span>
                        <template v-else>
                            <span
                                v-for="p in (role.permissions || []).slice(0, 6)"
                                :key="p"
                                class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-semibold"
                            >
                                {{ p }}
                            </span>
                            <span
                                v-if="(role.permissions || []).length > 6"
                                class="px-2 py-0.5 rounded-md bg-[#FE831C]/15 text-[#FE831C] text-[10px] font-extrabold"
                            >
                                +{{ role.permissions.length - 6 }}
                            </span>
                        </template>
                    </div>
                </div>

                <div v-if="can('roles.manage')" class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <button
                        type="button"
                        @click="openEdit(role)"
                        class="flex-1 h-9 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <Edit3 class="w-3.5 h-3.5" />
                        <span>{{ t('تعديل الصلاحيات', 'Edit Permissions') }}</span>
                    </button>
                    <button
                        v-if="!role.is_system"
                        type="button"
                        @click="handleDelete(role)"
                        class="h-9 w-9 rounded-xl bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Trash2 class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Permission Matrix Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="modalOpen = false"
        >
            <form @submit.prevent="submit" class="w-full max-w-3xl max-h-[92vh] overflow-y-auto bg-white rounded-3xl p-6 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-display font-extrabold text-2xl text-[#0D0F13]">
                            {{ editingRole ? t(`تعديل صلاحيات: ${editingRole.name}`, `Edit Role: ${editingRole.name}`) : t('إنشاء دور وظيفي جديد', 'Create Custom Role') }}
                        </h3>
                        <p class="text-xs text-slate-500">{{ t('حدد بدقة ما يمكن لأصحاب هذا الدور رؤيته وتعديله.', 'Choose exact permissions for staff assigned to this role.') }}</p>
                    </div>
                    <button type="button" @click="modalOpen = false" class="p-2 rounded-xl bg-slate-100 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <div class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-bold mb-1">{{ t('اسم الدور *', 'Role Name *') }}</label>
                        <input v-model="form.name" required placeholder="Sales & Fulfillment Lead" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('وصف مختصر', 'Description') }}</label>
                        <input v-model="form.description" :placeholder="t('مسؤول عن متابعة الطلبات والعملاء...', 'Handles orders and customers...')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                </div>

                <!-- Wildcard Toggle -->
                <div class="p-3.5 rounded-2xl bg-[#0D0F13] text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <Lock class="w-5 h-5 text-[#FE831C]" />
                        <div>
                            <div class="text-xs font-extrabold">{{ t('صلاحية كاملة غير مقيدة (Super Admin *)', 'Full Unrestricted Super Admin Access (*)') }}</div>
                            <div class="text-[11px] text-slate-400">{{ t('يمنح الوصول لجميع الأقسام والصلاحيات الحالية والمستقبلية', 'Grants access to every current and future permission') }}</div>
                        </div>
                    </div>
                    <input
                        v-model="form.isWildcard"
                        type="checkbox"
                        :disabled="editingRole?.is_system"
                        class="w-5 h-5 accent-[#FE831C] cursor-pointer"
                    />
                </div>

                <!-- Module-by-Module Permission Matrix -->
                <div class="space-y-4">
                    <div
                        v-for="group in catalog"
                        :key="group.group"
                        class="rounded-2xl border border-slate-200 overflow-hidden"
                    >
                        <div class="bg-[#F6F7F9] px-4 py-2.5 flex items-center justify-between border-b border-slate-200">
                            <span class="font-extrabold text-xs text-[#0D0F13]">
                                {{ isAr ? group.label_ar : group.label_en }}
                            </span>
                            <button
                                v-if="!form.isWildcard"
                                type="button"
                                @click="toggleGroup(group)"
                                class="text-[11px] font-extrabold text-[#1C61E7] hover:underline cursor-pointer"
                            >
                                {{ isGroupFullySelected(group) ? t('إلغاء الكل', 'Unselect All') : t('تحديد القسم بالكامل', 'Select All') }}
                            </button>
                        </div>

                        <div class="p-3 grid sm:grid-cols-2 gap-2.5">
                            <div
                                v-for="perm in group.permissions"
                                :key="perm.key"
                                @click="togglePermission(perm.key)"
                                class="p-3 rounded-xl border transition-all flex items-start gap-2.5"
                                :class="[
                                    form.isWildcard || form.permissions.includes(perm.key)
                                        ? 'border-[#FE831C] bg-[#FE831C]/8'
                                        : 'border-slate-200 hover:border-slate-300 bg-white',
                                    form.isWildcard ? 'opacity-70 cursor-not-allowed' : 'cursor-pointer',
                                ]"
                            >
                                <div
                                    class="w-5 h-5 rounded-md flex items-center justify-center shrink-0 mt-0.5 border"
                                    :class="
                                        form.isWildcard || form.permissions.includes(perm.key)
                                            ? 'bg-[#FE831C] border-[#FE831C] text-[#0D0F13]'
                                            : 'bg-white border-slate-300'
                                    "
                                >
                                    <Check v-if="form.isWildcard || form.permissions.includes(perm.key)" class="w-3.5 h-3.5 stroke-[3]" />
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-[#0D0F13]">
                                        {{ isAr ? perm.label_ar : perm.label_en }}
                                    </div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 leading-snug">
                                        {{ isAr ? perm.desc_ar : perm.desc_en }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <div class="text-xs font-bold text-slate-500">
                        {{ form.isWildcard ? t('جميع الصلاحيات مفعلة', 'All permissions enabled') : `${form.permissions.length} ${t('صلاحية محددة', 'selected')}` }}
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="modalOpen = false" class="h-10 px-4 rounded-xl bg-slate-100 text-xs font-bold cursor-pointer">
                            {{ t('إلغاء', 'Cancel') }}
                        </button>
                        <button
                            type="submit"
                            :disabled="saving || (!form.isWildcard && form.permissions.length === 0)"
                            class="h-10 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] disabled:opacity-50 text-[#0D0F13] font-extrabold text-xs cursor-pointer"
                        >
                            {{ t('حفظ الدور والصلاحيات', 'Save Role & Permissions') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
