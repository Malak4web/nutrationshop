<script setup>
import { ref, computed } from 'vue';
import {
    Search,
    RefreshCw,
    Upload,
    Phone,
    MessageCircle,
    Plus,
    X,
    Save,
    MapPin,
} from 'lucide-vue-next';
import { useAdminStore } from '../../admin/useAdminStore';

const {
    adminState,
    formatPrice,
    t,
    can,
    fetchCustomerDetail,
    createCustomer,
    updateCustomer,
    syncCustomersFromOrders,
    importCustomersFile,
    whatsappHref,
} = useAdminStore();

const search = ref('');
const syncing = ref(false);
const importInput = ref(null);

const selected = ref(null);
const editForm = ref({});
const editTags = ref('');
const saving = ref(false);

const addSheetOpen = ref(false);
const newCust = ref({ name: '', phone: '', email: '', governorate: 'Cairo', city: '', address: '', notes: '' });

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return adminState.customers || [];
    return (adminState.customers || []).filter((c) =>
        String(c.name || '').toLowerCase().includes(q) ||
        String(c.phone || '').toLowerCase().includes(q) ||
        String(c.email || '').toLowerCase().includes(q) ||
        String(c.governorate || '').toLowerCase().includes(q)
    );
});

const handleSync = async () => {
    syncing.value = true;
    await syncCustomersFromOrders();
    syncing.value = false;
};

const handleImportFile = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    await importCustomersFile(file);
    e.target.value = '';
};

const openDetail = async (c) => {
    selected.value = c;
    editForm.value = {
        name: c.name || '',
        phone: c.phone || '',
        email: c.email || '',
        governorate: c.governorate || '',
        city: c.city || '',
        address: c.address || '',
        notes: c.notes || '',
    };
    editTags.value = Array.isArray(c.tags) ? c.tags.join(', ') : '';
    const fresh = await fetchCustomerDetail(c.id);
    if (fresh) selected.value = fresh;
};

const saveDetail = async () => {
    if (!selected.value) return;
    saving.value = true;
    const tags = editTags.value.split(',').map((s) => s.trim()).filter(Boolean);
    const updated = await updateCustomer(selected.value.id, { ...editForm.value, tags });
    saving.value = false;
    if (updated) selected.value = updated;
};

const submitNew = async () => {
    saving.value = true;
    const res = await createCustomer(newCust.value);
    saving.value = false;
    if (res) {
        addSheetOpen.value = false;
        newCust.value = { name: '', phone: '', email: '', governorate: 'Cairo', city: '', address: '', notes: '' };
    }
};
</script>

<template>
    <div class="px-4 py-3 space-y-3">
        <input ref="importInput" type="file" accept=".json,.csv" class="hidden" @change="handleImportFile" />

        <!-- Search -->
        <div class="relative">
            <Search class="w-4 h-4 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
                v-model="search"
                type="search"
                :placeholder="t('ابحث باسم العميل أو الهاتف...', 'Search customer name or phone...')"
                class="w-full h-11 ps-10 pe-4 rounded-2xl bg-white border border-slate-200 text-xs font-semibold focus:outline-none focus:border-[#FE831C]"
            />
        </div>

        <!-- CRM Action Chips -->
        <div class="flex gap-2 overflow-x-auto no-scrollbar">
            <button
                v-if="can('customers.manage')"
                type="button"
                @click="addSheetOpen = true"
                class="shrink-0 h-9 px-3.5 rounded-xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1"
            >
                <Plus class="w-4 h-4" />
                <span>{{ t('عميل جديد', 'Add') }}</span>
            </button>
            <button
                v-if="can('customers.import_export') || can('customers.manage')"
                type="button"
                @click="handleSync"
                class="shrink-0 h-9 px-3.5 rounded-xl bg-white border border-slate-200 text-[#0D0F13] font-bold text-xs flex items-center gap-1.5"
            >
                <RefreshCw class="w-3.5 h-3.5 text-[#1C61E7]" :class="{ 'animate-spin': syncing }" />
                <span>{{ t('مزامنة من الطلبات', 'Sync Orders') }}</span>
            </button>
            <button
                v-if="can('customers.import_export')"
                type="button"
                @click="importInput?.click()"
                class="shrink-0 h-9 px-3.5 rounded-xl bg-[#0D0F13] text-white font-bold text-xs flex items-center gap-1.5"
            >
                <Upload class="w-3.5 h-3.5 text-[#FE831C]" />
                <span>{{ t('استيراد JSON/CSV', 'Import JSON/CSV') }}</span>
            </button>
        </div>

        <!-- Customer Cards -->
        <div v-if="!filtered.length" class="bg-white rounded-3xl p-8 text-center text-xs text-slate-400">
            {{ t('لا توجد بيانات عملاء حالياً. اضغط مزامنة أو استيراد.', 'No customers yet. Tap Sync or Import.') }}
        </div>

        <div class="space-y-2.5">
            <div
                v-for="cust in filtered"
                :key="cust.id"
                @click="openDetail(cust)"
                class="bg-white rounded-2xl border border-slate-200/90 p-3.5 space-y-2 active:scale-[0.99] transition-transform"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-extrabold text-sm text-[#0D0F13] truncate">{{ cust.name }}</div>
                        <div class="text-[11px] text-slate-500 flex items-center gap-1 mt-0.5">
                            <MapPin class="w-3 h-3 text-[#FE831C]" />
                            <span>{{ cust.governorate || 'Egypt' }}</span>
                            <span>·</span>
                            <span>{{ cust.orders_count || 0 }} {{ t('طلب', 'orders') }}</span>
                        </div>
                    </div>
                    <div class="font-display font-extrabold text-sm text-[#FE831C] tabular-nums shrink-0">
                        {{ formatPrice(cust.total_spent) }}
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2 border-t border-slate-100" @click.stop>
                    <span class="text-xs font-bold text-slate-600 tabular-nums" dir="ltr">{{ cust.phone || cust.email || '—' }}</span>
                    <div class="flex items-center gap-1.5">
                        <a
                            v-if="cust.phone"
                            :href="`tel:${cust.phone}`"
                            class="w-9 h-9 rounded-xl bg-[#F3F5F8] text-[#1C61E7] flex items-center justify-center"
                        >
                            <Phone class="w-4 h-4" />
                        </a>
                        <a
                            v-if="cust.phone"
                            :href="whatsappHref(cust.phone)"
                            target="_blank"
                            rel="noopener"
                            class="w-9 h-9 rounded-xl bg-[#25D366]/15 text-[#1DA851] flex items-center justify-center"
                        >
                            <MessageCircle class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Customer Detail Bottom Sheet -->
        <div
            v-if="selected"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-end"
            @click.self="selected = null"
        >
            <div class="w-full max-h-[90vh] overflow-y-auto bg-white rounded-t-[30px] p-5 pb-8 space-y-4 shadow-2xl">
                <div class="w-12 h-1.5 rounded-full bg-slate-200 mx-auto" />
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">{{ selected.name }}</h3>
                        <div class="text-xs font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(selected.total_spent) }} · {{ selected.orders_count || 0 }} {{ t('طلب', 'orders') }}</div>
                    </div>
                    <button type="button" @click="selected = null" class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center"><X class="w-4 h-4" /></button>
                </div>

                <form v-if="can('customers.manage')" @submit.prevent="saveDetail" class="space-y-3 text-xs">
                    <input v-model="editForm.name" required :placeholder="t('الاسم', 'Name')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                    <div class="grid grid-cols-2 gap-2">
                        <input v-model="editForm.phone" :placeholder="t('الهاتف', 'Phone')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                        <input v-model="editForm.governorate" :placeholder="t('المحافظة', 'Governorate')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                    </div>
                    <input v-model="editForm.address" :placeholder="t('العنوان', 'Address')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                    <input v-model="editTags" :placeholder="t('وسوم: VIP, جملة', 'Tags: VIP, Wholesale')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                    <textarea v-model="editForm.notes" rows="2" :placeholder="t('ملاحظات CRM...', 'CRM Notes...')" class="w-full p-3 rounded-xl border border-slate-200" />
                    <button type="submit" :disabled="saving" class="w-full h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-1.5">
                        <Save class="w-4 h-4" />
                        <span>{{ t('حفظ ملف العميل', 'Save Profile') }}</span>
                    </button>
                </form>

                <div v-if="selected.orders?.length" class="space-y-2 pt-2 border-t border-slate-100">
                    <div class="text-[11px] font-extrabold uppercase text-slate-500">{{ t('سجل الطلبات', 'Order History') }}</div>
                    <div v-for="o in selected.orders" :key="o.id" class="p-3 rounded-xl bg-[#F8F9FB] flex items-center justify-between text-xs">
                        <div>
                            <div class="font-extrabold text-[#0D0F13]">{{ o.order_number }}</div>
                            <div class="text-[10px] text-slate-400">{{ new Date(o.created_at).toLocaleDateString() }} · {{ o.status }}</div>
                        </div>
                        <span class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(o.total) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Customer Bottom Sheet -->
        <div
            v-if="addSheetOpen"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-end"
            @click.self="addSheetOpen = false"
        >
            <form @submit.prevent="submitNew" class="w-full bg-white rounded-t-[30px] p-5 pb-8 space-y-3 text-xs shadow-2xl">
                <div class="w-12 h-1.5 rounded-full bg-slate-200 mx-auto" />
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-lg text-[#0D0F13]">{{ t('عميل جديد', 'New Customer') }}</h3>
                    <button type="button" @click="addSheetOpen = false" class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center"><X class="w-4 h-4" /></button>
                </div>
                <input v-model="newCust.name" required :placeholder="t('الاسم *', 'Name *')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                <div class="grid grid-cols-2 gap-2">
                    <input v-model="newCust.phone" :placeholder="t('رقم الهاتف', 'Phone')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                    <input v-model="newCust.governorate" :placeholder="t('المحافظة', 'Governorate')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                </div>
                <input v-model="newCust.address" :placeholder="t('العنوان بالتفصيل', 'Address')" class="w-full h-11 px-3 rounded-xl border border-slate-200" />
                <textarea v-model="newCust.notes" rows="2" :placeholder="t('ملاحظات...', 'Notes...')" class="w-full p-3 rounded-xl border border-slate-200" />
                <button type="submit" :disabled="saving" class="w-full h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm">
                    {{ t('حفظ العميل', 'Save Customer') }}
                </button>
            </form>
        </div>
    </div>
</template>
