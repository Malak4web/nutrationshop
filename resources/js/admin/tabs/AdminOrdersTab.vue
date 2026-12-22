<script setup>
import { ref, computed } from 'vue';
import {
    Search,
    Download,
    Eye,
    Phone,
    MessageCircle,
    Truck,
    Trash2,
    Printer,
    X,
    Save,
    MapPin,
    Gift,
    Receipt,
    CheckCircle2,
    XCircle,
} from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const {
    adminState,
    formatPrice,
    t,
    can,
    canAny,
    updateOrderStatus,
    updateOrderDetails,
    deleteOrder,
    exportCsv,
    whatsappHref,
} = useAdminStore();

const search = ref('');
const statusFilter = ref('all');
const selectedOrder = ref(null);
const editTracking = ref('');
const editAdminNotes = ref('');
const editStatus = ref('pending');
const saving = ref(false);

const statuses = computed(() => [
    { key: 'all', label: t('الكل', 'All') },
    { key: 'pending', label: t('قيد الانتظار', 'Pending') },
    { key: 'confirmed', label: t('مؤكد', 'Confirmed') },
    { key: 'shipped', label: t('تم الشحن', 'Shipped') },
    { key: 'delivered', label: t('تم التوصيل', 'Delivered') },
    { key: 'cancelled', label: t('ملغي', 'Cancelled') },
]);

const statusBadgeClass = (status) => {
    switch (status) {
        case 'delivered': return 'bg-emerald-100 text-emerald-700';
        case 'confirmed': return 'bg-blue-100 text-blue-700';
        case 'shipped': return 'bg-indigo-100 text-indigo-700';
        case 'cancelled': return 'bg-rose-100 text-rose-700';
        default: return 'bg-amber-100 text-amber-800';
    }
};

const filteredOrders = computed(() => {
    const q = search.value.trim().toLowerCase();
    return (adminState.orders || []).filter((o) => {
        if (statusFilter.value !== 'all' && o.status !== statusFilter.value) return false;
        if (!q) return true;
        return (
            String(o.order_number || '').toLowerCase().includes(q) ||
            String(o.customer_name || '').toLowerCase().includes(q) ||
            String(o.customer_phone || '').toLowerCase().includes(q) ||
            String(o.governorate || '').toLowerCase().includes(q) ||
            String(o.tracking_number || '').toLowerCase().includes(q)
        );
    });
});

const openOrder = (order) => {
    selectedOrder.value = order;
    editStatus.value = order.status;
    editTracking.value = order.tracking_number || '';
    editAdminNotes.value = order.admin_notes || '';
};

const saveOrderDetail = async () => {
    if (!selectedOrder.value) return;
    saving.value = true;
    const updated = await updateOrderDetails(selectedOrder.value.id, {
        status: editStatus.value,
        tracking_number: editTracking.value || null,
        admin_notes: editAdminNotes.value || null,
    });
    saving.value = false;
    if (updated) {
        selectedOrder.value = updated;
    }
};

const setPaymentStatus = async (paymentStatus) => {
    if (!selectedOrder.value) return;
    saving.value = true;
    const updated = await updateOrderDetails(selectedOrder.value.id, { payment_status: paymentStatus });
    saving.value = false;
    if (updated) selectedOrder.value = updated;
};

const handleDelete = async (order) => {
    if (!confirm(t(`هل أنت متأكد من حذف الطلب ${order.order_number}؟`, `Delete order ${order.order_number}?`))) return;
    const ok = await deleteOrder(order);
    if (ok && selectedOrder.value?.id === order.id) {
        selectedOrder.value = null;
    }
};

const printInvoice = () => {
    if (!selectedOrder.value) return;
    const o = selectedOrder.value;
    const win = window.open('', '_blank', 'width=800,height=900');
    if (!win) return;
    const rows = (o.items || [])
        .map(
            (it) =>
                `<tr><td style="padding:8px;border-bottom:1px solid #eee">${it.product_name}</td><td style="padding:8px;border-bottom:1px solid #eee;text-align:center">${it.quantity}</td><td style="padding:8px;border-bottom:1px solid #eee;text-align:right">${it.unit_price} EGP</td><td style="padding:8px;border-bottom:1px solid #eee;text-align:right;font-weight:bold">${it.line_total} EGP</td></tr>`
        )
        .join('');
    win.document.write(`<!doctype html><html><head><title>Invoice ${o.order_number}</title></head><body style="font-family:Arial,sans-serif;padding:32px;color:#0D0F13">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #0D0F13;padding-bottom:16px">
            <div><h1 style="margin:0">NUTRITION SHOP</h1><div style="font-size:12px;color:#555">Original Supplements Egypt · +20 122 828 8658</div></div>
            <div style="text-align:right"><div style="font-size:20px;font-weight:bold">${o.order_number}</div><div style="font-size:12px;color:#555">${new Date(o.created_at).toLocaleString()}</div></div>
        </div>
        <div style="margin:20px 0;padding:14px;background:#f7f8fa;border-radius:10px;font-size:13px">
            <strong>Customer:</strong> ${o.customer_name} (${o.customer_phone})<br/>
            <strong>Address:</strong> ${o.address}, ${o.city || ''}, ${o.governorate}<br/>
            <strong>Payment:</strong> ${String(o.payment_method || 'cod').toUpperCase()} · <strong>Status:</strong> ${String(o.status || '').toUpperCase()}
            ${o.tracking_number ? `<br/><strong>Tracking #:</strong> ${o.tracking_number}` : ''}
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead><tr style="background:#0D0F13;color:#fff"><th style="padding:8px;text-align:left">Product</th><th style="padding:8px">Qty</th><th style="padding:8px;text-align:right">Unit</th><th style="padding:8px;text-align:right">Total</th></tr></thead>
            <tbody>${rows}</tbody>
        </table>
        <div style="margin-top:20px;text-align:right;font-size:14px">
            <div>Subtotal: <strong>${o.subtotal} EGP</strong></div>
            ${o.discount_amount > 0 ? `<div>Discount (${o.coupon_code || ''}): <strong>-${o.discount_amount} EGP</strong></div>` : ''}
            <div>Shipping: <strong>${o.shipping_fee > 0 ? o.shipping_fee + ' EGP' : 'FREE'}</strong></div>
            <div style="font-size:20px;margin-top:8px;color:#FE831C">Grand Total: <strong>${o.total} EGP</strong></div>
        </div>
        <script>window.print();<\/script>
    </body></html>`);
    win.document.close();
};

const exportOrdersCsv = () => {
    exportCsv(
        `orders-${new Date().toISOString().slice(0, 10)}.csv`,
        ['Order #', 'Date', 'Customer', 'Phone', 'Governorate', 'Address', 'Payment', 'Status', 'Tracking', 'Subtotal', 'Discount', 'Shipping', 'Total'],
        filteredOrders.value.map((o) => [
            o.order_number,
            new Date(o.created_at).toLocaleString(),
            o.customer_name,
            o.customer_phone,
            o.governorate,
            o.address,
            o.payment_method,
            o.status,
            o.tracking_number || '',
            o.subtotal,
            o.discount_amount,
            o.shipping_fee,
            o.total,
        ])
    );
};
</script>

<template>
    <div class="space-y-4">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-for="s in statuses"
                    :key="s.key"
                    type="button"
                    @click="statusFilter = s.key"
                    class="h-8 px-3 rounded-xl text-xs font-bold cursor-pointer transition-colors"
                    :class="statusFilter === s.key ? 'bg-[#0D0F13] text-[#FE831C]' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-400'"
                >
                    {{ s.label }}
                </button>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative w-64">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="search"
                        type="text"
                        :placeholder="t('بحث برقم الطلب، العميل، الهاتف...', 'Search order #, name, phone...')"
                        class="w-full h-9 ps-9 pe-3 rounded-xl bg-white border border-slate-200 text-xs focus:outline-none focus:border-[#FE831C]"
                    />
                </div>
                <button
                    type="button"
                    @click="exportOrdersCsv"
                    class="h-9 px-3 rounded-xl bg-white border border-slate-200 hover:border-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
                >
                    <Download class="w-3.5 h-3.5 text-[#1C61E7]" />
                    <span>CSV</span>
                </button>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                    <tr>
                        <th class="p-3.5 text-start">{{ t('رقم الطلب', 'Order #') }}</th>
                        <th class="p-3.5 text-start">{{ t('العميل', 'Customer') }}</th>
                        <th class="p-3.5 text-start">{{ t('العنوان', 'Destination') }}</th>
                        <th class="p-3.5 text-start">{{ t('المنتجات', 'Items') }}</th>
                        <th class="p-3.5 text-start">{{ t('الإجمالي', 'Total') }}</th>
                        <th class="p-3.5 text-start">{{ t('الحالة', 'Status') }}</th>
                        <th class="p-3.5 text-start">{{ t('إجراءات', 'Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-if="!filteredOrders.length">
                        <td colspan="7" class="p-8 text-center text-slate-400">{{ t('لا توجد طلبات مطابقة.', 'No matching orders found.') }}</td>
                    </tr>
                    <tr v-for="order in filteredOrders" :key="order.id" class="hover:bg-[#F6F7F9]/60">
                        <td class="p-3.5">
                            <div class="font-extrabold text-[#0D0F13] tabular-nums">{{ order.order_number }}</div>
                            <div class="text-[10px] text-slate-400 tabular-nums">{{ new Date(order.created_at).toLocaleDateString() }}</div>
                        </td>
                        <td class="p-3.5">
                            <div class="font-bold text-[#0D0F13]">{{ order.customer_name }}</div>
                            <div class="text-slate-500 tabular-nums" dir="ltr">{{ order.customer_phone }}</div>
                        </td>
                        <td class="p-3.5">
                            <div class="font-semibold">{{ order.governorate }}</div>
                            <div class="text-[10px] text-slate-400 truncate max-w-[160px]">{{ order.city }}</div>
                        </td>
                        <td class="p-3.5">
                            <div v-for="it in (order.items || []).slice(0, 2)" :key="it.id" class="text-[11px] truncate max-w-[200px]">
                                {{ it.quantity }}× {{ it.product_name }}
                            </div>
                            <div v-if="(order.items || []).length > 2" class="text-[10px] text-[#1C61E7] font-bold">
                                +{{ order.items.length - 2 }} {{ t('أخرى', 'more') }}
                            </div>
                        </td>
                        <td class="p-3.5">
                            <div class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</div>
                            <div class="flex items-center gap-1 mt-0.5">
                                <span class="text-[10px] text-slate-500 uppercase font-bold">{{ order.payment_method }}</span>
                                <span
                                    v-if="order.payment_proof_image"
                                    class="px-1.5 py-0.2 rounded text-[9px] font-extrabold"
                                    :class="
                                        order.payment_status === 'verified'
                                            ? 'bg-emerald-100 text-emerald-700'
                                            : order.payment_status === 'rejected'
                                                ? 'bg-rose-100 text-rose-700'
                                                : 'bg-purple-100 text-purple-700'
                                    "
                                >
                                    {{ order.payment_status === 'verified' ? t('مؤكد', 'Paid') : order.payment_status === 'rejected' ? t('مرفوض', 'Rejected') : t('إيصال', 'Proof') }}
                                </span>
                            </div>
                        </td>
                        <td class="p-3.5">
                            <select
                                v-if="canAny(['orders.update_status', 'orders.manage'])"
                                :value="order.status"
                                @change="updateOrderStatus(order, $event.target.value)"
                                class="h-8 px-2 rounded-lg border border-slate-200 font-bold text-xs cursor-pointer"
                                :class="statusBadgeClass(order.status)"
                            >
                                <option value="pending">{{ t('قيد الانتظار', 'Pending') }}</option>
                                <option value="confirmed">{{ t('مؤكد', 'Confirmed') }}</option>
                                <option value="shipped">{{ t('تم الشحن', 'Shipped') }}</option>
                                <option value="delivered">{{ t('تم التوصيل', 'Delivered') }}</option>
                                <option value="cancelled">{{ t('ملغي', 'Cancelled') }}</option>
                            </select>
                            <span v-else class="px-2.5 py-1 rounded-lg font-bold text-[11px]" :class="statusBadgeClass(order.status)">
                                {{ order.status }}
                            </span>
                        </td>
                        <td class="p-3.5">
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="openOrder(order)"
                                    class="h-8 px-2.5 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold flex items-center gap-1 cursor-pointer transition-colors"
                                >
                                    <Eye class="w-3.5 h-3.5" />
                                    <span>{{ t('تفاصيل', 'Details') }}</span>
                                </button>
                                <a
                                    v-if="order.customer_phone && order.customer_phone !== 'N/A'"
                                    :href="whatsappHref(order.customer_phone, `Hello ${order.customer_name}, regarding your Nutrition Shop order ${order.order_number}`)"
                                    target="_blank"
                                    rel="noopener"
                                    class="h-8 w-8 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white flex items-center justify-center transition-colors"
                                    title="WhatsApp"
                                >
                                    <MessageCircle class="w-3.5 h-3.5" />
                                </a>
                                <button
                                    v-if="can('orders.manage')"
                                    type="button"
                                    @click="handleDelete(order)"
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

        <!-- Order Detail & Invoice Modal -->
        <div
            v-if="selectedOrder"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="selectedOrder = null"
        >
            <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto bg-white rounded-3xl p-6 space-y-5 shadow-2xl">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-display font-extrabold text-2xl text-[#0D0F13]">{{ selectedOrder.order_number }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase" :class="statusBadgeClass(selectedOrder.status)">
                                {{ selectedOrder.status }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-400 mt-0.5">{{ new Date(selectedOrder.created_at).toLocaleString() }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="printInvoice"
                            class="h-9 px-3 rounded-xl bg-[#F3F5F8] hover:bg-[#0D0F13] hover:text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer transition-colors"
                        >
                            <Printer class="w-4 h-4" />
                            <span>{{ t('طباعة الفاتورة', 'Print Invoice') }}</span>
                        </button>
                        <button type="button" @click="selectedOrder = null" class="p-2 rounded-xl bg-slate-100 cursor-pointer">
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Customer & Shipping Card -->
                <div class="grid sm:grid-cols-2 gap-3 bg-[#F8F9FB] rounded-2xl p-4 text-xs">
                    <div class="space-y-1.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('بيانات العميل', 'Customer') }}</div>
                        <div class="font-extrabold text-sm text-[#0D0F13]">{{ selectedOrder.customer_name }}</div>
                        <div class="flex items-center gap-2 pt-1">
                            <a
                                :href="`tel:${selectedOrder.customer_phone}`"
                                class="h-8 px-2.5 rounded-lg bg-white border border-slate-200 font-bold flex items-center gap-1 text-[#0D0F13]"
                            >
                                <Phone class="w-3.5 h-3.5 text-[#1C61E7]" />
                                <span dir="ltr">{{ selectedOrder.customer_phone }}</span>
                            </a>
                            <a
                                :href="whatsappHref(selectedOrder.customer_phone, `Hello ${selectedOrder.customer_name}, update on order ${selectedOrder.order_number}`)"
                                target="_blank"
                                rel="noopener"
                                class="h-8 px-2.5 rounded-lg bg-[#25D366] text-white font-bold flex items-center gap-1"
                            >
                                <MessageCircle class="w-3.5 h-3.5" />
                                <span>WhatsApp</span>
                            </a>
                        </div>
                    </div>
                    <div class="space-y-1">
                        <div class="text-[10px] font-bold uppercase text-slate-400">{{ t('عنوان الشحن', 'Shipping Address') }}</div>
                        <div class="font-bold text-[#0D0F13] flex items-start gap-1.5">
                            <MapPin class="w-3.5 h-3.5 text-[#FE831C] shrink-0 mt-0.5" />
                            <span>{{ selectedOrder.address }}, {{ selectedOrder.city }}, {{ selectedOrder.governorate }}</span>
                        </div>
                        <div v-if="selectedOrder.notes" class="text-[11px] text-amber-700 bg-amber-50 p-2 rounded-lg mt-1">
                            <strong>{{ t('ملاحظة العميل:', 'Customer Note:') }}</strong> {{ selectedOrder.notes }}
                        </div>
                    </div>
                </div>

                <!-- Payment Proof & Transfer Verification Card -->
                <div
                    v-if="selectedOrder.payment_proof_image || ['instapay', 'vodafone_cash'].includes(selectedOrder.payment_method)"
                    class="rounded-2xl border border-purple-200 bg-purple-50/50 p-4 space-y-3 text-xs"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-extrabold text-purple-900 flex items-center gap-1.5">
                            <Receipt class="w-4 h-4" />
                            <span>{{ t('إيصال التحويل الإلكتروني', 'Online Transfer Payment Proof') }} ({{ String(selectedOrder.payment_method).toUpperCase() }})</span>
                        </div>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase"
                            :class="
                                selectedOrder.payment_status === 'verified'
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : selectedOrder.payment_status === 'rejected'
                                        ? 'bg-rose-100 text-rose-700'
                                        : 'bg-amber-100 text-amber-800'
                            "
                        >
                            {{ selectedOrder.payment_status || 'pending' }}
                        </span>
                    </div>

                    <div v-if="selectedOrder.payment_reference" class="text-slate-700">
                        <strong>{{ t('رقم المحفظة / المرجع:', 'Sender / Reference:') }}</strong>
                        <span dir="ltr" class="ms-1 font-bold">{{ selectedOrder.payment_reference }}</span>
                    </div>

                    <a
                        v-if="selectedOrder.payment_proof_image"
                        :href="selectedOrder.payment_proof_image"
                        target="_blank"
                        rel="noopener"
                        class="block rounded-xl overflow-hidden border border-purple-200 bg-white p-2 max-w-xs hover:border-[#FE831C] transition-colors"
                    >
                        <img :src="selectedOrder.payment_proof_image" alt="Payment Proof" class="w-full max-h-60 object-contain rounded-lg" />
                        <div class="text-center text-[10px] font-bold text-[#1C61E7] mt-1.5">
                            {{ t('اضغط لفتح الإيصال بالحجم الكامل ↗', 'Click to view full receipt ↗') }}
                        </div>
                    </a>
                    <div v-else class="text-[11px] text-amber-700 font-bold">
                        {{ t('لم يقم العميل برفع صورة إيصال بعد.', 'No transfer receipt uploaded yet.') }}
                    </div>

                    <div v-if="can('orders.manage')" class="flex flex-wrap gap-2 pt-1">
                        <button
                            type="button"
                            @click="setPaymentStatus('verified')"
                            class="h-8 px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold flex items-center gap-1 cursor-pointer"
                        >
                            <CheckCircle2 class="w-3.5 h-3.5" />
                            <span>{{ t('اعتماد التحويل', 'Verify Payment') }}</span>
                        </button>
                        <button
                            type="button"
                            @click="setPaymentStatus('rejected')"
                            class="h-8 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold flex items-center gap-1 cursor-pointer"
                        >
                            <XCircle class="w-3.5 h-3.5" />
                            <span>{{ t('رفض الإيصال', 'Reject Proof') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Items -->
                <div class="space-y-2">
                    <div class="text-xs font-extrabold uppercase text-slate-500">{{ t('المنتجات المطلوبة', 'Order Items') }}</div>
                    <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden">
                        <div v-for="item in selectedOrder.items" :key="item.id" class="p-3 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <img :src="item.product_image || '/images/brand/logo.png'" class="w-10 h-10 rounded-lg border border-slate-100 object-contain p-0.5 shrink-0" />
                                <div class="min-w-0">
                                    <div class="font-bold text-[#0D0F13] truncate">{{ item.product_name }}</div>
                                    <div v-if="item.selected_options?.length" class="flex flex-wrap gap-1 mt-0.5">
                                        <span
                                            v-for="(opt, oi) in item.selected_options"
                                            :key="oi"
                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[#E1EBFF] text-[#1C61E7] text-[10px] font-bold"
                                        >
                                            <span v-if="opt.color" class="w-2.5 h-2.5 rounded-full border border-black/20" :style="{ backgroundColor: opt.color }" />
                                            <span>{{ opt.name }}: {{ opt.value }}</span>
                                        </span>
                                    </div>
                                    <div class="text-slate-400 tabular-nums">{{ item.quantity }} × {{ formatPrice(item.unit_price) }}</div>
                                </div>
                            </div>
                            <div class="font-extrabold text-[#0D0F13] tabular-nums shrink-0">{{ formatPrice(item.line_total) }}</div>
                        </div>
                    </div>
                    <div class="bg-[#F8F9FB] rounded-2xl p-3.5 space-y-1 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">{{ t('المجموع الفرعي', 'Subtotal') }}</span>
                            <span class="font-bold tabular-nums">{{ formatPrice(selectedOrder.subtotal) }}</span>
                        </div>
                        <div v-if="selectedOrder.discount_amount > 0" class="flex justify-between text-emerald-600">
                            <span>{{ t('الخصم', 'Discount') }} ({{ selectedOrder.coupon_code || 'PROMO' }})</span>
                            <span class="font-bold tabular-nums">-{{ formatPrice(selectedOrder.discount_amount) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">{{ t('الشحن', 'Shipping') }}</span>
                            <span class="font-bold tabular-nums">{{ selectedOrder.shipping_fee > 0 ? formatPrice(selectedOrder.shipping_fee) : t('مجاني', 'FREE') }}</span>
                        </div>
                        <div v-if="selectedOrder.free_shaker_included" class="flex items-center gap-1.5 text-[#1C61E7] font-bold pt-1">
                            <Gift class="w-3.5 h-3.5" />
                            <span>{{ t('شامل شيكر مجاني هدية', 'Includes Free Bonus Shaker') }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-extrabold">
                            <span>{{ t('الإجمالي النهائي', 'Grand Total') }}</span>
                            <span class="text-[#FE831C] tabular-nums">{{ formatPrice(selectedOrder.total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Status, Tracking & Admin Notes -->
                <form v-if="can('orders.manage')" @submit.prevent="saveOrderDetail" class="space-y-3 border-t border-slate-100 pt-4">
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">{{ t('حالة الطلب', 'Order Status') }}</label>
                            <select v-model="editStatus" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs font-bold bg-white">
                                <option value="pending">{{ t('قيد الانتظار', 'Pending') }}</option>
                                <option value="confirmed">{{ t('مؤكد', 'Confirmed') }}</option>
                                <option value="shipped">{{ t('تم الشحن', 'Shipped') }}</option>
                                <option value="delivered">{{ t('تم التوصيل', 'Delivered') }}</option>
                                <option value="cancelled">{{ t('ملغي', 'Cancelled') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1">
                                <Truck class="w-3.5 h-3.5 text-[#1C61E7]" />
                                <span>{{ t('رقم بوليصة الشحن', 'Tracking Number') }}</span>
                            </label>
                            <input
                                v-model="editTracking"
                                :placeholder="t('مثال: BOSTA-882910', 'e.g. BOSTA-882910')"
                                class="w-full h-10 px-3 rounded-xl border border-slate-200 text-xs"
                            />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">{{ t('ملاحظات داخلية للفريق', 'Internal Admin Notes') }}</label>
                        <textarea
                            v-model="editAdminNotes"
                            rows="2"
                            :placeholder="t('ملاحظات خاصة بفريق التجهيز والشحن...', 'Internal fulfillment notes...')"
                            class="w-full p-3 rounded-xl border border-slate-200 text-xs"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="h-10 px-5 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
                    >
                        <Save class="w-4 h-4" />
                        <span>{{ t('حفظ التحديثات', 'Save Order Updates') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
