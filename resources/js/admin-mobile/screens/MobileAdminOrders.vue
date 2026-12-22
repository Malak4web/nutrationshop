<script setup>
import { ref, computed } from 'vue';
import {
    Search,
    Phone,
    MessageCircle,
    MapPin,
    Truck,
    X,
    Save,
    Trash2,
    ChevronRight,
    Receipt,
    CheckCircle2,
    XCircle,
} from 'lucide-vue-next';
import { useAdminStore } from '../../admin/useAdminStore';

const {
    adminState,
    formatPrice,
    t,
    can,
    canAny,
    updateOrderStatus,
    updateOrderDetails,
    deleteOrder,
    whatsappHref,
} = useAdminStore();

const search = ref('');
const statusFilter = ref('all');
const activeOrder = ref(null);
const editStatus = ref('pending');
const editTracking = ref('');
const editNotes = ref('');
const saving = ref(false);

const pills = computed(() => [
    { key: 'all', label: t('الكل', 'All') },
    { key: 'pending', label: t('انتظار', 'Pending') },
    { key: 'confirmed', label: t('مؤكد', 'Confirmed') },
    { key: 'shipped', label: t('شُحن', 'Shipped') },
    { key: 'delivered', label: t('تم التوصيل', 'Delivered') },
    { key: 'cancelled', label: t('ملغي', 'Cancelled') },
]);

const statusTone = (status) => {
    switch (status) {
        case 'delivered': return 'bg-emerald-100 text-emerald-700';
        case 'confirmed': return 'bg-blue-100 text-blue-700';
        case 'shipped': return 'bg-indigo-100 text-indigo-700';
        case 'cancelled': return 'bg-rose-100 text-rose-700';
        default: return 'bg-amber-100 text-amber-800';
    }
};

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return (adminState.orders || []).filter((o) => {
        if (statusFilter.value !== 'all' && o.status !== statusFilter.value) return false;
        if (!q) return true;
        return (
            String(o.order_number || '').toLowerCase().includes(q) ||
            String(o.customer_name || '').toLowerCase().includes(q) ||
            String(o.customer_phone || '').toLowerCase().includes(q) ||
            String(o.governorate || '').toLowerCase().includes(q)
        );
    });
});

const openSheet = (order) => {
    activeOrder.value = order;
    editStatus.value = order.status;
    editTracking.value = order.tracking_number || '';
    editNotes.value = order.admin_notes || '';
};

const quickSetStatus = async (status) => {
    if (!activeOrder.value) return;
    editStatus.value = status;
    if (!can('orders.manage')) {
        const res = await updateOrderStatus(activeOrder.value, status, editTracking.value);
        if (res) activeOrder.value = res;
    }
};

const saveSheet = async () => {
    if (!activeOrder.value) return;
    saving.value = true;
    const res = can('orders.manage')
        ? await updateOrderDetails(activeOrder.value.id, {
              status: editStatus.value,
              tracking_number: editTracking.value || null,
              admin_notes: editNotes.value || null,
          })
        : await updateOrderStatus(activeOrder.value, editStatus.value, editTracking.value || null);
    saving.value = false;
    if (res) activeOrder.value = res;
};

const verifyPayment = async (paymentStatus) => {
    if (!activeOrder.value) return;
    saving.value = true;
    const res = await updateOrderDetails(activeOrder.value.id, { payment_status: paymentStatus });
    saving.value = false;
    if (res) activeOrder.value = res;
};

const removeOrder = async () => {
    if (!activeOrder.value) return;
    if (!confirm(t(`حذف الطلب ${activeOrder.value.order_number}؟`, `Delete order ${activeOrder.value.order_number}?`))) return;
    const ok = await deleteOrder(activeOrder.value);
    if (ok) activeOrder.value = null;
};
</script>

<template>
    <div class="px-4 py-3 space-y-3">
        <!-- Search Input -->
        <div class="relative">
            <Search class="w-4 h-4 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
                v-model="search"
                type="search"
                :placeholder="t('ابحث برقم الطلب أو العميل أو الهاتف...', 'Search order #, customer, phone...')"
                class="w-full h-11 ps-10 pe-4 rounded-2xl bg-white border border-slate-200 text-xs font-semibold focus:outline-none focus:border-[#FE831C]"
            />
        </div>

        <!-- Horizontal Filter Chips -->
        <div class="flex gap-1.5 overflow-x-auto no-scrollbar pb-1">
            <button
                v-for="p in pills"
                :key="p.key"
                type="button"
                @click="statusFilter = p.key"
                class="shrink-0 h-8 px-3.5 rounded-full text-xs font-extrabold transition-colors"
                :class="statusFilter === p.key ? 'bg-[#0D0F13] text-[#FE831C]' : 'bg-white border border-slate-200 text-slate-600'"
            >
                {{ p.label }}
            </button>
        </div>

        <!-- Order Cards -->
        <div v-if="!filtered.length" class="bg-white rounded-3xl p-10 text-center text-xs text-slate-400">
            {{ t('لا توجد طلبات مطابقة.', 'No orders found.') }}
        </div>

        <div class="space-y-3">
            <div
                v-for="order in filtered"
                :key="order.id"
                @click="openSheet(order)"
                class="bg-white rounded-2xl border border-slate-200/90 p-4 space-y-3 active:scale-[0.99] transition-transform"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-extrabold text-sm text-[#0D0F13] tabular-nums">{{ order.order_number }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase" :class="statusTone(order.status)">
                                {{ order.status }}
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5 tabular-nums">{{ new Date(order.created_at).toLocaleString() }}</div>
                    </div>
                    <div class="text-end">
                        <div class="font-display font-extrabold text-base text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</div>
                        <div class="text-[10px] font-bold text-slate-400 uppercase">{{ order.payment_method }}</div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 text-xs pt-2 border-t border-slate-100">
                    <div class="min-w-0">
                        <div class="font-bold text-[#0D0F13] truncate">{{ order.customer_name }}</div>
                        <div class="text-[11px] text-slate-500 flex items-center gap-1 truncate">
                            <MapPin class="w-3 h-3 text-[#FE831C] shrink-0" />
                            <span>{{ order.governorate }} · {{ (order.items || []).length }} {{ t('منتجات', 'items') }}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0" @click.stop>
                        <a
                            v-if="order.customer_phone && order.customer_phone !== 'N/A'"
                            :href="`tel:${order.customer_phone}`"
                            class="w-9 h-9 rounded-xl bg-[#F3F5F8] text-[#1C61E7] flex items-center justify-center active:scale-90"
                        >
                            <Phone class="w-4 h-4" />
                        </a>
                        <a
                            v-if="order.customer_phone && order.customer_phone !== 'N/A'"
                            :href="whatsappHref(order.customer_phone, `مرحباً ${order.customer_name}، بخصوص طلبك ${order.order_number}`)"
                            target="_blank"
                            rel="noopener"
                            class="w-9 h-9 rounded-xl bg-[#25D366]/15 text-[#1DA851] flex items-center justify-center active:scale-90"
                        >
                            <MessageCircle class="w-4 h-4" />
                        </a>
                        <button
                            type="button"
                            @click="openSheet(order)"
                            class="w-9 h-9 rounded-xl bg-[#0D0F13] text-white flex items-center justify-center"
                        >
                            <ChevronRight class="w-4 h-4 rtl:rotate-180" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Native Order Bottom Sheet -->
        <div
            v-if="activeOrder"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-end"
            @click.self="activeOrder = null"
        >
            <div class="w-full max-h-[90vh] overflow-y-auto bg-white rounded-t-[30px] p-5 pb-8 space-y-4 shadow-2xl">
                <div class="w-12 h-1.5 rounded-full bg-slate-200 mx-auto" />

                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-extrabold text-xl text-[#0D0F13]">{{ activeOrder.order_number }}</h3>
                        <div class="text-[11px] text-slate-400">{{ new Date(activeOrder.created_at).toLocaleString() }}</div>
                    </div>
                    <button type="button" @click="activeOrder = null" class="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Customer Contact Strip -->
                <div class="p-3.5 rounded-2xl bg-[#F6F7F9] space-y-2 text-xs">
                    <div class="font-extrabold text-sm text-[#0D0F13]">{{ activeOrder.customer_name }}</div>
                    <div class="text-slate-600">{{ activeOrder.address }}, {{ activeOrder.city }}, {{ activeOrder.governorate }}</div>
                    <div class="flex gap-2 pt-1">
                        <a
                            :href="`tel:${activeOrder.customer_phone}`"
                            class="flex-1 h-10 rounded-xl bg-white border border-slate-200 font-bold flex items-center justify-center gap-1.5 text-[#0D0F13]"
                        >
                            <Phone class="w-4 h-4 text-[#1C61E7]" />
                            <span dir="ltr">{{ activeOrder.customer_phone }}</span>
                        </a>
                        <a
                            :href="whatsappHref(activeOrder.customer_phone, `Hello ${activeOrder.customer_name}, update on order ${activeOrder.order_number}`)"
                            target="_blank"
                            rel="noopener"
                            class="flex-1 h-10 rounded-xl bg-[#25D366] text-white font-bold flex items-center justify-center gap-1.5"
                        >
                            <MessageCircle class="w-4 h-4" />
                            <span>WhatsApp</span>
                        </a>
                    </div>
                </div>

                <!-- Payment Proof in Mobile Sheet -->
                <div
                    v-if="activeOrder.payment_proof_image || ['instapay', 'vodafone_cash'].includes(activeOrder.payment_method)"
                    class="p-3.5 rounded-2xl bg-purple-50 border border-purple-200 space-y-2.5 text-xs"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold text-purple-900 flex items-center gap-1">
                            <Receipt class="w-4 h-4" />
                            <span>{{ String(activeOrder.payment_method).toUpperCase() }}</span>
                        </span>
                        <span class="px-2 py-0.5 rounded-full bg-white text-[10px] font-extrabold uppercase text-purple-800">
                            {{ activeOrder.payment_status || 'pending' }}
                        </span>
                    </div>
                    <div v-if="activeOrder.payment_reference" class="text-[11px] text-slate-700 font-bold" dir="ltr">
                        Ref: {{ activeOrder.payment_reference }}
                    </div>
                    <a
                        v-if="activeOrder.payment_proof_image"
                        :href="activeOrder.payment_proof_image"
                        target="_blank"
                        rel="noopener"
                        class="block rounded-xl bg-white p-1.5 border border-purple-200"
                    >
                        <img :src="activeOrder.payment_proof_image" alt="Receipt" class="w-full max-h-48 object-contain rounded-lg" />
                    </a>
                    <div v-if="can('orders.manage')" class="grid grid-cols-2 gap-2">
                        <button type="button" @click="verifyPayment('verified')" class="h-9 rounded-xl bg-emerald-600 text-white font-bold flex items-center justify-center gap-1">
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>{{ t('اعتماد', 'Verify') }}</span>
                        </button>
                        <button type="button" @click="verifyPayment('rejected')" class="h-9 rounded-xl bg-rose-600 text-white font-bold flex items-center justify-center gap-1">
                            <XCircle class="w-3.5 h-3.5" />
                            <span>{{ t('رفض', 'Reject') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Items -->
                <div class="space-y-1.5">
                    <div class="text-[11px] font-extrabold text-slate-500 uppercase">{{ t('المنتجات', 'Items') }}</div>
                    <div v-for="it in activeOrder.items" :key="it.id" class="p-2.5 rounded-xl bg-[#F8F9FB] flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img :src="it.product_image || '/images/brand/logo.png'" class="w-10 h-10 rounded-lg bg-white border border-slate-100 object-contain p-0.5 shrink-0" />
                            <div class="min-w-0">
                                <div class="font-bold text-[#0D0F13] truncate">{{ it.product_name }}</div>
                                <div v-if="it.selected_options?.length" class="flex flex-wrap gap-1 mt-0.5">
                                    <span v-for="(opt, oi) in it.selected_options" :key="oi" class="px-1.5 py-0.2 rounded bg-[#E1EBFF] text-[#1C61E7] text-[9px] font-bold">
                                        {{ opt.name }}: {{ opt.value }}
                                    </span>
                                </div>
                                <div class="text-[10px] text-slate-400">{{ it.quantity }} × {{ formatPrice(it.unit_price) }}</div>
                            </div>
                        </div>
                        <span class="font-extrabold tabular-nums shrink-0">{{ formatPrice(it.line_total) }}</span>
                    </div>
                    <div class="flex justify-between items-center pt-2 px-1 text-sm font-extrabold">
                        <span>{{ t('الإجمالي', 'Total') }}</span>
                        <span class="text-[#FE831C] tabular-nums">{{ formatPrice(activeOrder.total) }}</span>
                    </div>
                </div>

                <!-- Touch Status Pills -->
                <div v-if="canAny(['orders.update_status', 'orders.manage'])" class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="text-[11px] font-extrabold text-slate-500 uppercase">{{ t('تغيير الحالة', 'Update Status') }}</div>
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="st in ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled']"
                            :key="st"
                            type="button"
                            @click="quickSetStatus(st)"
                            class="h-10 rounded-xl text-xs font-extrabold uppercase border transition-all"
                            :class="editStatus === st ? 'bg-[#0D0F13] text-[#FE831C] border-[#0D0F13]' : 'bg-white border-slate-200 text-slate-600'"
                        >
                            {{ st }}
                        </button>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="relative">
                            <Truck class="w-4 h-4 text-[#1C61E7] absolute start-3 top-1/2 -translate-y-1/2" />
                            <input
                                v-model="editTracking"
                                :placeholder="t('رقم بوليصة الشحن...', 'Tracking number...')"
                                class="w-full h-11 ps-10 pe-3 rounded-xl border border-slate-200"
                            />
                        </div>
                        <textarea
                            v-if="can('orders.manage')"
                            v-model="editNotes"
                            rows="2"
                            :placeholder="t('ملاحظات داخلية للفريق...', 'Internal admin notes...')"
                            class="w-full p-3 rounded-xl border border-slate-200"
                        />
                    </div>

                    <div class="flex gap-2">
                        <button
                            type="button"
                            :disabled="saving"
                            @click="saveSheet"
                            class="flex-1 h-12 rounded-2xl bg-[#FE831C] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2"
                        >
                            <Save class="w-4 h-4" />
                            <span>{{ t('حفظ التحديثات', 'Save Updates') }}</span>
                        </button>
                        <button
                            v-if="can('orders.manage')"
                            type="button"
                            @click="removeOrder"
                            class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center"
                        >
                            <Trash2 class="w-5 h-5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
