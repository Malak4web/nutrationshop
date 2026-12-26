import { reactive, computed } from 'vue';
import { useStore } from '../store/useStore';

const TOKEN_KEY = 'ns_admin_token';

const adminState = reactive({
    token: typeof window !== 'undefined' ? localStorage.getItem(TOKEN_KEY) || '' : '',
    admin: null,
    permissionCatalog: [],
    loading: false,
    bootstrapped: false,
    authError: '',
    authLoading: false,
    activeSection: 'overview',
    kpis: {},
    analytics: {
        trend: [],
        status_breakdown: {},
        top_products: [],
        top_governorates: [],
    },
    orders: [],
    customers: [],
    products: [],
    attributes: [],
    categories: [],
    coupons: [],
    subscribers: [],
    reviews: [],
    team: [],
    roles: [],
    activityLogs: [],
    settings: null,
    shippingConfig: null,
});

export function useAdminStore() {
    const { state: storeState, formatPrice, notify, bootstrap: bootstrapStore, toggleLang } = useStore();

    const isAuthed = computed(() => Boolean(adminState.token));
    const isAr = computed(() => storeState.lang === 'ar');

    const t = (arText, enText) => (isAr.value ? arText : enText);

    const can = (permission) => {
        const perms = adminState.admin?.permissions || [];
        if (perms.includes('*')) return true;
        return perms.includes(permission);
    };

    const canAny = (permissions = []) => {
        if (!permissions.length) return true;
        return permissions.some((p) => can(p));
    };

    const apiFetch = async (url, options = {}) => {
        const headers = {
            Accept: 'application/json',
            ...(options.headers || {}),
        };
        if (adminState.token) {
            headers.Authorization = `Bearer ${adminState.token}`;
        }
        if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }

        const res = await fetch(url, { ...options, headers });

        if (res.status === 401) {
            localStorage.removeItem(TOKEN_KEY);
            adminState.token = '';
            adminState.admin = null;
            adminState.bootstrapped = false;
            throw new Error(t('انتهت جلستك، برجاء تسجيل الدخول مرة أخرى.', 'Session expired. Please sign in again.'));
        }

        let data = {};
        try {
            data = await res.json();
        } catch {
            data = {};
        }

        if (!res.ok) {
            const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
            const msg = firstErr || data?.message || t('حدث خطأ أثناء تنفيذ العملية.', 'Request failed.');
            throw new Error(msg);
        }

        return data;
    };

    const login = async (email, password) => {
        adminState.authLoading = true;
        adminState.authError = '';
        try {
            const res = await fetch('/api/admin/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ email, password }),
            });
            const data = await res.json();
            if (!res.ok || !data.authenticated) {
                adminState.authError = data.message || t('بيانات الدخول غير صحيحة.', 'Invalid credentials.');
                return false;
            }
            adminState.token = data.token;
            adminState.admin = data.admin;
            adminState.permissionCatalog = data.permission_catalog || [];
            localStorage.setItem(TOKEN_KEY, data.token);
            await loadOverview();
            notify(t(`مرحباً ${data.admin?.name || ''}`, `Welcome back, ${data.admin?.name || 'Admin'}`));
            return true;
        } catch {
            adminState.authError = t('تعذر الاتصال بالسيرفر.', 'Network error while signing in.');
            return false;
        } finally {
            adminState.authLoading = false;
        }
    };

    const logout = async () => {
        try {
            if (adminState.token) {
                await fetch('/api/admin/logout', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${adminState.token}`,
                    },
                });
            }
        } catch {
            // Ignore network failures on logout
        }
        localStorage.removeItem(TOKEN_KEY);
        adminState.token = '';
        adminState.admin = null;
        adminState.bootstrapped = false;
        adminState.activeSection = 'overview';
    };

    const loadOverview = async () => {
        if (!adminState.token) return;
        adminState.loading = true;
        try {
            const data = await apiFetch('/api/admin/overview');
            adminState.admin = data.admin || adminState.admin;
            adminState.permissionCatalog = data.permission_catalog || adminState.permissionCatalog;
            adminState.kpis = data.kpis || {};
            adminState.analytics = data.analytics || {
                trend: [],
                status_breakdown: {},
                top_products: [],
                top_governorates: [],
            };
            adminState.orders = data.orders || [];
            adminState.customers = data.customers || [];
            adminState.products = data.products || [];
            adminState.attributes = data.attributes || [];
            adminState.categories = data.categories || [];
            adminState.coupons = data.coupons || [];
            adminState.subscribers = data.subscribers || [];
            adminState.reviews = data.reviews || [];
            adminState.team = data.team || [];
            adminState.roles = data.roles || [];
            adminState.activityLogs = data.activity_logs || [];
            adminState.settings = data.settings || adminState.settings;
            adminState.shippingConfig = data.shipping_config || adminState.shippingConfig;
            adminState.bootstrapped = true;
        } catch (err) {
            notify(err.message, 'error');
        } finally {
            adminState.loading = false;
        }
    };

    // Image Upload (supports File or base64 dataUrl)
    const uploadImageFile = async (file) => {
        const fd = new FormData();
        fd.append('file', file);
        const data = await apiFetch('/api/admin/uploads/image', { method: 'POST', body: fd });
        return data.url;
    };

    const uploadImageDataUrl = async (dataUrl) => {
        const data = await apiFetch('/api/admin/uploads/image', {
            method: 'POST',
            body: JSON.stringify({ data_url: dataUrl }),
        });
        return data.url;
    };

    // Orders
    const updateOrderStatus = async (order, status, trackingNumber = undefined) => {
        try {
            const payload = { status };
            if (trackingNumber !== undefined) payload.tracking_number = trackingNumber;
            const data = await apiFetch(`/api/admin/orders/${order.id}/status`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            Object.assign(order, data.order);
            notify(t(`تم تحديث حالة الطلب ${order.order_number}`, `Order ${order.order_number} updated to ${status}`));
            loadOverview();
            return data.order;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateOrderDetails = async (orderId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/orders/${orderId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم حفظ بيانات الطلب', 'Order details saved'));
            await loadOverview();
            return data.order;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteOrder = async (order) => {
        try {
            await apiFetch(`/api/admin/orders/${order.id}`, { method: 'DELETE' });
            notify(t(`تم حذف الطلب ${order.order_number}`, `Deleted order ${order.order_number}`));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Products
    const createProduct = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/products', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t('تمت إضافة المنتج بنجاح', 'Product created successfully'));
            await loadOverview();
            bootstrapStore();
            return data.product;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateProduct = async (productId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/products/${productId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم حفظ تعديلات المنتج', 'Product updated successfully'));
            await loadOverview();
            bootstrapStore();
            return data.product;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteProduct = async (product) => {
        try {
            await apiFetch(`/api/admin/products/${product.id}`, { method: 'DELETE' });
            notify(t(`تم حذف ${product.name}`, `Deleted ${product.name}`));
            await loadOverview();
            bootstrapStore();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Categories
    const createCategory = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/categories', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t('تم إضافة التصنيف بنجاح', 'Category created'));
            await loadOverview();
            bootstrapStore();
            return data.category;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateCategory = async (categoryId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/categories/${categoryId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم تحديث التصنيف', 'Category updated'));
            await loadOverview();
            bootstrapStore();
            return data.category;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteCategory = async (category) => {
        try {
            await apiFetch(`/api/admin/categories/${category.id}`, { method: 'DELETE' });
            notify(t(`تم حذف التصنيف ${category.name}`, `Deleted category ${category.name}`));
            await loadOverview();
            bootstrapStore();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Dynamic Product Attributes
    const createAttribute = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/attributes', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t(`تم إضافة الخاصية "${data.attribute.name}"`, `Attribute "${data.attribute.name}" created`));
            await loadOverview();
            bootstrapStore();
            return data.attribute;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateAttribute = async (attrId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/attributes/${attrId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم تحديث الخاصية', 'Attribute updated'));
            await loadOverview();
            bootstrapStore();
            return data.attribute;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteAttribute = async (attr) => {
        try {
            await apiFetch(`/api/admin/attributes/${attr.id}`, { method: 'DELETE' });
            notify(t(`تم حذف الخاصية "${attr.name}"`, `Deleted attribute "${attr.name}"`));
            await loadOverview();
            bootstrapStore();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    const testWhatsAppAlert = async (phone = '') => {
        try {
            const data = await apiFetch('/api/admin/settings/test-whatsapp', {
                method: 'POST',
                body: JSON.stringify({ phone }),
            });
            if (data.sent) {
                notify(t('تم إرسال رسالة الاختبار على الواتساب بنجاح!', 'Test WhatsApp notification sent!'));
            } else {
                notify(data.log || t('تم تجهيز رابط واتساب المباشر', 'Direct WhatsApp link ready'));
            }
            return data;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const testEmailAlert = async (recipients = '') => {
        try {
            const data = await apiFetch('/api/admin/settings/test-email', {
                method: 'POST',
                body: JSON.stringify({ recipients }),
            });
            if (data.sent) {
                notify(t('تم إرسال إيميل الاختبار بنجاح!', 'Test email notification sent!'));
            } else {
                notify(data.log || t('تعذر إرسال إيميل الاختبار.', 'Could not send test email.'), 'error');
            }
            return data;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const saveShippingConfig = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/shipping', {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            adminState.shippingConfig = data.shipping_config;
            if (data.settings) {
                adminState.settings = data.settings;
            }
            notify(t('تم حفظ إعدادات الشحن والمحافظات بنجاح', 'Shipping zones & governorates saved'));
            bootstrapStore(true);
            return data.shipping_config;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    // Customers CRM
    const fetchCustomerDetail = async (customerId) => {
        try {
            const data = await apiFetch(`/api/admin/customers/${customerId}`);
            return data.customer;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const createCustomer = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/customers', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t('تم إضافة العميل بنجاح', 'Customer added'));
            await loadOverview();
            return data.customer;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateCustomer = async (customerId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/customers/${customerId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم تحديث بيانات العميل', 'Customer profile updated'));
            await loadOverview();
            return data.customer;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteCustomer = async (customer) => {
        try {
            await apiFetch(`/api/admin/customers/${customer.id}`, { method: 'DELETE' });
            notify(t(`تم حذف العميل ${customer.name}`, `Deleted customer ${customer.name}`));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    const syncCustomersFromOrders = async () => {
        try {
            const data = await apiFetch('/api/admin/customers/sync-orders', { method: 'POST' });
            notify(
                t(
                    `تمت المزامنة: ${data.summary?.created || 0} جديد · ${data.summary?.updated || 0} محدّث`,
                    `Synced: ${data.summary?.created || 0} created · ${data.summary?.updated || 0} updated`
                )
            );
            await loadOverview();
            return data.summary;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const importCustomersFile = async (file) => {
        try {
            const fd = new FormData();
            fd.append('file', file);
            const data = await apiFetch('/api/admin/customers/import', { method: 'POST', body: fd });
            notify(
                t(
                    `تم استيراد ${data.imported_customers} عميل و ${data.imported_orders} طلب بنجاح!`,
                    `Imported ${data.imported_customers} customers & ${data.imported_orders} orders!`
                )
            );
            await loadOverview();
            return data;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    // Coupons
    const createCoupon = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/coupons', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t(`تم إنشاء الكوبون ${data.coupon.code}`, `Created promo ${data.coupon.code}`));
            await loadOverview();
            return data.coupon;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateCoupon = async (couponId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/coupons/${couponId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم تحديث الكوبون', 'Promo code updated'));
            await loadOverview();
            return data.coupon;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const toggleCoupon = async (coupon) => {
        try {
            const data = await apiFetch(`/api/admin/coupons/${coupon.id}/toggle`, { method: 'PATCH' });
            coupon.is_active = data.coupon.is_active;
            notify(
                t(
                    `الكوبون ${coupon.code}: ${coupon.is_active ? 'مفعّل' : 'متوقف'}`,
                    `Promo ${coupon.code} ${coupon.is_active ? 'activated' : 'paused'}`
                )
            );
        } catch (err) {
            notify(err.message, 'error');
        }
    };

    const deleteCoupon = async (coupon) => {
        try {
            await apiFetch(`/api/admin/coupons/${coupon.id}`, { method: 'DELETE' });
            notify(t(`تم حذف الكوبون ${coupon.code}`, `Deleted promo ${coupon.code}`));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Reviews
    const updateReview = async (review, payload) => {
        try {
            const data = await apiFetch(`/api/admin/reviews/${review.id}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            Object.assign(review, data.review);
            notify(t('تم تحديث التقييم', 'Review updated'));
        } catch (err) {
            notify(err.message, 'error');
        }
    };

    const deleteReview = async (review) => {
        try {
            await apiFetch(`/api/admin/reviews/${review.id}`, { method: 'DELETE' });
            notify(t('تم حذف التقييم', 'Review deleted'));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Subscribers
    const deleteSubscriber = async (sub) => {
        try {
            await apiFetch(`/api/admin/subscribers/${sub.id}`, { method: 'DELETE' });
            notify(t('تم حذف المشترك', 'Subscriber removed'));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Roles & Permissions
    const createRole = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/roles', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t(`تم إنشاء الدور "${data.role.name}"`, `Role "${data.role.name}" created`));
            await loadOverview();
            return data.role;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateRole = async (roleId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/roles/${roleId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم تحديث الصلاحيات بنجاح', 'Role permissions updated'));
            await loadOverview();
            return data.role;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteRole = async (role) => {
        try {
            await apiFetch(`/api/admin/roles/${role.id}`, { method: 'DELETE' });
            notify(t(`تم حذف الدور "${role.name}"`, `Deleted role "${role.name}"`));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Team Members
    const createTeamMember = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/team', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            notify(t(`تم إضافة الموظف ${data.member.name}`, `Added team member ${data.member.name}`));
            await loadOverview();
            return data.member;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const updateTeamMember = async (memberId, payload) => {
        try {
            const data = await apiFetch(`/api/admin/team/${memberId}`, {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            notify(t('تم تحديث بيانات الموظف', 'Staff member updated'));
            await loadOverview();
            return data.member;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const deleteTeamMember = async (member) => {
        try {
            await apiFetch(`/api/admin/team/${member.id}`, { method: 'DELETE' });
            notify(t(`تم حذف حساب ${member.name}`, `Removed ${member.name}`));
            await loadOverview();
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // Settings
    const saveSettings = async (payload) => {
        try {
            const data = await apiFetch('/api/admin/settings', {
                method: 'PATCH',
                body: JSON.stringify(payload),
            });
            adminState.settings = data.settings;
            notify(t('تم حفظ إعدادات المتجر', 'Store settings saved'));
            bootstrapStore();
            return data.settings;
        } catch (err) {
            notify(err.message, 'error');
            return null;
        }
    };

    const changeOwnPassword = async (currentPassword, newPassword) => {
        try {
            await apiFetch('/api/admin/profile/password', {
                method: 'PATCH',
                body: JSON.stringify({ current_password: currentPassword, new_password: newPassword }),
            });
            notify(t('تم تغيير كلمة المرور بنجاح', 'Password updated successfully'));
            return true;
        } catch (err) {
            notify(err.message, 'error');
            return false;
        }
    };

    // CSV Exporter
    const exportCsv = (filename, headers, rows) => {
        const escapeCell = (v) => {
            const s = String(v ?? '').replace(/"/g, '""');
            return `"${s}"`;
        };
        const csv = '\uFEFF' + [headers.map(escapeCell).join(','), ...rows.map((r) => r.map(escapeCell).join(','))].join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        a.click();
        URL.revokeObjectURL(url);
        notify(t(`تم تصدير ${filename}`, `Exported ${filename}`));
    };

    const whatsappHref = (phone, text = '') => {
        const clean = String(phone || '').replace(/[^\d]/g, '');
        if (!clean) return '#';
        const normalized = clean.startsWith('0') ? `2${clean}` : clean.startsWith('20') ? clean : `20${clean}`;
        return `https://wa.me/${normalized}${text ? `?text=${encodeURIComponent(text)}` : ''}`;
    };

    return {
        adminState,
        storeState,
        isAuthed,
        isAr,
        t,
        can,
        canAny,
        formatPrice,
        notify,
        toggleLang,
        login,
        logout,
        loadOverview,
        uploadImageFile,
        uploadImageDataUrl,
        updateOrderStatus,
        updateOrderDetails,
        deleteOrder,
        createProduct,
        updateProduct,
        deleteProduct,
        createCategory,
        updateCategory,
        deleteCategory,
        createAttribute,
        updateAttribute,
        deleteAttribute,
        testWhatsAppAlert,
        testEmailAlert,
        saveShippingConfig,
        fetchCustomerDetail,
        createCustomer,
        updateCustomer,
        deleteCustomer,
        syncCustomersFromOrders,
        importCustomersFile,
        createCoupon,
        updateCoupon,
        toggleCoupon,
        deleteCoupon,
        updateReview,
        deleteReview,
        deleteSubscriber,
        createRole,
        updateRole,
        deleteRole,
        createTeamMember,
        updateTeamMember,
        deleteTeamMember,
        saveSettings,
        changeOwnPassword,
        exportCsv,
        whatsappHref,
    };
}
