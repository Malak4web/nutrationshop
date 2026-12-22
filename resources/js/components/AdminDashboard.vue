<script setup>
import { ref, onMounted } from 'vue';
import {
    TrendingUp,
    ShoppingBag,
    Clock,
    Package,
    AlertTriangle,
    Users,
    Save,
    RefreshCw,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { formatPrice, notify, bootstrap } = useStore();

const loading = ref(true);
const tab = ref('orders'); // 'orders' | 'inventory'
const kpis = ref({});
const orders = ref([]);
const products = ref([]);
const savingId = ref(null);

const loadAdmin = async () => {
    loading.value = true;
    try {
        const res = await fetch('/api/admin/overview');
        const data = await res.json();
        kpis.value = data.kpis || {};
        orders.value = data.orders || [];
        products.value = data.products || [];
    } finally {
        loading.value = false;
    }
};

const updateOrderStatus = async (order, status) => {
    try {
        const res = await fetch(`/api/admin/orders/${order.id}/status`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ status }),
        });
        if (res.ok) {
            order.status = status;
            notify(`Order ${order.order_number} marked as ${status}`);
            loadAdmin();
        }
    } catch {
        notify('Failed to update order status', 'error');
    }
};

const saveProduct = async (product) => {
    savingId.value = product.id;
    try {
        const res = await fetch(`/api/admin/products/${product.id}`, {
            method: 'PATCH',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                price: Number(product.price),
                stock: Number(product.stock),
                is_featured: Boolean(product.is_featured),
            }),
        });
        if (res.ok) {
            notify(`Updated ${product.name} in MySQL!`);
            bootstrap();
        }
    } finally {
        savingId.value = null;
    }
};

onMounted(loadAdmin);
</script>

<template>
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-[#0D0F13] uppercase">
                    Laravel + MySQL Command Center
                </h1>
                <p class="text-sm text-[#5C6370]">
                    Live orders, instant price edits, and inventory control synced directly to MySQL.
                </p>
            </div>
            <button
                type="button"
                @click="loadAdmin"
                class="h-10 px-4 rounded-xl bg-white border border-slate-200 hover:border-[#FE831C] text-xs font-bold flex items-center gap-2 cursor-pointer self-start"
            >
                <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }" />
                <span>Refresh Live Data</span>
            </button>
        </div>

        <!-- KPI Cards -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5 mb-8">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">Revenue</span>
                    <TrendingUp class="w-4 h-4 text-[#FE831C]" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ formatPrice(kpis.total_revenue) }}
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">Orders</span>
                    <ShoppingBag class="w-4 h-4 text-[#1C61E7]" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ kpis.total_orders || 0 }}
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">Pending</span>
                    <Clock class="w-4 h-4 text-amber-500" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ kpis.pending_orders || 0 }}
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">Catalog</span>
                    <Package class="w-4 h-4 text-emerald-600" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ kpis.total_products || 0 }}
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">Low Stock</span>
                    <AlertTriangle class="w-4 h-4 text-rose-500" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ kpis.low_stock_products || 0 }}
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="flex items-center justify-between text-slate-400 mb-2">
                    <span class="text-[11px] font-bold uppercase">VIP Club</span>
                    <Users class="w-4 h-4 text-[#1C61E7]" />
                </div>
                <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                    {{ kpis.subscribers_count || 0 }}
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex gap-2 mb-5">
            <button
                type="button"
                @click="tab = 'orders'"
                class="px-5 py-2.5 rounded-xl text-xs font-bold cursor-pointer transition-all"
                :class="tab === 'orders' ? 'bg-[#0D0F13] text-white' : 'bg-white border border-slate-200 text-slate-700'"
            >
                Live Orders ({{ orders.length }})
            </button>
            <button
                type="button"
                @click="tab = 'inventory'"
                class="px-5 py-2.5 rounded-xl text-xs font-bold cursor-pointer transition-all"
                :class="tab === 'inventory' ? 'bg-[#0D0F13] text-white' : 'bg-white border border-slate-200 text-slate-700'"
            >
                Inventory & Pricing ({{ products.length }})
            </button>
        </div>

        <!-- Orders Table -->
        <div v-if="tab === 'orders'" class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                    <tr>
                        <th class="p-3.5 text-start">Order #</th>
                        <th class="p-3.5 text-start">Customer</th>
                        <th class="p-3.5 text-start">Location</th>
                        <th class="p-3.5 text-start">Items</th>
                        <th class="p-3.5 text-start">Total</th>
                        <th class="p-3.5 text-start">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="order in orders" :key="order.id" class="hover:bg-[#F6F7F9]/60">
                        <td class="p-3.5 font-extrabold text-[#0D0F13] tabular-nums">{{ order.order_number }}</td>
                        <td class="p-3.5">
                            <div class="font-bold text-[#181A20]">{{ order.customer_name }}</div>
                            <div class="text-slate-500 tabular-nums">{{ order.customer_phone }}</div>
                        </td>
                        <td class="p-3.5">{{ order.city }}, {{ order.governorate }}</td>
                        <td class="p-3.5">{{ order.items?.length || 0 }} items</td>
                        <td class="p-3.5 font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(order.total) }}</td>
                        <td class="p-3.5">
                            <select
                                :value="order.status"
                                @change="updateOrderStatus(order, $event.target.value)"
                                class="h-8 px-2.5 rounded-lg border border-slate-200 bg-white font-bold text-xs cursor-pointer"
                            >
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="shipped">Shipped</option>
                                <option value="delivered">Delivered</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Inventory Table -->
        <div v-else class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                    <tr>
                        <th class="p-3.5 text-start">Product</th>
                        <th class="p-3.5 text-start">Category</th>
                        <th class="p-3.5 text-start">Price (EGP)</th>
                        <th class="p-3.5 text-start">Stock</th>
                        <th class="p-3.5 text-start">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="prod in products" :key="prod.id" class="hover:bg-[#F6F7F9]/60">
                        <td class="p-3.5 flex items-center gap-3">
                            <img :src="prod.display_image" class="w-9 h-9 rounded-lg bg-white border border-slate-100 object-contain p-0.5 shrink-0" />
                            <div>
                                <div class="font-bold text-[#181A20]">{{ prod.name }}</div>
                                <div class="text-[11px] text-slate-500">{{ prod.brand }}</div>
                            </div>
                        </td>
                        <td class="p-3.5">{{ prod.category?.name }}</td>
                        <td class="p-3.5">
                            <input
                                v-model.number="prod.price"
                                type="number"
                                class="w-24 h-8 px-2 rounded-lg border border-slate-200 font-bold tabular-nums"
                            />
                        </td>
                        <td class="p-3.5">
                            <input
                                v-model.number="prod.stock"
                                type="number"
                                class="w-18 h-8 px-2 rounded-lg border border-slate-200 font-bold tabular-nums"
                            />
                        </td>
                        <td class="p-3.5">
                            <button
                                type="button"
                                :disabled="savingId === prod.id"
                                @click="saveProduct(prod)"
                                class="h-8 px-3 rounded-lg bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-bold flex items-center gap-1 cursor-pointer"
                            >
                                <Save class="w-3.5 h-3.5" />
                                <span>Save</span>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
