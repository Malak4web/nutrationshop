<script setup>
import { ref, watch } from 'vue';
import { Settings, Save, KeyRound } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t, can, saveSettings, changeOwnPassword } = useAdminStore();

const form = ref({
    store_name: '',
    tagline: '',
    tagline_ar: '',
    phone: '',
    whatsapp: '',
    free_shipping_threshold: '2500',
    free_shaker_threshold: '3500',
    flat_shipping_fee: '75',
    shipping_badge: '',
    announcement_bar: '',
});

const savingSettings = ref(false);
const passForm = ref({ current: '', next: '' });
const savingPass = ref(false);

watch(
    () => adminState.settings,
    (val) => {
        if (val) form.value = { ...form.value, ...val };
    },
    { immediate: true }
);

const submitSettings = async () => {
    savingSettings.value = true;
    await saveSettings(form.value);
    savingSettings.value = false;
};

const submitPassword = async () => {
    savingPass.value = true;
    const ok = await changeOwnPassword(passForm.value.current, passForm.value.next);
    savingPass.value = false;
    if (ok) passForm.value = { current: '', next: '' };
};
</script>

<template>
    <div class="grid lg:grid-cols-12 gap-5">
        <!-- Store Configuration -->
        <form
            v-if="can('settings.view')"
            @submit.prevent="submitSettings"
            class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-6 space-y-4"
        >
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <Settings class="w-5 h-5 text-[#FE831C]" />
                <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                    {{ t('إعدادات المتجر والشحن', 'Store & Shipping Configuration') }}
                </h3>
            </div>

            <div class="grid sm:grid-cols-2 gap-3.5 text-xs">
                <div>
                    <label class="block font-bold mb-1">{{ t('اسم المتجر', 'Store Name') }}</label>
                    <input v-model="form.store_name" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('شارة الشحن', 'Shipping Badge') }}</label>
                    <input v-model="form.shipping_badge" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('الشعار بالإنجليزية', 'Tagline (EN)') }}</label>
                    <input v-model="form.tagline" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('الشعار بالعربية', 'Tagline (AR)') }}</label>
                    <input v-model="form.tagline_ar" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('رقم الهاتف', 'Phone Number') }}</label>
                    <input v-model="form.phone" :disabled="!can('settings.manage')" dir="ltr" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('رقم الواتساب (دولي بدون +)', 'WhatsApp (international digits)') }}</label>
                    <input v-model="form.whatsapp" :disabled="!can('settings.manage')" dir="ltr" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('سعر الشحن الثابت (EGP)', 'Flat Shipping Fee (EGP)') }}</label>
                    <input v-model="form.flat_shipping_fee" type="number" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-bold" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('الحد الأدنى للشحن المجاني (EGP)', 'Free Shipping Threshold (EGP)') }}</label>
                    <input v-model="form.free_shipping_threshold" type="number" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-bold" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('حد الحصول على شيكر مجاني (EGP)', 'Free Shaker Threshold (EGP)') }}</label>
                    <input v-model="form.free_shaker_threshold" type="number" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-bold" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('شريط إعلان أعلى المتجر (اختياري)', 'Top Announcement Bar (optional)') }}</label>
                    <input v-model="form.announcement_bar" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
            </div>

            <button
                v-if="can('settings.manage')"
                type="submit"
                :disabled="savingSettings"
                class="h-10 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
            >
                <Save class="w-4 h-4" />
                <span>{{ t('حفظ إعدادات المتجر', 'Save Store Settings') }}</span>
            </button>
        </form>

        <!-- Own Account Password -->
        <form @submit.prevent="submitPassword" class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-6 space-y-4 h-fit">
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <KeyRound class="w-5 h-5 text-[#1C61E7]" />
                <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                    {{ t('تغيير كلمة المرور', 'Change Password') }}
                </h3>
            </div>
            <div class="space-y-3 text-xs">
                <div>
                    <label class="block font-bold mb-1">{{ t('كلمة المرور الحالية', 'Current Password') }}</label>
                    <input v-model="passForm.current" type="password" required class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
                <div>
                    <label class="block font-bold mb-1">{{ t('كلمة المرور الجديدة (8+ أحرف)', 'New Password (8+ chars)') }}</label>
                    <input v-model="passForm.next" type="password" minlength="8" required class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                </div>
            </div>
            <button
                type="submit"
                :disabled="savingPass"
                class="w-full h-10 rounded-xl bg-[#0D0F13] hover:bg-[#1C61E7] text-white font-bold text-xs cursor-pointer transition-colors"
            >
                {{ t('تحديث كلمة المرور', 'Update Password') }}
            </button>
        </form>
    </div>
</template>
