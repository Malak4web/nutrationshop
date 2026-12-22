<script setup>
import { ref, computed, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import {
    TrendingUp,
    ShoppingBag,
    Clock,
    Package,
    AlertTriangle,
    Users,
    UserCheck,
    Save,
    RefreshCw,
    Plus,
    Trash2,
    Tag,
    LogOut,
    Lock,
    ExternalLink,
    X,
    Search,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, formatPrice, notify, bootstrap } = useStore();

const isAuthed = ref(Boolean(localStorage.getItem('ns_admin_token')));
const email = ref('admin@nutritionshop4me.com');
const password = ref('Strength@2026');
const authError = ref('');
const authLoading = ref(false);

const activeSection = ref('orders'); // 'orders' | 'customers' | 'products' | 'coupons' | 'subscribers'
const loading = ref(false);
const searchTerm = ref('');
const kpis = ref({});
const orders = ref([]);
const customers = ref([]);
const products = ref([]);
const categories = ref([]);
const coupons = ref([]);
const subscribers = ref([]);

const filteredOrders = computed(() => {
    const q = searchTerm.value.trim().toLowerCase();
    if (!q) return orders.value;
    return orders.value.filter(
        (o) =>
            o.order_number.toLowerCase().includes(q) ||
            (o.customer_name && o.customer_name.toLowerCase().includes(q)) ||
            (o.customer_phone && o.customer_phone.toLowerCase().includes(q)) ||
            (o.governorate && o.governorate.toLowerCase().includes(q))
    );
});

const filteredCustomers = computed(() => {
    const q = searchTerm.value.trim().toLowerCase();
    if (!q) return customers.value;
    return customers.value.filter(
        (c) =>
            (c.name && c.name.toLowerCase().includes(q)) ||
            (c.phone && c.phone.toLowerCase().includes(q)) ||
            (c.email && c.email.toLowerCase().includes(q)) ||
            (c.governorate && c.governorate.toLowerCase().includes(q))
    );
});

const filteredProducts = computed(() => {
    const q = searchTerm.value.trim().toLowerCase();
    if (!q) return products.value;
    return products.value.filter(
        (p) =>
            p.name.toLowerCase().includes(q) ||
            (p.brand && p.brand.toLowerCase().includes(q))
    );
});
const savingId = ref(null);
const showAddProduct = ref(false);

const newProduct = ref({
    name: '',
    brand: '',
    category_id: '',
    regular_price: 1500,
    sale_price: '',
    servings: '60 Servings',
    weight: '300 g',
    stock: 20,
    short_description: '',
    primary_image: '',
});

const newCoupon = ref({
    code: '',
    title: '',
    type: 'percent',
    value: 10,
    min_order_amount: 1000,
});

const handleLogin = async () => {
    authLoading.value = true;
    authError.value = '';
    try {
        const res = await fetch('/api/admin/login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ email: email.value, password: password.value }),
        });
        const data = await res.json();
        if (!res.ok || !data.authenticated) {
            authError.value = data.message || 'Invalid credentials.';
            return;
        }
        localStorage.setItem('ns_admin_token', data.token);
        isAuthed.value = true;
        loadAdmin();
    } catch {
        authError.value = 'Network error while signing in.';
    } finally {
        authLoading.value = false;
    }
};

const logout = () => {
    localStorage.removeItem('ns_admin_token');
    isAuthed.value = false;
};

const loadAdmin = async () => {
    loading.value = true;
    try {
        const res = await fetch('/api/admin/overview');
        const data = await res.json();
        kpis.value = data.kpis || {};
        orders.value = data.orders || [];
        customers.value = data.customers || [];
        products.value = data.products || [];
        categories.value = data.categories || [];
        coupons.value = data.coupons || [];
        subscribers.value = data.subscribers || [];
        if (!newProduct.value.category_id && categories.value.length) {
            newProduct.value.category_id = categories.value[0].id;
        }
    } finally {
        loading.value = false;
    }
};

const updateOrderStatus = async (order, status) => {
    const res = await fetch(`/api/admin/orders/${order.id}/status`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ status }),
    });
    if (res.ok) {
        order.status = status;
        notify(`Order ${order.order_number} updated to ${status}`);
        loadAdmin();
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
            notify(`Saved ${product.name} in MySQL`);
            bootstrap();
        }
    } finally {
        savingId.value = null;
    }
};

const createProduct = async () => {
    const res = await fetch('/api/admin/products', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
            ...newProduct.value,
            sale_price: newProduct.value.sale_price ? Number(newProduct.value.sale_price) : null,
        }),
    });
    if (res.ok) {
        notify('New supplement added to MySQL catalog!');
        showAddProduct.value = false;
        newProduct.value.name = '';
        newProduct.value.brand = '';
        newProduct.value.short_description = '';
        await loadAdmin();
        bootstrap();
    } else {
        notify('Please check product fields.', 'error');
    }
};

const deleteProduct = async (product) => {
    if (!confirm(`Delete "${product.name}" from MySQL?`)) return;
    const res = await fetch(`/api/admin/products/${product.id}`, { method: 'DELETE' });
    if (res.ok) {
        notify(`Deleted ${product.name}`);
        await loadAdmin();
        bootstrap();
    }
};

const createCoupon = async () => {
    const res = await fetch('/api/admin/coupons', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(newCoupon.value),
    });
    if (res.ok) {
        notify(`Created promo code ${newCoupon.value.code.toUpperCase()}`);
        newCoupon.value.code = '';
        newCoupon.value.title = '';
        loadAdmin();
    } else {
        notify('Could not create promo code (may already exist).', 'error');
    }
};

const toggleCoupon = async (coupon) => {
    const res = await fetch(`/api/admin/coupons/${coupon.id}/toggle`, { method: 'PATCH' });
    if (res.ok) {
        coupon.is_active = !coupon.is_active;
        notify(`Promo ${coupon.code} ${coupon.is_active ? 'activated' : 'paused'}`);
    }
};

onMounted(() => {
    if (isAuthed.value) loadAdmin();
});
</script>

<template>
    <!-- ISOLATED ADMIN LOGIN GATE -->
    <div v-if="!isAuthed" class="min-h-screen hero-mesh flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl p-8 space-y-6">
            <div class="text-center space-y-2">
                <img :src="state.store.logo" alt="Nutrition Shop" class="h-16 mx-auto object-contain" />
                <h1 class="font-display font-extrabold text-3xl text-[#0D0F13] uppercase">
                    Admin Portal
                </h1>
                <p class="text-xs text-[#5C6370]">
                    Separate management backend for Nutrition Shop (Laravel + MySQL)
                </p>
            </div>

            <div v-if="authError" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-600">
                {{ authError }}
            </div>

            <form @submit.prevent="handleLogin" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Admin Email</label>
                    <input
                        v-model="email"
                        required
                        type="email"
                        class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                    <input
                        v-model="password"
                        required
                        type="password"
                        class="w-full h-11 px-3.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:border-[#FE831C]"
                    />
                </div>

                <button
                    type="submit"
                    :disabled="authLoading"
                    class="w-full h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 cursor-pointer transition-colors"
                >
                    <Lock class="w-4 h-4" />
                    <span>Sign In to Command Center</span>
                </button>
            </form>

            <div class="p-3 rounded-xl bg-[#F6F7F9] text-[11px] text-[#5C6370] text-center space-y-1">
                <div>Demo Admin: <strong class="text-[#0D0F13]">admin@nutritionshop4me.com</strong></div>
                <div>Password: <strong class="text-[#0D0F13]">Strength@2026</strong></div>
            </div>

            <div class="text-center">
                <RouterLink to="/" class="text-xs font-bold text-[#1C61E7] hover:underline">
                    ← Return to Public Storefront
                </RouterLink>
            </div>
        </div>
    </div>

    <!-- ISOLATED ADMIN DASHBOARD SHELL -->
    <div v-else class="min-h-screen bg-[#F6F7F9] flex flex-col lg:flex-row">
        <!-- Dark Admin Sidebar (Desktop) / Compact Sticky Top Bar + Scrollable Tabs (Mobile) -->
        <aside class="lg:w-64 bg-[#0D0F13] text-white flex flex-col justify-between p-4 lg:p-5 shrink-0 sticky top-0 z-30 lg:static">
            <div class="space-y-3 lg:space-y-6">
                <div class="flex items-center justify-between gap-3 lg:pb-4 lg:border-b border-white/10">
                    <div class="flex items-center gap-2.5">
                        <img :src="state.store.logo" class="h-9 lg:h-10 w-auto bg-white rounded-lg p-1" />
                        <div>
                            <div class="font-display font-extrabold text-base lg:text-lg leading-none">
                                NUTRITION <span class="text-[#FE831C]">ADMIN</span>
                            </div>
                            <div class="text-[10px] text-slate-400 uppercase tracking-widest mt-0.5">MySQL Backend</div>
                        </div>
                    </div>
                    <div class="flex lg:hidden items-center gap-1.5">
                        <RouterLink to="/" class="h-8 px-2.5 rounded-lg bg-white/10 text-[11px] font-bold flex items-center gap-1">
                            <ExternalLink class="w-3.5 h-3.5 text-[#FE831C]" />
                            <span>Store</span>
                        </RouterLink>
                        <button type="button" @click="logout" class="h-8 w-8 rounded-lg bg-rose-500/20 text-rose-400 flex items-center justify-center">
                            <LogOut class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <nav class="flex lg:flex-col gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                    <button
                        v-for="nav in [
                            { id: 'orders', label: `Orders (${orders.length})`, icon: ShoppingBag },
                            { id: 'customers', label: `Customers (${customers.length})`, icon: UserCheck },
                            { id: 'products', label: `Products (${products.length})`, icon: Package },
                            { id: 'coupons', label: `Promo Codes (${coupons.length})`, icon: Tag },
                            { id: 'subscribers', label: `VIP Club (${subscribers.length})`, icon: Users },
                        ]"
                        :key="nav.id"
                        type="button"
                        @click="activeSection = nav.id"
                        class="shrink-0 lg:w-full px-3 py-2 lg:px-3.5 lg:py-2.5 rounded-xl text-xs font-bold flex items-center gap-2 lg:gap-3 cursor-pointer transition-all whitespace-nowrap"
                        :class="
                            activeSection === nav.id
                                ? 'bg-[#FE831C] text-[#0D0F13]'
                                : 'bg-white/6 lg:bg-transparent text-slate-300 hover:bg-white/10 hover:text-white'
                        "
                    >
                        <component :is="nav.icon" class="w-4 h-4 shrink-0" />
                        <span>{{ nav.label }}</span>
                    </button>
                </nav>
            </div>

            <div class="hidden lg:block space-y-2 pt-6 border-t border-white/10 mt-6">
                <RouterLink
                    to="/"
                    class="w-full px-3.5 py-2.5 rounded-xl bg-white/8 hover:bg-white/15 text-xs font-bold flex items-center gap-2.5 text-slate-200 transition-colors"
                >
                    <ExternalLink class="w-4 h-4 text-[#FE831C]" />
                    <span>Open Storefront</span>
                </RouterLink>
                <button
                    type="button"
                    @click="logout"
                    class="w-full px-3.5 py-2.5 rounded-xl hover:bg-rose-500/20 text-rose-400 text-xs font-bold flex items-center gap-2.5 cursor-pointer transition-colors"
                >
                    <LogOut class="w-4 h-4" />
                    <span>Sign Out</span>
                </button>
            </div>
        </aside>

        <!-- Main Workspace -->
        <main class="flex-1 p-5 sm:p-8 overflow-x-hidden">
            <div class="max-w-6xl mx-auto space-y-6">
                <!-- Header -->
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 class="font-display font-extrabold text-3xl text-[#0D0F13] uppercase">
                            Store Operations Dashboard
                        </h1>
                        <p class="text-xs text-[#5C6370]">Direct real-time sync with MySQL database `nutritionshop4me`.</p>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            @click="showAddProduct = true"
                            class="h-10 px-4 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs flex items-center gap-1.5 cursor-pointer"
                        >
                            <Plus class="w-4 h-4" />
                            <span>Add Product</span>
                        </button>
                        <button
                            type="button"
                            @click="loadAdmin"
                            class="h-10 px-3.5 rounded-xl bg-white border border-slate-200 hover:border-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
                        >
                            <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': loading }" />
                            <span>Refresh</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Cards -->
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5">
                    <div class="bg-white rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between text-slate-400 mb-1.5">
                            <span class="text-[10px] font-bold uppercase">Revenue</span>
                            <TrendingUp class="w-4 h-4 text-[#FE831C]" />
                        </div>
                        <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">
                            {{ formatPrice(kpis.total_revenue) }}
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between text-slate-400 mb-1.5">
                            <span class="text-[10px] font-bold uppercase">Orders</span>
                            <ShoppingBag class="w-4 h-4 text-[#1C61E7]" />
                        </div>
                        <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ kpis.total_orders || 0 }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between text-slate-400 mb-1.5">
                            <span class="text-[10px] font-bold uppercase">Pending</span>
                            <Clock class="w-4 h-4 text-amber-500" />
                        </div>
                        <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ kpis.pending_orders || 0 }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between text-slate-400 mb-1.5">
                            <span class="text-[10px] font-bold uppercase">Products</span>
                            <Package class="w-4 h-4 text-emerald-600" />
                        </div>
                        <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ kpis.total_products || 0 }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between text-slate-400 mb-1.5">
                            <span class="text-[10px] font-bold uppercase">Low Stock</span>
                            <AlertTriangle class="w-4 h-4 text-rose-500" />
                        </div>
                        <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ kpis.low_stock_products || 0 }}</div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-4">
                        <div class="flex items-center justify-between text-slate-400 mb-1.5">
                            <span class="text-[10px] font-bold uppercase">Customers</span>
                            <UserCheck class="w-4 h-4 text-[#1C61E7]" />
                        </div>
                        <div class="font-display font-extrabold text-2xl text-[#0D0F13] tabular-nums">{{ kpis.total_customers || 0 }}</div>
                    </div>
                </div>

                <!-- Quick Filter Search Bar -->
                <div v-if="['orders', 'customers', 'products'].includes(activeSection)" class="relative max-w-md">
                    <Search class="w-4 h-4 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="searchTerm"
                        type="text"
                        placeholder="Search by order #, customer name, phone, or product..."
                        class="w-full h-10 ps-10 pe-4 rounded-xl bg-white border border-slate-200 text-xs font-semibold focus:outline-none focus:border-[#FE831C]"
                    />
                </div>

                <!-- ORDERS TABLE -->
                <div v-if="activeSection === 'orders'" class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
                    <table class="w-full text-start text-xs">
                        <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                            <tr>
                                <th class="p-3.5 text-start">Order #</th>
                                <th class="p-3.5 text-start">Customer</th>
                                <th class="p-3.5 text-start">Destination</th>
                                <th class="p-3.5 text-start">Items</th>
                                <th class="p-3.5 text-start">Total</th>
                                <th class="p-3.5 text-start">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="order in filteredOrders" :key="order.id" class="hover:bg-[#F6F7F9]/60">
                                <td class="p-3.5 font-extrabold text-[#0D0F13] tabular-nums">{{ order.order_number }}</td>
                                <td class="p-3.5">
                                    <div class="font-bold">{{ order.customer_name }}</div>
                                    <div class="text-slate-500 tabular-nums">{{ order.customer_phone }}</div>
                                </td>
                                <td class="p-3.5">{{ order.city }}, {{ order.governorate }}</td>
                                <td class="p-3.5">
                                    <div v-for="it in order.items" :key="it.id" class="text-[11px]">
                                        {{ it.quantity }}× {{ it.product_name }}
                                    </div>
                                </td>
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

                <!-- CUSTOMERS DIRECTORY TABLE -->
                <div v-else-if="activeSection === 'customers'" class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
                    <table class="w-full text-start text-xs">
                        <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                            <tr>
                                <th class="p-3.5 text-start">Customer</th>
                                <th class="p-3.5 text-start">Phone / Email</th>
                                <th class="p-3.5 text-start">Location</th>
                                <th class="p-3.5 text-start">Orders</th>
                                <th class="p-3.5 text-start">Lifetime Spend</th>
                                <th class="p-3.5 text-start">Last Order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="cust in filteredCustomers" :key="cust.id" class="hover:bg-[#F6F7F9]/60">
                                <td class="p-3.5">
                                    <div class="font-bold text-[#0D0F13]">{{ cust.name }}</div>
                                    <span
                                        v-if="cust.is_registered"
                                        class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-[#E1EBFF] text-[#1C61E7] text-[10px] font-bold"
                                    >
                                        Registered
                                    </span>
                                </td>
                                <td class="p-3.5">
                                    <div class="font-semibold tabular-nums">{{ cust.phone || '—' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ cust.email || '' }}</div>
                                </td>
                                <td class="p-3.5">
                                    <div class="font-semibold">{{ cust.governorate || 'Egypt' }}</div>
                                    <div class="text-[11px] text-slate-500 line-clamp-1 max-w-xs">{{ cust.address || '' }}</div>
                                </td>
                                <td class="p-3.5 font-extrabold tabular-nums">{{ cust.orders_count }}</td>
                                <td class="p-3.5 font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(cust.total_spent) }}</td>
                                <td class="p-3.5 text-slate-500 tabular-nums">
                                    {{ cust.last_order_at ? new Date(cust.last_order_at).toLocaleDateString() : '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PRODUCTS CRUD TABLE -->
                <div v-else-if="activeSection === 'products'" class="bg-white rounded-2xl border border-slate-200 overflow-x-auto">
                    <table class="w-full text-start text-xs">
                        <thead class="bg-[#F6F7F9] text-[#5C6370] uppercase text-[11px]">
                            <tr>
                                <th class="p-3.5 text-start">Product</th>
                                <th class="p-3.5 text-start">Category</th>
                                <th class="p-3.5 text-start">Price (EGP)</th>
                                <th class="p-3.5 text-start">Stock</th>
                                <th class="p-3.5 text-start">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="prod in filteredProducts" :key="prod.id" class="hover:bg-[#F6F7F9]/60">
                                <td class="p-3.5 flex items-center gap-3">
                                    <img :src="prod.display_image" class="w-9 h-9 rounded-lg bg-white border border-slate-100 object-contain p-0.5 shrink-0" />
                                    <div>
                                        <div class="font-bold text-[#181A20]">{{ prod.name }}</div>
                                        <div class="text-[11px] text-slate-500">{{ prod.brand }}</div>
                                    </div>
                                </td>
                                <td class="p-3.5">{{ prod.category?.name }}</td>
                                <td class="p-3.5">
                                    <input v-model.number="prod.price" type="number" class="w-24 h-8 px-2 rounded-lg border border-slate-200 font-bold tabular-nums" />
                                </td>
                                <td class="p-3.5">
                                    <input v-model.number="prod.stock" type="number" class="w-18 h-8 px-2 rounded-lg border border-slate-200 font-bold tabular-nums" />
                                </td>
                                <td class="p-3.5">
                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            :disabled="savingId === prod.id"
                                            @click="saveProduct(prod)"
                                            class="h-8 px-3 rounded-lg bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-bold flex items-center gap-1 cursor-pointer"
                                        >
                                            <Save class="w-3.5 h-3.5" />
                                            <span>Save</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteProduct(prod)"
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

                <!-- COUPONS MANAGER -->
                <div v-else-if="activeSection === 'coupons'" class="space-y-5">
                    <form @submit.prevent="createCoupon" class="bg-white rounded-2xl border border-slate-200 p-5 grid sm:grid-cols-5 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Code</label>
                            <input v-model="newCoupon.code" required placeholder="GYM20" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs font-bold uppercase" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Title</label>
                            <input v-model="newCoupon.title" required placeholder="20% Weekend Promo" class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Type & Value</label>
                            <div class="flex gap-1.5">
                                <select v-model="newCoupon.type" class="h-9 px-2 rounded-lg border border-slate-200 text-xs font-bold">
                                    <option value="percent">%</option>
                                    <option value="fixed">EGP</option>
                                </select>
                                <input v-model.number="newCoupon.value" type="number" required class="w-full h-9 px-2 rounded-lg border border-slate-200 text-xs font-bold" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Min Order (EGP)</label>
                            <input v-model.number="newCoupon.min_order_amount" type="number" required class="w-full h-9 px-3 rounded-lg border border-slate-200 text-xs font-bold" />
                        </div>
                        <button type="submit" class="h-9 rounded-lg bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold text-xs cursor-pointer transition-colors">
                            + Create Promo
                        </button>
                    </form>

                    <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
                        <div v-for="c in coupons" :key="c.id" class="p-4 flex items-center justify-between gap-4 text-xs">
                            <div>
                                <span class="px-2.5 py-1 rounded-lg bg-[#FE831C]/15 text-[#FE831C] font-extrabold">{{ c.code }}</span>
                                <span class="font-bold text-[#0D0F13] ms-3">{{ c.title }}</span>
                                <span class="text-slate-500 ms-2">(Min {{ formatPrice(c.min_order_amount) }})</span>
                            </div>
                            <button
                                type="button"
                                @click="toggleCoupon(c)"
                                class="px-3 py-1.5 rounded-lg font-bold cursor-pointer"
                                :class="c.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                            >
                                {{ c.is_active ? 'Active' : 'Paused' }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- SUBSCRIBERS -->
                <div v-else class="bg-white rounded-2xl border border-slate-200 p-5">
                    <div v-if="subscribers.length === 0" class="text-center py-8 text-xs text-slate-500">
                        No VIP Club subscribers yet.
                    </div>
                    <div v-else class="divide-y divide-slate-100 text-xs">
                        <div v-for="sub in subscribers" :key="sub.id" class="py-3 flex justify-between">
                            <span class="font-bold text-[#0D0F13]">{{ sub.contact }}</span>
                            <span class="text-slate-400">{{ new Date(sub.created_at).toLocaleDateString() }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- ADD PRODUCT MODAL -->
        <div
            v-if="showAddProduct"
            class="fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
            @click.self="showAddProduct = false"
        >
            <form @submit.prevent="createProduct" class="w-full max-w-lg bg-white rounded-3xl p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-extrabold text-2xl text-[#0D0F13] uppercase">Add New Supplement</h3>
                    <button type="button" @click="showAddProduct = false" class="p-1.5 rounded-lg bg-slate-100 cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-bold mb-1">Product Name *</label>
                        <input v-model="newProduct.name" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Brand *</label>
                        <input v-model="newProduct.brand" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Category *</label>
                        <select v-model="newProduct.category_id" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm bg-white">
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Regular Price (EGP) *</label>
                        <input v-model.number="newProduct.regular_price" type="number" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Sale Price (optional)</label>
                        <input v-model.number="newProduct.sale_price" type="number" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Servings</label>
                        <input v-model="newProduct.servings" class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Stock *</label>
                        <input v-model.number="newProduct.stock" type="number" required class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold mb-1">Image URL (optional)</label>
                        <input v-model="newProduct.primary_image" placeholder="https://..." class="w-full h-10 px-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-bold mb-1">Short Description</label>
                        <textarea v-model="newProduct.short_description" rows="2" class="w-full p-3 rounded-xl border border-slate-200 text-sm" />
                    </div>
                </div>

                <button type="submit" class="w-full h-11 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm cursor-pointer">
                    Save Product to MySQL
                </button>
            </form>
        </div>
    </div>
</template>
