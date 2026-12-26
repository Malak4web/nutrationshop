<script setup>
import { ref, computed, watch } from 'vue';
import {
    Settings,
    Save,
    KeyRound,
    Wallet,
    MessageCircle,
    Mail,
    Plus,
    X,
    Send,
    ExternalLink,
    CheckCircle2,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t, can, saveSettings, changeOwnPassword, testWhatsAppAlert, testEmailAlert, notify } = useAdminStore();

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
    instapay_enabled: '1',
    instapay_handle: '',
    instapay_name: '',
    vodafone_cash_enabled: '1',
    vodafone_cash_number: '',
    vodafone_cash_name: '',
    payment_instructions_ar: '',
    payment_instructions_en: '',
    admin_whatsapp_notify_enabled: '1',
    admin_whatsapp_notify_number: '',
    admin_whatsapp_provider: 'none',
    admin_whatsapp_api_key: '',
    admin_whatsapp_instance_id: '',
    admin_whatsapp_webhook_url: '',
    admin_email_notify_enabled: '1',
    admin_email_notify_recipients: '',
    mail_driver: 'env',
    mail_api_key: '',
    mail_host: '',
    mail_port: '465',
    mail_encryption: 'ssl',
    mail_username: '',
    mail_password: '',
    mail_from_address: '',
    mail_from_name: 'NUTRITION SHOP',
    ga4_measurement_id: '',
    gtm_container_id: '',
});

const savingSettings = ref(false);
const testingWa = ref(false);
const waTestResult = ref(null);
const testingEmail = ref(false);
const emailTestResult = ref(null);
const newRecipientInput = ref('');
const passForm = ref({ current: '', next: '' });
const savingPass = ref(false);

const recipientList = computed(() =>
    String(form.value.admin_email_notify_recipients || '')
        .split(/[\s,;]+/)
        .map((e) => e.trim().toLowerCase())
        .filter((e) => e.length > 0)
);

const addRecipientEmail = () => {
    const raw = newRecipientInput.value.trim();
    if (!raw) return;
    const incoming = raw
        .split(/[\s,;]+/)
        .map((e) => e.trim().toLowerCase())
        .filter(Boolean);
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const invalid = incoming.filter((e) => !emailRegex.test(e));
    if (invalid.length > 0) {
        notify(t(`البريد الإلكتروني غير صحيح: ${invalid[0]}`, `Invalid email: ${invalid[0]}`), 'error');
        return;
    }
    const merged = Array.from(new Set([...recipientList.value, ...incoming]));
    form.value.admin_email_notify_recipients = merged.join(', ');
    newRecipientInput.value = '';
};

const removeRecipientEmail = (email) => {
    const next = recipientList.value.filter((e) => e !== email);
    form.value.admin_email_notify_recipients = next.join(', ');
};

const handleTestEmail = async () => {
    if (newRecipientInput.value.trim()) {
        addRecipientEmail();
    }
    testingEmail.value = true;
    await saveSettings(form.value);
    emailTestResult.value = await testEmailAlert(form.value.admin_email_notify_recipients);
    testingEmail.value = false;
};

watch(
    () => adminState.settings,
    (val) => {
        if (val) form.value = { ...form.value, ...val };
    },
    { immediate: true }
);

const submitSettings = async () => {
    if (newRecipientInput.value.trim()) {
        addRecipientEmail();
    }
    savingSettings.value = true;
    await saveSettings(form.value);
    savingSettings.value = false;
};

const handleTestWhatsApp = async () => {
    testingWa.value = true;
    await saveSettings(form.value);
    waTestResult.value = await testWhatsAppAlert(form.value.admin_whatsapp_notify_number);
    testingWa.value = false;
};

const submitPassword = async () => {
    savingPass.value = true;
    const ok = await changeOwnPassword(passForm.value.current, passForm.value.next);
    savingPass.value = false;
    if (ok) passForm.value = { current: '', next: '' };
};
</script>

<template>
    <div class="space-y-5">
        <form v-if="can('settings.view')" @submit.prevent="submitSettings" class="space-y-5">
            <!-- 1. InstaPay & Vodafone Cash Payments -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center">
                            <Wallet class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                                {{ t('إعدادات الدفع الإلكتروني (InstaPay & Vodafone Cash)', 'Online Transfers (InstaPay & Vodafone Cash)') }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                {{ t('تظهر هذه الأرقام تلقائياً للعميل عند الدفع مع إمكانية النسخ ورفع صورة إيصال التحويل.', 'Displayed to customers at checkout with 1-tap copy and transfer receipt upload.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4 text-xs">
                    <!-- InstaPay Box -->
                    <div class="p-4 rounded-2xl border border-purple-200 bg-purple-50/40 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-sm text-purple-900">InstaPay Egypt</span>
                            <label class="flex items-center gap-1.5 font-bold cursor-pointer">
                                <input
                                    type="checkbox"
                                    :checked="form.instapay_enabled === '1'"
                                    :disabled="!can('settings.manage')"
                                    @change="form.instapay_enabled = $event.target.checked ? '1' : '0'"
                                    class="w-4 h-4 accent-purple-600"
                                />
                                <span>{{ t('مفعّل', 'Enabled') }}</span>
                            </label>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('عنوان / رقم إنستا باي (IPA أو رقم الهاتف)', 'InstaPay Address / Phone') }}</label>
                            <input
                                v-model="form.instapay_handle"
                                :disabled="!can('settings.manage')"
                                dir="ltr"
                                placeholder="nutritionshop@instapay  or  010XXXXXXXX"
                                class="w-full h-10 px-3 rounded-xl border border-purple-200 bg-white font-bold"
                            />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('اسم صاحب الحساب', 'Account Holder Name') }}</label>
                            <input
                                v-model="form.instapay_name"
                                :disabled="!can('settings.manage')"
                                placeholder="Nutrition Shop Egypt"
                                class="w-full h-10 px-3 rounded-xl border border-purple-200 bg-white"
                            />
                        </div>
                    </div>

                    <!-- Vodafone Cash Box -->
                    <div class="p-4 rounded-2xl border border-rose-200 bg-rose-50/40 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-sm text-rose-900">Vodafone Cash</span>
                            <label class="flex items-center gap-1.5 font-bold cursor-pointer">
                                <input
                                    type="checkbox"
                                    :checked="form.vodafone_cash_enabled === '1'"
                                    :disabled="!can('settings.manage')"
                                    @change="form.vodafone_cash_enabled = $event.target.checked ? '1' : '0'"
                                    class="w-4 h-4 accent-rose-600"
                                />
                                <span>{{ t('مفعّل', 'Enabled') }}</span>
                            </label>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('رقم محفظة فودافون كاش', 'Vodafone Cash Wallet Number') }}</label>
                            <input
                                v-model="form.vodafone_cash_number"
                                :disabled="!can('settings.manage')"
                                dir="ltr"
                                placeholder="010XXXXXXXX"
                                class="w-full h-10 px-3 rounded-xl border border-rose-200 bg-white font-bold tabular-nums"
                            />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('اسم صاحب المحفظة', 'Wallet Holder Name') }}</label>
                            <input
                                v-model="form.vodafone_cash_name"
                                :disabled="!can('settings.manage')"
                                placeholder="Nutrition Shop Wallet"
                                class="w-full h-10 px-3 rounded-xl border border-rose-200 bg-white"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold mb-1">{{ t('تعليمات الدفع للعميل (بالعربية)', 'Transfer Instructions (AR)') }}</label>
                        <input v-model="form.payment_instructions_ar" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('تعليمات الدفع للعميل (بالإنجليزية)', 'Transfer Instructions (EN)') }}</label>
                        <input v-model="form.payment_instructions_en" :disabled="!can('settings.manage')" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                </div>
            </div>

            <!-- 2. Admin WhatsApp Order Notifications -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#25D366]/15 text-[#128C7E] flex items-center justify-center">
                            <MessageCircle class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                                {{ t('إشعارات الطلبات الجديدة على واتساب الأدمن', 'Admin WhatsApp New-Order Alerts') }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                {{ t('حدد رقم الواتساب الذي يستقبل تفاصيل كل طلب جديد فور إتمامه (تلقائياً عبر API أو مباشر عبر wa.me).', 'Choose the exact WhatsApp number that receives every new order alert.') }}
                            </p>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                        <input
                            type="checkbox"
                            :checked="form.admin_whatsapp_notify_enabled === '1'"
                            :disabled="!can('settings.manage')"
                            @change="form.admin_whatsapp_notify_enabled = $event.target.checked ? '1' : '0'"
                            class="w-4 h-4 accent-[#25D366]"
                        />
                        <span>{{ t('تفعيل إشعارات الواتساب', 'Enable Alerts') }}</span>
                    </label>
                </div>

                <div class="grid md:grid-cols-2 gap-3.5 text-xs">
                    <div>
                        <label class="block font-bold mb-1">{{ t('رقم واتساب الأدمن المستلم للإشعارات (مع كود الدولة)', 'Admin Notification WhatsApp Number (with country code)') }}</label>
                        <input
                            v-model="form.admin_whatsapp_notify_number"
                            :disabled="!can('settings.manage')"
                            dir="ltr"
                            placeholder="2010XXXXXXXX"
                            class="w-full h-10 px-3 rounded-xl border border-slate-200 font-bold tabular-nums"
                        />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('طريقة الإرسال التلقائي', 'Automatic Delivery Provider') }}</label>
                        <select
                            v-model="form.admin_whatsapp_provider"
                            :disabled="!can('settings.manage')"
                            class="w-full h-10 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                        >
                            <option value="callmebot">{{ t('CallMeBot (مجاني - إرسال تلقائي فوري في 30 ثانية)', 'CallMeBot (Free Instant Auto-Send)') }}</option>
                            <option value="ultramsg">{{ t('UltraMsg API (احترافي للشركات)', 'UltraMsg WhatsApp API') }}</option>
                            <option value="meta_cloud">{{ t('Meta WhatsApp Cloud API (الرسمي)', 'Meta Official Cloud API') }}</option>
                            <option value="webhook">{{ t('Webhook مخصص (n8n / Make / Evolution API)', 'Custom Webhook (n8n / Make / Evolution)') }}</option>
                            <option value="none">{{ t('بدون API (رابط واتساب مباشر للعميل فقط)', 'Direct wa.me Only (No Server API)') }}</option>
                        </select>
                    </div>

                    <div v-if="form.admin_whatsapp_provider === 'callmebot'" class="md:col-span-2 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900 space-y-2">
                        <div class="font-extrabold text-xs">{{ t('تفعيل CallMeBot المجاني في ضغطة واحدة (بدون إنشاء حساب!):', 'Activate Free CallMeBot in 1 Tap (No Account Signup Needed!):') }}</div>
                        <div>1. {{ t('اضغط الزر الأخضر بالأسفل من موبايلك الذي عليه واتساب الأدمن وأرسل الرسالة الجاهزة كما هي.', 'Tap the green button below from your admin WhatsApp phone and send the pre-filled message.') }}</div>
                        <div>2. {{ t('سيرد عليك البوت خلال ثوانٍ برقم الـ API Key الخاص برقمك — انسخه وضعه في الخانة بالأسفل ثم اضغط "حفظ وإرسال رسالة تجريبية"!', 'The bot replies in seconds with your personal API Key — paste it below and click Test!') }}</div>
                        <div class="flex flex-wrap gap-2">
                            <a
                                href="https://wa.me/34644975414?text=I%20allow%20callmebot%20to%20send%20me%20messages"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-2 h-9 px-4 rounded-xl bg-[#25D366] hover:bg-[#1DA851] text-white font-extrabold text-xs transition-colors"
                            >
                                <MessageCircle class="w-4 h-4" />
                                <span>{{ t('تفعيل CallMeBot (الرقم الأساسي) ↗', 'Activate CallMeBot (Primary) ↗') }}</span>
                            </a>
                            <a
                                href="https://wa.me/34644263377?text=I%20allow%20callmebot%20to%20send%20me%20messages"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-2 h-9 px-3.5 rounded-xl bg-white border border-emerald-300 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition-colors"
                            >
                                <span>{{ t('الرقم البديل (+34 644 26 33 77) ↗', 'Backup Bot Number ↗') }}</span>
                            </a>
                        </div>
                    </div>

                    <div v-if="['callmebot', 'ultramsg', 'meta_cloud', 'webhook'].includes(form.admin_whatsapp_provider)">
                        <label class="block font-bold mb-1">
                            {{ form.admin_whatsapp_provider === 'callmebot' ? 'CallMeBot API Key' : form.admin_whatsapp_provider === 'meta_cloud' ? 'Meta Access Token' : 'API Token / Key' }}
                        </label>
                        <input
                            v-model="form.admin_whatsapp_api_key"
                            :disabled="!can('settings.manage')"
                            dir="ltr"
                            type="password"
                            placeholder="••••••••••••"
                            class="w-full h-10 px-3 rounded-xl border border-slate-200"
                        />
                    </div>

                    <div v-if="['ultramsg', 'meta_cloud'].includes(form.admin_whatsapp_provider)">
                        <label class="block font-bold mb-1">
                            {{ form.admin_whatsapp_provider === 'meta_cloud' ? 'Meta Phone Number ID' : 'UltraMsg Instance ID (e.g. instance12345)' }}
                        </label>
                        <input
                            v-model="form.admin_whatsapp_instance_id"
                            :disabled="!can('settings.manage')"
                            dir="ltr"
                            class="w-full h-10 px-3 rounded-xl border border-slate-200"
                        />
                    </div>

                    <div v-if="form.admin_whatsapp_provider === 'webhook'" class="md:col-span-2">
                        <label class="block font-bold mb-1">Webhook Endpoint URL</label>
                        <input
                            v-model="form.admin_whatsapp_webhook_url"
                            :disabled="!can('settings.manage')"
                            dir="ltr"
                            placeholder="https://your-n8n-or-evolution-api.com/webhook/order-alert"
                            class="w-full h-10 px-3 rounded-xl border border-slate-200"
                        />
                    </div>
                </div>

                <div v-if="can('settings.manage')" class="flex flex-wrap items-center gap-3 pt-1">
                    <button
                        type="button"
                        :disabled="testingWa"
                        @click="handleTestWhatsApp"
                        class="h-10 px-4 rounded-xl bg-[#25D366] hover:bg-[#1DA851] text-white font-extrabold text-xs flex items-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <Send class="w-3.5 h-3.5" />
                        <span>{{ testingWa ? t('جاري الإرسال...', 'Sending...') : t('حفظ وإرسال رسالة تجريبية الآن', 'Save & Send Test Alert') }}</span>
                    </button>

                    <div v-if="waTestResult" class="flex items-center gap-2 text-xs font-bold">
                        <CheckCircle2 v-if="waTestResult.sent" class="w-4 h-4 text-emerald-600" />
                        <span :class="waTestResult.sent ? 'text-emerald-700' : 'text-slate-600'">{{ waTestResult.log }}</span>
                        <a
                            v-if="!waTestResult.sent && waTestResult.wa_url"
                            :href="waTestResult.wa_url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1 text-[#1C61E7] underline"
                        >
                            <span>{{ t('جرّب الرابط المباشر', 'Open Direct Link') }}</span>
                            <ExternalLink class="w-3 h-3" />
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2.5. Admin Email New-Order Notifications -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#E1EBFF] text-[#1C61E7] flex items-center justify-center">
                            <Mail class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                                {{ t('إشعارات الطلبات الجديدة عبر البريد الإلكتروني (Email)', 'Admin Email New-Order Notifications') }}
                            </h3>
                            <p class="text-[11px] text-slate-500">
                                {{ t('أضف بريداً إلكترونياً أو أكثر لاستلام تفاصيل كل طلب جديد فور تأكيده من العميل.', 'Add one or more email addresses to receive instant notifications whenever a new order is placed.') }}
                            </p>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-extrabold cursor-pointer">
                        <input
                            type="checkbox"
                            :checked="form.admin_email_notify_enabled === '1'"
                            :disabled="!can('settings.manage')"
                            @change="form.admin_email_notify_enabled = $event.target.checked ? '1' : '0'"
                            class="w-4 h-4 accent-[#1C61E7]"
                        />
                        <span>{{ t('تفعيل إشعارات البريد الإلكتروني', 'Enable Email Alerts') }}</span>
                    </label>
                </div>

                <div class="space-y-3 text-xs">
                    <!-- Add Email Input -->
                    <div>
                        <label class="block font-bold mb-1">
                            {{ t('إضافة بريد إلكتروني للمستلمين', 'Add Recipient Email Address') }}
                        </label>
                        <div class="flex gap-2">
                            <input
                                v-model="newRecipientInput"
                                :disabled="!can('settings.manage')"
                                type="email"
                                dir="ltr"
                                placeholder="orders@nutritionshop4me.com"
                                @keydown.enter.prevent="addRecipientEmail"
                                class="flex-1 h-10 px-3 rounded-xl border border-slate-200 font-bold"
                            />
                            <button
                                v-if="can('settings.manage')"
                                type="button"
                                @click="addRecipientEmail"
                                class="h-10 px-4 rounded-xl bg-[#0D0F13] hover:bg-[#1C61E7] text-white font-extrabold text-xs flex items-center gap-1.5 cursor-pointer transition-colors"
                            >
                                <Plus class="w-4 h-4" />
                                <span>{{ t('إضافة', 'Add') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Recipient Chips -->
                    <div v-if="recipientList.length > 0" class="flex flex-wrap gap-2">
                        <span
                            v-for="email in recipientList"
                            :key="email"
                            dir="ltr"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#E1EBFF] text-[#1C61E7] font-bold text-xs"
                        >
                            <span>{{ email }}</span>
                            <button
                                v-if="can('settings.manage')"
                                type="button"
                                @click="removeRecipientEmail(email)"
                                class="w-4 h-4 rounded-full hover:bg-[#1C61E7] hover:text-white flex items-center justify-center cursor-pointer"
                            >
                                <X class="w-3 h-3" />
                            </button>
                        </span>
                    </div>
                    <p v-else class="text-[11px] text-slate-400">
                        {{ t('لم يتم إضافة أي بريد إلكتروني بعد. أضف الإيميلات التي تريد أن يصلها إشعار الطلب الجديد.', 'No recipient emails added yet. Add the email addresses that should receive new order alerts.') }}
                    </p>

                    <!-- SMTP / Mail Server Configuration -->
                    <div class="p-4 rounded-2xl bg-[#F6F7F9] border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-extrabold text-[#0D0F13]">
                                {{ t('إعدادات خادم الإرسال (SMTP / البريد)', 'Outgoing Mail Server (SMTP / Sendmail)') }}
                            </span>
                            <select
                                v-model="form.mail_driver"
                                :disabled="!can('settings.manage')"
                                class="h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold text-xs"
                            >
                                <option value="brevo">{{ t('Brevo API (الأسهل — مفتاح واحد فقط ومجاني 300 إيميل/يوم)', 'Brevo API (Easiest — 1 API Key, Free 300/day)') }}</option>
                                <option value="resend">{{ t('Resend API (مفتاح واحد فقط ومجاني 3,000 إيميل/شهر)', 'Resend API (1 API Key, Free 3,000/month)') }}</option>
                                <option value="sendmail">{{ t('Sendmail (إرسال مباشر من السيرفر بدون حساب أو باسورد)', 'Server Sendmail (Zero Setup)') }}</option>
                                <option value="smtp">{{ t('SMTP مخصص (Hostinger / cPanel / Gmail)', 'Custom SMTP (Hostinger / cPanel / Gmail)') }}</option>
                                <option value="env">{{ t('إعدادات السيرفر (.env)', 'Server .env Default') }}</option>
                            </select>
                        </div>

                        <div v-if="['brevo', 'resend'].includes(form.mail_driver)" class="grid sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2 p-3 rounded-xl bg-blue-50 border border-blue-200 text-[11px] text-blue-900 space-y-1">
                                <template v-if="form.mail_driver === 'brevo'">
                                    <div class="font-extrabold">{{ t('⚡ أسهل طريقة (بدون SMTP أو باسورد إيميل):', '⚡ Easiest Setup (No SMTP or Email Password):') }}</div>
                                    <div>
                                        1. {{ t('سجّل مجاناً على', 'Sign up free at') }}
                                        <a href="https://app.brevo.com/settings/keys/api" target="_blank" rel="noopener" class="underline font-extrabold">brevo.com (API Keys) ↗</a>
                                        {{ t('وانسخ الـ API Key وضعه بالأسفل.', 'and paste your API Key below.') }}
                                    </div>
                                    <div>2. {{ t('ضع نفس الإيميل الذي سجّلت به في خانة "إيميل المُرسل" واضغط حفظ وإرسال إيميل تجريبي!', 'Put your signup email in "From Email" and click Save & Test!') }}</div>
                                </template>
                                <template v-else>
                                    <div class="font-extrabold">{{ t('⚡ تفعيل Resend في 30 ثانية (مجاني 3,000 إيميل/شهر):', '⚡ Activate Resend in 30s (Free 3,000/month):') }}</div>
                                    <div>
                                        {{ t('انسخ الـ API Key من', 'Copy your API Key from') }}
                                        <a href="https://resend.com/api-keys" target="_blank" rel="noopener" class="underline font-extrabold">resend.com/api-keys ↗</a>
                                        {{ t('وضعه بالأسفل واضغط اختبار!', 'and paste it below!') }}
                                    </div>
                                </template>
                            </div>
                            <div>
                                <label class="block font-bold mb-1">
                                    {{ form.mail_driver === 'brevo' ? 'Brevo API Key (xkeysib-...)' : 'Resend API Key (re_...)' }}
                                </label>
                                <input
                                    v-model="form.mail_api_key"
                                    :disabled="!can('settings.manage')"
                                    type="password"
                                    dir="ltr"
                                    placeholder="••••••••••••••••"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('إيميل المُرسل (From Email)', 'From Email Address') }}</label>
                                <input
                                    v-model="form.mail_from_address"
                                    :disabled="!can('settings.manage')"
                                    dir="ltr"
                                    :placeholder="form.mail_driver === 'resend' ? 'onboarding@resend.dev' : 'your-email@gmail.com'"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                        </div>

                        <div v-else-if="form.mail_driver === 'smtp'" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div>
                                <label class="block font-bold mb-1">{{ t('خادم SMTP (Host)', 'SMTP Host') }}</label>
                                <input
                                    v-model="form.mail_host"
                                    :disabled="!can('settings.manage')"
                                    dir="ltr"
                                    placeholder="smtp.hostinger.com  or  smtp.gmail.com"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('المنفذ (Port)', 'SMTP Port') }}</label>
                                <input
                                    v-model="form.mail_port"
                                    :disabled="!can('settings.manage')"
                                    type="number"
                                    dir="ltr"
                                    placeholder="465"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold tabular-nums"
                                />
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('التشفير (Encryption)', 'Encryption') }}</label>
                                <select
                                    v-model="form.mail_encryption"
                                    :disabled="!can('settings.manage')"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                >
                                    <option value="ssl">SSL (Port 465)</option>
                                    <option value="tls">TLS / STARTTLS (Port 587)</option>
                                    <option value="none">{{ t('بدون تشفير', 'None') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('اسم المستخدم / الإيميل (Username)', 'SMTP Username / Email') }}</label>
                                <input
                                    v-model="form.mail_username"
                                    :disabled="!can('settings.manage')"
                                    dir="ltr"
                                    placeholder="orders@nutritionshop4me.com"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('كلمة مرور البريد / App Password', 'SMTP Password / App Password') }}</label>
                                <input
                                    v-model="form.mail_password"
                                    :disabled="!can('settings.manage')"
                                    type="password"
                                    dir="ltr"
                                    placeholder="••••••••••••"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white"
                                />
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('إيميل المُرسل (From Address)', 'From Email Address') }}</label>
                                <input
                                    v-model="form.mail_from_address"
                                    :disabled="!can('settings.manage')"
                                    dir="ltr"
                                    placeholder="orders@nutritionshop4me.com"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                            <p class="sm:col-span-2 lg:col-span-3 text-[11px] text-slate-500 leading-relaxed">
                                {{ t('💡 لـ Hostinger: الخادم smtp.hostinger.com والمنفذ 465 (SSL). لـ Gmail: الخادم smtp.gmail.com والمنفذ 465 (SSL) مع استخدام App Password من إعدادات أمان جوجل.', '💡 Hostinger: smtp.hostinger.com port 465 (SSL). Gmail: smtp.gmail.com port 465 (SSL) with a Google App Password.') }}
                            </p>
                        </div>

                        <div v-else-if="form.mail_driver === 'sendmail'" class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">{{ t('إيميل المُرسل (From Address)', 'From Email Address') }}</label>
                                <input
                                    v-model="form.mail_from_address"
                                    :disabled="!can('settings.manage')"
                                    dir="ltr"
                                    placeholder="orders@nutritionshop4me.com"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                            <div>
                                <label class="block font-bold mb-1">{{ t('اسم المُرسل (From Name)', 'From Name') }}</label>
                                <input
                                    v-model="form.mail_from_name"
                                    :disabled="!can('settings.manage')"
                                    placeholder="NUTRITION SHOP"
                                    class="w-full h-9 px-3 rounded-xl border border-slate-200 bg-white font-bold"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="can('settings.manage')" class="flex flex-wrap items-center gap-3 pt-1">
                    <button
                        type="button"
                        :disabled="testingEmail || (recipientList.length === 0 && !newRecipientInput.trim())"
                        @click="handleTestEmail"
                        class="h-10 px-4 rounded-xl bg-[#1C61E7] hover:bg-[#144DC2] disabled:opacity-50 text-white font-extrabold text-xs flex items-center gap-1.5 cursor-pointer transition-colors"
                    >
                        <Send class="w-3.5 h-3.5" />
                        <span>{{ testingEmail ? t('جاري الإرسال...', 'Sending...') : t('حفظ وإرسال إيميل تجريبي الآن', 'Save & Send Test Email') }}</span>
                    </button>

                    <div v-if="emailTestResult" class="flex items-center gap-2 text-xs font-bold">
                        <CheckCircle2 v-if="emailTestResult.sent" class="w-4 h-4 text-emerald-600" />
                        <span :class="emailTestResult.sent ? 'text-emerald-700' : 'text-rose-600'">{{ emailTestResult.log }}</span>
                    </div>
                </div>
            </div>

            <!-- 3. General Store & Shipping Configuration -->
            <div class="grid lg:grid-cols-12 gap-5">
                <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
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
                            <label class="block font-bold mb-1">{{ t('رقم واتساب خدمة العملاء', 'Storefront WhatsApp Number') }}</label>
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
                        <div>
                            <label class="block font-bold mb-1">{{ t('معرّف Google Analytics 4 (GA4)', 'Google Analytics 4 (Measurement ID)') }}</label>
                            <input v-model="form.ga4_measurement_id" :disabled="!can('settings.manage')" dir="ltr" placeholder="G-XXXXXXXXXX" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-bold" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('معرّف Google Tag Manager (GTM)', 'Google Tag Manager (Container ID)') }}</label>
                            <input v-model="form.gtm_container_id" :disabled="!can('settings.manage')" dir="ltr" placeholder="GTM-XXXXXXX" class="w-full h-10 px-3 rounded-xl border border-slate-200 font-bold" />
                        </div>
                    </div>

                    <button
                        v-if="can('settings.manage')"
                        type="submit"
                        :disabled="savingSettings"
                        class="h-11 px-6 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center gap-2 cursor-pointer"
                    >
                        <Save class="w-4 h-4" />
                        <span>{{ t('حفظ جميع الإعدادات', 'Save All Settings') }}</span>
                    </button>
                </div>

                <!-- Own Account Password -->
                <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200 p-6 space-y-4 h-fit">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                        <KeyRound class="w-5 h-5 text-[#1C61E7]" />
                        <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">
                            {{ t('تغيير كلمة المرور', 'Change Password') }}
                        </h3>
                    </div>
                    <div class="space-y-3 text-xs">
                        <div>
                            <label class="block font-bold mb-1">{{ t('كلمة المرور الحالية', 'Current Password') }}</label>
                            <input v-model="passForm.current" type="password" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                        </div>
                        <div>
                            <label class="block font-bold mb-1">{{ t('كلمة المرور الجديدة (8+ أحرف)', 'New Password (8+ chars)') }}</label>
                            <input v-model="passForm.next" type="password" minlength="8" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                        </div>
                    </div>
                    <button
                        type="button"
                        :disabled="savingPass || !passForm.current || passForm.next.length < 8"
                        @click="submitPassword"
                        class="w-full h-10 rounded-xl bg-[#0D0F13] hover:bg-[#1C61E7] disabled:opacity-50 text-white font-bold text-xs cursor-pointer transition-colors"
                    >
                        {{ t('تحديث كلمة المرور', 'Update Password') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>
