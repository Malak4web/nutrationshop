<script setup>
import { ref, computed } from 'vue';
import {
    Search,
    RefreshCw,
    Upload,
    Download,
    Plus,
    Eye,
    Phone,
    MessageCircle,
    Trash2,
    X,
    Save,
    Tag,
    UserCheck,
    FileJson,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const {
    adminState,
    formatPrice,
    t,
    can,
    fetchCustomerDetail,
    createCustomer,
    updateCustomer,
    deleteCustomer,
    syncCustomersFromOrders,
    importCustomersFile,
    exportCsv,
    whatsappHref,
} = useAdminStore();

const search = ref('');
const filterType = ref('all');
const syncing = ref(false);
const importModalOpen = ref(false);
const importing = ref(false);
const importFile = ref(null);

const detailModalOpen = ref(false);
const detailLoading = ref(false);
const selectedCustomer = ref(null);
const editForm = ref({});
const editTagsInput = ref('');
const savingCustomer = ref(false);

const addModalOpen = ref(false);
const newCustomer = ref({
    name: '',
    phone: '',
    email: '',
    governorate: 'Cairo',
    city: '',
    address: '',
    notes: '',
});

const filteredCustomers = computed(() => {
    const q = search.value.trim().toLowerCase();
    return (adminState.customers || []).filter((c) => {
        if (filterType.value === 'repeat' && (c.orders_count || 0) < 2) return false;
        if (filterType.value === 'vip' && (c.total_spent || 0) < 3000 && !(c.tags || []).includes('VIP')) return false;
        if (filterType.value === 'wordpress' && c.source !== 'wordpress' && !c.wp_customer_id) return false;
        if (!q) return true;
        return (
            String(c.name || '').toLowerCase().includes(q) ||
            String(c.phone || '').toLowerCase().includes(q) ||
            String(c.email || '').toLowerCase().includes(q) ||
            String(c.governorate || '').toLowerCase().includes(q)
        );
    });
});

const avgLtv = computed(() => {
    const list = adminState.customers || [];
    if (!list.length) return 0;
    const sum = list.reduce((acc, c) => acc + Number(c.total_spent || 0), 0);
    return Math.round(sum / list.length);
});

const handleSync = async () => {
    syncing.value = true;
    await syncCustomersFromOrders();
    syncing.value = false;
};

const handleImport = async () => {
    if (!importFile.value) return;
    importing.value = true;
    const res = await importCustomersFile(importFile.value);
    importing.value = false;
    if (res) {
        importModalOpen.value = false;
        importFile.value = null;
    }
};

const openCustomerDetail = async (cust) => {
    detailModalOpen.value = true;
    detailLoading.value = true;
    selectedCustomer.value = cust;
    editForm.value = {
        name: cust.name || '',
        phone: cust.phone || '',
        email: cust.email || '',
        governorate: cust.governorate || '',
        city: cust.city || '',
        address: cust.address || '',
        notes: cust.notes || '',
    };
    editTagsInput.value = Array.isArray(cust.tags) ? cust.tags.join(', ') : '';
    const fresh = await fetchCustomerDetail(cust.id);
    if (fresh) {
        selectedCustomer.value = fresh;
    }
    detailLoading.value = false;
};

const saveCustomerDetail = async () => {
    if (!selectedCustomer.value) return;
    savingCustomer.value = true;
    const tags = editTagsInput.value
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);
    const updated = await updateCustomer(selectedCustomer.value.id, {
        ...editForm.value,
        tags,
    });
    savingCustomer.value = false;
    if (updated) {
        selectedCustomer.value = updated;
    }
};

const submitNewCustomer = async () => {
    savingCustomer.value = true;
    const res = await createCustomer(newCustomer.value);
    savingCustomer.value = false;
    if (res) {
        addModalOpen.value = false;
        newCustomer.value = { name: '', phone: '', email: '', governorate: 'Cairo', city: '', address: '', notes: '' };
    }
};

const handleDelete = async (cust) => {
    if (!confirm(t(`هل تريد حذف العميل "${cust.name}"؟`, `Delete customer "${cust.name}"?`))) return;
    const ok = await deleteCustomer(cust);
    if (ok && selectedCustomer.value?.id === cust.id) {
        detailModalOpen.value = false;
    }
};

const exportCustomersCsv = () => {
    exportCsv(
        `customers-${new Date().toISOString().slice(0, 10)}.csv`,
        ['Name', 'Phone', 'Email', 'Governorate', 'City', 'Address', 'Orders Count', 'Total Spent (EGP)', 'Tags', 'Source', 'Notes'],
        filteredCustomers.value.map((c) => [
            c.name,
            c.phone || '',
            c.email || '',
            c.governorate || '',
            c.city || '',
            c.address || '',
            c.orders_count || 0,
            c.total_spent || 0,
            (c.tags || []).join('|'),
            c.source || 'storefront',
            c.notes || '',
        ])
    );
};
</script>

<template>
    <div class="space-y-4">
        <!-- Customer Summary Strip -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('إجمالي العملاء', 'Total Customers') }}</div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ adminState.customers.length }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('عملاء متكررين (2+)', 'Repeat Buyers') }}</div>
                <div class="font-display font-extrabold text-2xl text-[#1C61E7] tabular-nums">
                    {{ adminState.customers.filter((c) => (c.orders_count || 0) >= 2).length }}
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('متوسط الإنفاق', 'Avg Lifetime Spend') }}</div>
                <div class="font-display font-extrabold text-2xl text-[#FE831C] tabular-nums">{{ formatPrice(avgLtv) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('عملاء VIP (3,000+)', 'VIP Customers') }}</div>
                <div class="font-display font-extrabold text-2xl text-emerald-600 tabular-nums">
                    {{ adminState.customers.filter((c) => (c.total_spent || 0) >= 3000 || (c.tags || []).includes('VIP')).length }}
                </div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative w-60">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('بحث بالاسم، الهاتف، الإيميل...', 'Search name, phone, email...')"
                        class="w-full h-9 ps-9 pe-3 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#FE831C]"
                    />
                </div>
                <select v-model="filterType" class="h-9 px-3 rounded-xl bg-white border border-slate-200 text-xs font-bold">
                    <option value="all">{{ t('كل العملاء', 'All Customers') }}</option>
                    <option value="repeat">{{ t('عملاء متكررين', 'Repeat Buyers') }}</option>
                    <option value="vip">{{ t('عملاء VIP', 'VIP Customers') }}</option>
                    <option value="wordpress">{{ t('مستوردين من ووردبريس', 'WordPress Imported') }}</option>
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="can('customers.manage')"
                    type="button"
                    @click="addModalOpen = true"
                    class="h-9 px-3.5 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
                >
                    <Plus class="w-4 h-4" />
                    <span>{{ t('عميل جديد', 'Add Customer') }}</span>
                </button>
                <button
                    v-if="can('customers.import_export') || can('customers.manage')"
                    type="button"
                    :disabled="syncing"
                    @click="handleSync"
                    class="h-9 px-3 rounded-xl bg-white border border-slate-200 hover:border-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
                >
                    <RefreshCw class="w-3.5 h-3.5 text-[#1C61E7]" :class="{ 'animate-spin': syncing }" />
                    <span>{{ t('مزامنة من الطلبات', 'Sync from Orders') }}</span>
                </button>
                <button
                    v-if="can('customers.import_export')"
                    type="button"
                    @click="importModalOpen = true"
                    class="h-9 px-3 rounded-xl bg-[#0D0F13] hover:bg-[#1C61E7] text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer transition-colors"
                >
                    <Upload class="w-3.5 h-3.5 text-[#FE831C]" />
                    <span>{{ t('استيراد JSON / CSV', 'Import JSON / CSV') }}</span>
                </button>
                <button
                    type="button"
                    @click="exportCustomersCsv"
                    class="h-9 px-3 rounded-xl bg-white border border-slate-200 hover:border-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
                >
                    <Download class="w-3.5 h-3.5 text-emerald-600" />
                    <span>CSV</span>
                </button>
            </div>
        </div>

        <!-- Customers Table -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                    <tr>
                        <th class="p-3.5 text-start">{{ t('العميل', 'Customer') }}</th>
                        <th class="p-3.5 text-start">{{ t('التواصل', 'Contact') }}</th>
                        <th class="p-3.5 text-start">{{ t('الموقع', 'Location') }}</th>
                        <th class="p-3.5 text-start">{{ t('الطلبات', 'Orders') }}</th>
                        <th class="p-3.5 text-start">{{ t('إجمالي الشراء', 'Lifetime Spend') }}</th>
                        <th class="p-3.5 text-start">{{ t('إجراءات', 'Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-if="!filteredCustomers.length">
                        <td colspan="6" class="p-8 text-center text-slate-400">
                            <div class="space-y-2">
                                <UserCheck class="w-8 h-8 mx-auto text-slate-300" />
                                <div>{{ t('لا توجد بيانات عملاء بعد. يمكنك المزامنة من الطلبات أو استيراد ملف WordPress JSON / CSV.', 'No customers yet. Sync from orders or import WordPress JSON / CSV.') }}</div>
                            </div>
                        </td>
                    </tr>
                    <tr v-for="cust in filteredCustomers" :key="cust.id" class="hover:bg-[#F6F7F9]/60">
                        <td class="p-3.5">
                            <div class="font-bold text-[#0D0F13]">{{ cust.name }}</div>
                            <div class="flex flex-wrap gap-1 mt-1">
                                <span
                                    v-for="tag in (cust.tags || [])"
                                    :key="tag"
                                    class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-extrabold"
                                >
                                    {{ tag }}
                                </span>
                                <span
                                    v-if="cust.source === 'wordpress' || cust.wp_customer_id"
                                    class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold"
                                >
                                    WP
                                </span>
                            </div>
                        </td>
                        <td class="p-3.5">
                            <div class="font-semibold tabular-nums" dir="ltr">{{ cust.phone || '—' }}</div>
                            <div class="text-[11px] text-slate-500">{{ cust.email || '' }}</div>
                        </td>
                        <td class="p-3.5">
                            <div class="font-semibold">{{ cust.governorate || 'Egypt' }}</div>
                            <div class="text-[11px] text-slate-400 line-clamp-1 max-w-[200px]">{{ cust.address || cust.city || '' }}</div>
                        </td>
                        <td class="p-3.5 font-extrabold tabular-nums">{{ cust.orders_count || 0 }}</td>
                        <td class="p-3.5 font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(cust.total_spent) }}</td>
                        <td class="p-3.5">
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="openCustomerDetail(cust)"
                                    class="h-8 px-2.5 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold flex items-center gap-1 cursor-pointer transition-colors"
                                >
                                    <Eye class="w-3.5 h-3.5" />
                                    <span>{{ t('ملف CRM', 'CRM') }}</span>
                                </button>
                                <a
                                    v-if="cust.phone"
                                    :href="whatsappHref(cust.phone, `مرحباً ${cust.name} من Nutrition Shop!`)"
                                    target="_blank"
                                    rel="noopener"
                                    class="h-8 w-8 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-colors"
                                >
                                    <MessageCircle class="w-3.5 h-3.5" />
                                </a>
                                <button
                                    v-if="can('customers.manage')"
                                    type="button"
                                    @click="handleDelete(cust)"
                                    class="h-8 w-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Import Customers Modal (WordPress JSON or CSV) -->
        <div
            v-if="importModalOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="importModalOpen = false"
        >
            <div class="w-full max-w-lg bg-white rounded-3xl p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-xl text-[#0D0F13] flex items-center gap-2">
                        <FileJson class="w-5 h-5 text-[#FE831C]" />
                        <span>{{ t('استيراد بيانات العملاء والطلبات', 'Import Customers & Orders') }}</span>
                    </h3>
                    <button type="button" @click="importModalOpen = false" class="p-1.5 rounded-lg bg-slate-100 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-3.5 rounded-2xl bg-[#F8F9FB] border border-slate-200 text-xs text-slate-600 space-y-1.5">
                    <div class="font-extrabold text-[#0D0F13]">{{ t('الصيغ المدعومة:', 'Supported formats:') }}</div>
                    <div>• <strong>WordPress / WooCommerce JSON</strong> (<code>store_export.json</code>) — {{ t('يستورد العملاء والطلبات التاريخية تلقائياً', 'imports both customers & historical orders') }}</div>
                    <div>• <strong>CSV File</strong> — {{ t('أعمدة مثل: name, phone, email, governorate, city, address, notes', 'columns: name, phone, email, governorate, city, address, notes') }}</div>
                </div>

                <input
                    type="file"
                    accept=".json,.csv,application/json,text/csv"
                    @change="importFile = $event.target.files?.[0] || null"
                    class="w-full p-3 rounded-xl border border-dashed border-slate-300 text-xs bg-white"
                />

                <button
                    type="button"
                    :disabled="!importFile || importing"
                    @click="handleImport"
                    class="w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] disabled:opacity-50 text-[#0D0F13] font-extrabold text-sm cursor-pointer"
                >
                    {{ importing ? t('جاري الاستيراد...', 'Importing...') : t('بدء الاستيراد الآن', 'Start Import') }}
                </button>
            </div>
        </div>

        <!-- Add Customer Modal -->
        <div
            v-if="addModalOpen"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="addModalOpen = false"
        >
            <form @submit.prevent="submitNewCustomer" class="w-full max-w-lg bg-white rounded-3xl p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">{{ t('إضافة عميل جديد', 'Add New Customer') }}</h3>
                    <button type="button" @click="addModalOpen = false" class="p-1.5 rounded-lg bg-slate-100 cursor-pointer"><X class="w-4 h-4" /></button>
                </div>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="col-span-2">
                        <label class="block font-bold mb-1">{{ t('الاسم *', 'Name *') }}</label>
                        <input v-model="newCustomer.name" required class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('رقم الهاتف', 'Phone') }}</label>
                        <input v-model="newCustomer.phone" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('البريد الإلكتروني', 'Email') }}</label>
                        <input v-model="newCustomer.email" type="email" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('المحافظة', 'Governorate') }}</label>
                        <input v-model="newCustomer.governorate" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('المدينة / المنطقة', 'City / Area') }}</label>
                        <input v-model="newCustomer.city" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold mb-1">{{ t('العنوان بالتفصيل', 'Full Address') }}</label>
                        <input v-model="newCustomer.address" class="w-full h-10 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div class="col-span-2">
                        <label class="block font-bold mb-1">{{ t('ملاحظات CRM', 'CRM Notes') }}</label>
                        <textarea v-model="newCustomer.notes" rows="2" class="w-full p-3 rounded-xl border border-slate-200" />
                    </div>
                </div>
                <button type="submit" :disabled="savingCustomer" class="w-full h-11 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm cursor-pointer">
                    {{ t('حفظ العميل', 'Save Customer') }}
                </button>
            </form>
        </div>

        <!-- Customer CRM Detail & Order History Modal -->
        <div
            v-if="detailModalOpen && selectedCustomer"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="detailModalOpen = false"
        >
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-3xl p-6 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="font-display font-extrabold text-2xl text-[#0D0F13]">{{ selectedCustomer.name }}</h3>
                        <div class="flex items-center gap-3 mt-1 text-xs">
                            <span class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(selectedCustomer.total_spent) }}</span>
                            <span class="text-slate-400">·</span>
                            <span class="font-bold text-slate-600">{{ selectedCustomer.orders_count || 0 }} {{ t('طلبات', 'orders') }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            v-if="selectedCustomer.phone"
                            :href="`tel:${selectedCustomer.phone}`"
                            class="h-9 px-3 rounded-xl bg-[#F3F5F8] text-xs font-bold flex items-center gap-1"
                        >
                            <Phone class="w-3.5 h-3.5 text-[#1C61E7]" />
                            <span>{{ t('اتصال', 'Call') }}</span>
                        </a>
                        <a
                            v-if="selectedCustomer.phone"
                            :href="whatsappHref(selectedCustomer.phone)"
                            target="_blank"
                            rel="noopener"
                            class="h-9 px-3 rounded-xl bg-[#25D366] text-white text-xs font-bold flex items-center gap-1"
                        >
                            <MessageCircle class="w-3.5 h-3.5" />
                            <span>WhatsApp</span>
                        </a>
                        <button type="button" @click="detailModalOpen = false" class="p-2 rounded-xl bg-slate-100 cursor-pointer"><X class="w-4 h-4" /></button>
                    </div>
                </div>

                <!-- Editable CRM Profile -->
                <form v-if="can('customers.manage')" @submit.prevent="saveCustomerDetail" class="grid sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-bold mb-1">{{ t('الاسم', 'Name') }}</label>
                        <input v-model="editForm.name" required class="w-full h-9 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('رقم الهاتف', 'Phone') }}</label>
                        <input v-model="editForm.phone" class="w-full h-9 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('البريد الإلكتروني', 'Email') }}</label>
                        <input v-model="editForm.email" type="email" class="w-full h-9 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1">{{ t('المحافظة / المدينة', 'Governorate / City') }}</label>
                        <div class="flex gap-1.5">
                            <input v-model="editForm.governorate" class="w-1/2 h-9 px-2.5 rounded-xl border border-slate-200" />
                            <input v-model="editForm.city" class="w-1/2 h-9 px-2.5 rounded-xl border border-slate-200" />
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1">{{ t('العنوان', 'Address') }}</label>
                        <input v-model="editForm.address" class="w-full h-9 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1 flex items-center gap-1">
                            <Tag class="w-3.5 h-3.5 text-[#FE831C]" />
                            <span>{{ t('وسوم العميل (افصل بفاصلة: VIP, جملة, كوتش)', 'Tags (comma-separated: VIP, Coach, Wholesale)') }}</span>
                        </label>
                        <input v-model="editTagsInput" placeholder="VIP, Returning, Coach" class="w-full h-9 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1">{{ t('ملاحظات المتابعة (CRM Notes)', 'CRM Notes') }}</label>
                        <textarea v-model="editForm.notes" rows="2" class="w-full p-2.5 rounded-xl border border-slate-200" />
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" :disabled="savingCustomer" class="h-9 px-5 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold flex items-center gap-1.5 cursor-pointer">
                            <Save class="w-3.5 h-3.5" />
                            <span>{{ t('حفظ ملف العميل', 'Save CRM Profile') }}</span>
                        </button>
                    </div>
                </form>

                <!-- Order History -->
                <div class="border-t border-slate-100 pt-4 space-y-2.5">
                    <div class="text-xs font-extrabold uppercase text-slate-500">
                        {{ t('سجل طلبات العميل', 'Order History') }} ({{ selectedCustomer.orders?.length || 0 }})
                    </div>
                    <div v-if="detailLoading" class="text-xs text-slate-400 py-4 text-center">{{ t('جاري التحميل...', 'Loading...') }}</div>
                    <div v-else-if="!(selectedCustomer.orders?.length)" class="text-xs text-slate-400 py-4 text-center">
                        {{ t('لا توجد طلبات مسجلة لهذا العميل.', 'No orders recorded for this customer.') }}
                    </div>
                    <div v-else class="space-y-2">
                        <div
                            v-for="ord in selectedCustomer.orders"
                            :key="ord.id"
                            class="p-3 rounded-xl border border-slate-200 bg-[#F8F9FB] text-xs space-y-1"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-extrabold text-[#0D0F13]">{{ ord.order_number }}</span>
                                <span class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(ord.total) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span>{{ new Date(ord.created_at).toLocaleDateString() }}</span>
                                <span class="uppercase font-bold">{{ ord.status }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
