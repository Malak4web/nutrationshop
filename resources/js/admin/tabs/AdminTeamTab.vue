<script setup>
import { ref } from 'vue';
import { UserCog, Plus, Edit3, Trash2, X, Shield, Power } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t, can, createTeamMember, updateTeamMember, deleteTeamMember } = useAdminStore();

const modalOpen = ref(false);
const editing = ref(null);
const saving = ref(false);

const form = ref({
    name: '',
    email: '',
    phone: '',
    admin_role_id: '',
    password: '',
    is_active: true,
});

const openCreate = () => {
    editing.value = null;
    form.value = {
        name: '',
        email: '',
        phone: '',
        admin_role_id: adminState.roles[1]?.id || adminState.roles[0]?.id || '',
        password: '',
        is_active: true,
    };
    modalOpen.value = true;
};

const openEdit = (member) => {
    editing.value = member;
    form.value = {
        name: member.name || '',
        email: member.email || '',
        phone: member.phone || '',
        admin_role_id: member.admin_role_id || member.role?.id || '',
        password: '',
        is_active: Boolean(member.is_active),
    };
    modalOpen.value = true;
};

const submit = async () => {
    saving.value = true;
    const payload = {
        name: form.value.name,
        email: form.value.email,
        phone: form.value.phone || null,
        admin_role_id: Number(form.value.admin_role_id),
        is_active: Boolean(form.value.is_active),
    };
    if (form.value.password) payload.password = form.value.password;

    const res = editing.value
        ? await updateTeamMember(editing.value.id, payload)
        : await createTeamMember(payload);
    saving.value = false;
    if (res) modalOpen.value = false;
};

const toggleActive = async (member) => {
    await updateTeamMember(member.id, { is_active: !member.is_active });
};

const handleDelete = async (member) => {
    if (!confirm(t(`حذف حساب الموظف "${member.name}"؟`, `Delete staff account "${member.name}"?`))) return;
    await deleteTeamMember(member);
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display font-extrabold text-xl text-[#0D0F13] flex items-center gap-2">
                    <UserCog class="w-5 h-5 text-[#1C61E7]" />
                    <span>{{ t('إدارة الفريق وحسابات الموظفين', 'Team & Staff Accounts') }}</span>
                </h3>
                <p class="text-xs text-slate-500">
                    {{ t('أضف مشرفين وموظفين وخصص لكل عضو الدور والصلاحيات المناسبة.', 'Add staff accounts and assign roles with exact permissions.') }}
                </p>
            </div>
            <button
                v-if="can('admins.manage')"
                type="button"
                @click="openCreate"
                class="h-10 px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <Plus class="w-4 h-4" />
                <span>{{ t('إضافة موظف جديد', 'Add Team Member') }}</span>
            </button>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                    <tr>
                        <th class="p-3.5 text-start">{{ t('العضو', 'Member') }}</th>
                        <th class="p-3.5 text-start">{{ t('الدور والصلاحية', 'Assigned Role') }}</th>
                        <th class="p-3.5 text-start">{{ t('الحالة', 'Status') }}</th>
                        <th class="p-3.5 text-start">{{ t('آخر تسجيل دخول', 'Last Login') }}</th>
                        <th class="p-3.5 text-start">{{ t('إجراءات', 'Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="m in adminState.team" :key="m.id" class="hover:bg-[#F6F7F9]/60">
                        <td class="p-3.5">
                            <div class="font-bold text-[#0D0F13] flex items-center gap-1.5">
                                <span>{{ m.name }}</span>
                                <span v-if="m.id === adminState.admin?.id" class="px-1.5 py-0.5 rounded bg-[#E1EBFF] text-[#1C61E7] text-[9px] font-extrabold">
                                    {{ t('أنت', 'You') }}
                                </span>
                            </div>
                            <div class="text-slate-500" dir="ltr">{{ m.email }}</div>
                            <div v-if="m.phone" class="text-[11px] text-slate-400 tabular-nums" dir="ltr">{{ m.phone }}</div>
                        </td>
                        <td class="p-3.5">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0D0F13] text-[#FE831C] font-extrabold text-[11px]">
                                <Shield class="w-3 h-3" />
                                <span>{{ m.role?.name || '—' }}</span>
                            </span>
                        </td>
                        <td class="p-3.5">
                            <span
                                class="px-2.5 py-1 rounded-lg font-bold text-[11px]"
                                :class="m.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'"
                            >
                                {{ m.is_active ? t('نشط', 'Active') : t('معطّل', 'Suspended') }}
                            </span>
                        </td>
                        <td class="p-3.5 text-slate-500 tabular-nums">
                            <div>{{ m.last_login_at ? new Date(m.last_login_at).toLocaleString() : t('لم يسجل بعد', 'Never') }}</div>
                            <div v-if="m.last_login_ip" class="text-[10px] text-slate-400">{{ m.last_login_ip }}</div>
                        </td>
                        <td class="p-3.5">
                            <div v-if="can('admins.manage')" class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="openEdit(m)"
                                    class="h-8 px-2.5 rounded-lg bg-[#0D0F13] hover:bg-[#1C61E7] text-white font-bold flex items-center gap-1 cursor-pointer transition-colors"
                                >
                                    <Edit3 class="w-3.5 h-3.5" />
                                    <span>{{ t('تعديل', 'Edit') }}</span>
                                </button>
                                <button
                                    v-if="m.id !== adminState.admin?.id"
                                    type="button"
                                    @click="toggleActive(m)"
                                    class="h-8 w-8 rounded-lg bg-amber-50 hover:bg-amber-500 text-amber-700 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                                    :title="m.is_active ? t('تعطيل الحساب', 'Suspend') : t('تفعيل الحساب', 'Activate')"
                                >
                                    <Power class="w-3.5 h-3.5" />
                                </button>
                                <button
                                    v-if="m.id !== adminState.admin?.id"
                                    type="button"
                                    @click="handleDelete(m)"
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

        <!-- Staff Modal -->
        <div
            v-if="modalOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="modalOpen = false"
        >
            <form @submit.prevent="submit" class="w-full max-w-md bg-white rounded-3xl p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">
                        {{ editing ? t('تعديل حساب الموظف', 'Edit Staff Member') : t('إضافة موظف جديد', 'Add Staff Member') }}
                    </h3>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg bg-slate-100 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-bold mb-1">{{ t('الاسم الكامل *', 'Full Name *') }}</label>
                        <input v-model="form.name" required class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('البريد الإلكتروني *', 'Email *') }}</label>
                        <input v-model="form.email" type="email" required class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('رقم الهاتف', 'Phone') }}</label>
                        <input v-model="form.phone" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('الدور الوظيفي *', 'Role *') }}</label>
                        <select v-model="form.admin_role_id" required class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white font-bold">
                            <option v-for="r in adminState.roles" :key="r.id" :value="r.id">{{ r.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">
                            {{ editing ? t('كلمة مرور جديدة (اتركها فارغة للإبقاء على الحالية)', 'New Password (leave blank to keep current)') : t('كلمة المرور * (8 أحرف على الأقل)', 'Password * (min 8 chars)') }}
                        </label>
                        <input v-model="form.password" :required="!editing" type="password" minlength="8" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <label class="flex items-center gap-2 font-bold cursor-pointer pt-1">
                        <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#FE831C]" />
                        <span>{{ t('الحساب مفعّل ويمكنه تسجيل الدخول', 'Account is active') }}</span>
                    </label>
                </div>

                <button
                    type="submit"
                    :disabled="saving"
                    class="w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm cursor-pointer"
                >
                    {{ t('حفظ البيانات', 'Save Team Member') }}
                </button>
            </form>
        </div>
    </div>
</template>
