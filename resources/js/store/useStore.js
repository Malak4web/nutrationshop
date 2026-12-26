import { reactive, computed } from 'vue';
import { messages, egyptGovernorates } from '../i18n';

const savedCart = (() => {
    try {
        return JSON.parse(localStorage.getItem('ns_cart_v1') || '[]');
    } catch {
        return [];
    }
})();

const savedWishlist = (() => {
    try {
        return JSON.parse(localStorage.getItem('ns_wishlist_v1') || '[]');
    } catch {
        return [];
    }
})();

const initialLang = (() => {
    if (typeof window !== 'undefined') {
        const p = window.location.pathname || '/';
        if (p === '/ar' || p.startsWith('/ar/')) {
            return 'ar';
        }
    }
    return localStorage.getItem('ns_lang') || 'en';
})();

const initialBootstrap = (() => {
    if (typeof document === 'undefined') return null;
    try {
        const el = document.getElementById('ns-bootstrap-data');
        if (!el || !el.textContent) return null;
        return JSON.parse(el.textContent);
    } catch {
        return null;
    }
})();

const state = reactive({
    loading: !initialBootstrap,
    lang: initialLang,
    view: 'store', // 'store' | 'admin'
    store: {
        name: 'NUTRITION SHOP',
        tagline: 'Strength Starts Here',
        tagline_ar: 'القوة تبدأ من هنا',
        phone: '+20 122 828 8658',
        whatsapp: '201228288658',
        currency: 'EGP',
        logo: '/images/brand/logo.png',
        free_shipping_by_amount_enabled: true,
        free_shipping_threshold: 2500,
        free_shipping_by_qty_enabled: false,
        free_shipping_min_qty: 3,
        free_shaker_threshold: 3500,
        flat_shipping_fee: 75,
        instapay_enabled: true,
        instapay_handle: '',
        instapay_name: '',
        vodafone_cash_enabled: true,
        vodafone_cash_number: '',
        vodafone_cash_name: '',
        payment_instructions_ar: '',
        payment_instructions_en: '',
        admin_whatsapp_notify_number: '201228288658',
        ...(initialBootstrap?.store || {}),
    },
    attributes: initialBootstrap?.attributes || [],
    shipping: initialBootstrap?.shipping || { zones: [], governorates: [] },
    selectedGovernorate: 'Cairo',
    categories: initialBootstrap?.categories || [],
    products: initialBootstrap?.products || [],
    featured: initialBootstrap?.featured || [],
    flashDeals: initialBootstrap?.flash_deals || [],
    brands: initialBootstrap?.brands || [],
    coupons: initialBootstrap?.coupons || [],
    stats: initialBootstrap?.stats || {
        total_products: 0,
        total_categories: 0,
        on_sale_count: 0,
        max_discount: 0,
    },
    cart: savedCart,
    wishlist: savedWishlist,
    compareIds: [],
    appliedCoupon: null,
    couponDiscount: 0,
    cartOpen: false,
    cartInitialStep: 'cart',
    compareOpen: false,
    activeProduct: null,
    toasts: [],
});

function persistCart() {
    localStorage.setItem('ns_cart_v1', JSON.stringify(state.cart));
}

function persistWishlist() {
    localStorage.setItem('ns_wishlist_v1', JSON.stringify(state.wishlist));
}

export function useStore() {
    const t = (key) => messages[state.lang]?.[key] ?? messages.en[key] ?? key;

    const formatPrice = (val) => {
        const num = Number(val || 0);
        return new Intl.NumberFormat('en-US', {
            maximumFractionDigits: 0,
        }).format(num) + ' ' + t('egp');
    };

    const setLang = (lang) => {
        state.lang = lang;
        localStorage.setItem('ns_lang', lang);
        document.documentElement.lang = lang;
        document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
    };

    const toggleLang = () => {
        setLang(state.lang === 'en' ? 'ar' : 'en');
    };

    const notify = (text, tone = 'success') => {
        const id = Date.now() + Math.random();
        state.toasts.push({ id, text, tone });
        setTimeout(() => {
            const idx = state.toasts.findIndex((i) => i.id === id);
            if (idx !== -1) state.toasts.splice(idx, 1);
        }, 3200);
    };

    let hydratedFromInline = Boolean(initialBootstrap);

    const bootstrap = async (force = false) => {
        setLang(state.lang);
        if (hydratedFromInline && !force) {
            hydratedFromInline = false;
            state.loading = false;
            return;
        }
        state.loading = true;
        try {
            const res = await fetch('/api/store/bootstrap');
            const data = await res.json();
            state.store = { ...state.store, ...data.store };
            state.shipping = data.shipping || state.shipping;
            state.attributes = data.attributes || [];
            state.categories = data.categories || [];
            state.products = data.products || [];
            state.featured = data.featured || [];
            state.flashDeals = data.flash_deals || [];
            state.brands = data.brands || [];
            state.coupons = data.coupons || [];
            state.stats = data.stats || state.stats;
        } catch (err) {
            console.error('Bootstrap failed:', err);
            notify('Could not load store catalog.', 'error');
        } finally {
            state.loading = false;
        }
    };

    const addToCart = (product, qty = 1, openDrawer = true, selectedOptions = []) => {
        const cleanOptions = Array.isArray(selectedOptions)
            ? selectedOptions.filter((o) => o && o.name && o.value)
            : [];
        const optionsDelta = cleanOptions.reduce((sum, o) => sum + Number(o.price_delta || 0), 0);
        const unitPrice = Math.max(1, Number(product.price) + optionsDelta);
        const optSig = cleanOptions
            .map((o) => `${o.name}:${o.value}`)
            .sort()
            .join('|');
        const cartKey = optSig ? `${product.id}::${optSig}` : String(product.id);

        const existing = state.cart.find(
            (c) => (c.cart_key || String(c.product_id)) === cartKey
        );
        if (existing) {
            existing.quantity = Math.min(20, existing.quantity + qty);
        } else {
            state.cart.push({
                cart_key: cartKey,
                product_id: product.id,
                name: product.name,
                brand: product.brand,
                price: unitPrice,
                regular_price: Number(product.regular_price) + optionsDelta,
                image: product.display_image || product.primary_image,
                servings: product.servings,
                selected_options: cleanOptions,
                quantity: qty,
            });
        }
        persistCart();
        recalcCoupon();
        notify(
            state.lang === 'ar'
                ? `تم إضافة ${product.name} للسلة`
                : `Added ${product.name} to cart`
        );
        if (openDrawer) {
            state.cartOpen = true;
        }
    };

    const buyNow = (product, qty = 1, selectedOptions = null) => {
        addToCart(product, qty, false, selectedOptions);
        state.cartInitialStep = 'checkout';
        state.cartOpen = true;
    };

    const localizedPath = (path) => {
        const clean = path.startsWith('/') ? path : `/${path}`;
        if (state.lang === 'ar') {
            if (clean === '/ar' || clean.startsWith('/ar/')) return clean;
            return clean === '/' ? '/ar' : `/ar${clean}`;
        }
        return clean.replace(/^\/ar(?=\/|$)/, '') || '/';
    };

    const addStackToCart = async (items) => {
        items.forEach((p) => addToCart(p, 1, false));
        await applyCouponCode('STACK10', true);
        state.cartOpen = true;
        notify(
            state.lang === 'ar'
                ? 'تم إضافة الكورس بالكامل وتفعيل خصم 10% (STACK10)!'
                : 'Complete stack added & 10% bundle discount (STACK10) applied!'
        );
    };

    const updateQty = (keyOrId, delta) => {
        const item = state.cart.find(
            (c) => c.cart_key === keyOrId || String(c.product_id) === String(keyOrId)
        );
        if (!item) return;
        item.quantity += delta;
        if (item.quantity <= 0) {
            removeFromCart(item.cart_key || item.product_id);
            return;
        }
        persistCart();
        recalcCoupon();
    };

    const removeFromCart = (keyOrId) => {
        const idx = state.cart.findIndex(
            (c) => c.cart_key === keyOrId || String(c.product_id) === String(keyOrId)
        );
        if (idx !== -1) {
            state.cart.splice(idx, 1);
            persistCart();
            recalcCoupon();
        }
    };

    const clearCart = () => {
        state.cart.splice(0, state.cart.length);
        state.appliedCoupon = null;
        state.couponDiscount = 0;
        persistCart();
    };

    const toggleWishlist = (productId) => {
        const idx = state.wishlist.indexOf(productId);
        if (idx === -1) {
            state.wishlist.push(productId);
            notify(state.lang === 'ar' ? 'تمت الإضافة للمفضلة' : 'Saved to wishlist');
        } else {
            state.wishlist.splice(idx, 1);
        }
        persistWishlist();
    };

    const toggleCompare = (productId) => {
        const idx = state.compareIds.indexOf(productId);
        if (idx !== -1) {
            state.compareIds.splice(idx, 1);
            return;
        }
        if (state.compareIds.length >= 3) {
            notify(
                state.lang === 'ar'
                    ? 'يمكنك مقارنة 3 منتجات كحد أقصى في نفس الوقت'
                    : 'Compare up to 3 products side-by-side',
                'info'
            );
            return;
        }
        state.compareIds.push(productId);
    };

    const cartCount = computed(() => state.cart.reduce((sum, i) => sum + i.quantity, 0));
    const cartSubtotal = computed(() =>
        state.cart.reduce((sum, i) => sum + Number(i.price) * i.quantity, 0)
    );

    const recalcCoupon = () => {
        if (!state.appliedCoupon) {
            state.couponDiscount = 0;
            return;
        }
        if (cartSubtotal.value < Number(state.appliedCoupon.min_order_amount || 0)) {
            state.appliedCoupon = null;
            state.couponDiscount = 0;
            return;
        }
        if (state.appliedCoupon.type === 'percent') {
            state.couponDiscount = Math.round(
                cartSubtotal.value * (Number(state.appliedCoupon.value) / 100)
            );
        } else {
            state.couponDiscount = Math.min(Number(state.appliedCoupon.value), cartSubtotal.value);
        }
    };

    const applyCouponCode = async (code, silent = false) => {
        if (!code || !code.trim()) return false;
        try {
            const res = await fetch('/api/store/coupons/validate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ code: code.trim(), subtotal: cartSubtotal.value }),
            });
            const data = await res.json();
            if (!res.ok || !data.valid) {
                if (!silent) notify(data.message || 'Invalid promo code', 'error');
                return false;
            }
            state.appliedCoupon = data.coupon;
            state.couponDiscount = Number(data.discount_amount);
            if (!silent) {
                notify(`Promo ${data.coupon.code} applied! (-${formatPrice(data.discount_amount)})`);
            }
            return true;
        } catch {
            if (!silent) notify('Could not verify promo code.', 'error');
            return false;
        }
    };

    const removeCoupon = () => {
        state.appliedCoupon = null;
        state.couponDiscount = 0;
    };

    const activeGovernorates = computed(() => {
        const list = state.shipping?.governorates || [];
        if (list.length > 0) {
            const active = list.filter((g) => g.is_active !== false);
            return active.length > 0 ? active : list;
        }
        return egyptGovernorates.map((g) => ({
            name_en: g.en,
            name_ar: g.ar,
            zone: g.en === 'Cairo' ? 'cairo' : g.en === 'Giza' ? 'giza' : 'delta',
            is_active: true,
            effective_shipping_fee: Number(state.store.flat_shipping_fee || 75),
            effective_payment_methods: ['cod', 'instapay', 'vodafone_cash', 'whatsapp'],
        }));
    });

    const selectedGovernorateConfig = computed(() => {
        const list = activeGovernorates.value;
        const target = (state.selectedGovernorate || 'Cairo').toLowerCase();
        return (
            list.find(
                (g) =>
                    g.name_en.toLowerCase() === target ||
                    g.name_ar.toLowerCase() === target
            ) || list[0] || null
        );
    });

    const afterDiscount = computed(() => Math.max(0, cartSubtotal.value - state.couponDiscount));
    const baseShippingFee = computed(() => {
        const govFee = selectedGovernorateConfig.value?.effective_shipping_fee;
        if (govFee !== undefined && govFee !== null && !Number.isNaN(Number(govFee))) {
            return Number(govFee);
        }
        return Number(state.store.flat_shipping_fee || 75);
    });
    const freeShippingUnlocked = computed(() => {
        if (cartSubtotal.value === 0) return false;
        const byAmount =
            state.store.free_shipping_by_amount_enabled !== false &&
            Number(state.store.free_shipping_threshold || 0) > 0 &&
            afterDiscount.value >= Number(state.store.free_shipping_threshold);
        const byQty =
            Boolean(state.store.free_shipping_by_qty_enabled) &&
            Number(state.store.free_shipping_min_qty || 0) > 0 &&
            cartCount.value >= Number(state.store.free_shipping_min_qty);
        return byAmount || byQty;
    });
    const shippingFee = computed(() => {
        if (cartSubtotal.value === 0) return 0;
        return freeShippingUnlocked.value ? 0 : baseShippingFee.value;
    });
    const cartTotal = computed(() => afterDiscount.value + shippingFee.value);
    const freeShakerUnlocked = computed(
        () => afterDiscount.value >= state.store.free_shaker_threshold
    );

    const compareProducts = computed(() =>
        state.compareIds
            .map((id) => state.products.find((p) => p.id === id))
            .filter(Boolean)
    );

    const buildWhatsAppOrderUrl = (customText = null) => {
        let text = customText;
        if (!text) {
            const lines = [
                'Hello Nutrition Shop! I would like to order:',
                ...state.cart.map((i) => {
                    const optTxt = i.selected_options?.length
                        ? ` [${i.selected_options.map((o) => `${o.name}: ${o.value}`).join(' | ')}]`
                        : '';
                    return `• ${i.name}${optTxt} × ${i.quantity} (${i.price * i.quantity} EGP)`;
                }),
                `Subtotal: ${cartSubtotal.value} EGP`,
            ];
            if (state.appliedCoupon) {
                lines.push(`Promo (${state.appliedCoupon.code}): -${state.couponDiscount} EGP`);
            }
            lines.push(
                `Shipping: ${shippingFee.value === 0 ? 'FREE' : shippingFee.value + ' EGP'}`
            );
            if (freeShakerUnlocked.value) {
                lines.push('Gift: FREE Pro Shaker Bottle');
            }
            lines.push(`Total: ${cartTotal.value} EGP`);
            text = lines.join('\n');
        }
        const targetWa = state.store.admin_whatsapp_notify_number || state.store.whatsapp;
        return `https://wa.me/${targetWa}?text=${encodeURIComponent(text)}`;
    };

    return {
        state,
        t,
        formatPrice,
        setLang,
        toggleLang,
        notify,
        bootstrap,
        addToCart,
        buyNow,
        localizedPath,
        addStackToCart,
        updateQty,
        removeFromCart,
        clearCart,
        toggleWishlist,
        toggleCompare,
        applyCouponCode,
        removeCoupon,
        cartCount,
        cartSubtotal,
        afterDiscount,
        activeGovernorates,
        selectedGovernorateConfig,
        baseShippingFee,
        freeShippingUnlocked,
        shippingFee,
        cartTotal,
        freeShakerUnlocked,
        compareProducts,
        buildWhatsAppOrderUrl,
    };
}
