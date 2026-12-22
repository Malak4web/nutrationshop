<script setup>
import { ref, computed, watch } from 'vue';
import { RouterLink } from 'vue-router';
import {
    X,
    ShoppingBag,
    CheckCircle2,
    ShieldCheck,
    Minus,
    Plus,
    MessageCircle,
    Star,
    ChevronLeft,
    ChevronRight,
    Heart,
    ExternalLink,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';
import ProductOptionsSelector from './ProductOptionsSelector.vue';

const { state, t, formatPrice, addToCart, toggleWishlist, buildWhatsAppOrderUrl } = useStore();

const activeIdx = ref(0);
const qty = ref(1);
const selectedOptions = ref([]);
const priceDelta = ref(0);

const ar = computed(() => state.lang === 'ar');

const gallery = computed(() => {
    const p = state.activeProduct;
    if (!p) return [];
    const list = Array.isArray(p.display_gallery) && p.display_gallery.length
        ? p.display_gallery
        : [p.display_image || p.primary_image].filter(Boolean);
    return list;
});

const activeImg = computed(() => gallery.value[activeIdx.value] || gallery.value[0] || '');

const effectiveUnitPrice = computed(() => {
    if (!state.activeProduct) return 0;
    return Math.max(1, Number(state.activeProduct.price) + Number(priceDelta.value || 0));
});

const effectiveRegularPrice = computed(() => {
    if (!state.activeProduct) return 0;
    return Math.max(1, Number(state.activeProduct.regular_price) + Number(priceDelta.value || 0));
});

watch(
    () => state.activeProduct,
    (p) => {
        if (p) {
            activeIdx.value = 0;
            qty.value = 1;
            selectedOptions.value = [];
            priceDelta.value = 0;
        }
    }
);

const prevImage = () => {
    if (gallery.value.length <= 1) return;
    activeIdx.value = (activeIdx.value - 1 + gallery.value.length) % gallery.value.length;
};

const nextImage = () => {
    if (gallery.value.length <= 1) return;
    activeIdx.value = (activeIdx.value + 1) % gallery.value.length;
};

const close = () => {
    state.activeProduct = null;
};

const addAndClose = () => {
    if (!state.activeProduct) return;
    addToCart(state.activeProduct, qty.value, true, selectedOptions.value);
    close();
};

const whatsappText = computed(() => {
    if (!state.activeProduct) return '';
    const optStr = selectedOptions.value.length
        ? ` [${selectedOptions.value.map((o) => `${o.name}: ${o.value}`).join(' | ')}]`
        : '';
    return `Hello Nutrition Shop! I want to order: ${state.activeProduct.name}${optStr} × ${qty.value} (${effectiveUnitPrice.value * qty.value} EGP)`;
});
</script>

<template>
    <Transition name="fade">
        <div
            v-if="state.activeProduct"
            class="fixed inset-0 z-50 bg-black/65 backdrop-blur-xs"
            @click.self="close"
        >
            <!-- SLEEK SLIDE-OVER SIDE DRAWER -->
            <Transition name="slide-right" appear>
                <aside
                    class="fixed top-4 sm:top-0 bottom-0 end-0 w-full max-w-lg bg-white rounded-t-[28px] sm:rounded-none sm:rounded-s-[28px] shadow-[0_24px_60px_rgba(0,0,0,0.4)] flex flex-col overflow-hidden"
                >
                    <!-- Sleek Dark Top Drawer Header -->
                    <div class="px-5 py-3.5 bg-[#0D0F13] text-white flex items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="px-2.5 py-1 rounded-lg bg-[#FE831C] text-[#0D0F13] text-[10px] font-extrabold uppercase truncate">
                                {{ state.activeProduct.brand }}
                            </span>
                            <span class="flex items-center gap-1 text-xs font-bold text-amber-400 tabular-nums shrink-0">
                                <Star class="w-3.5 h-3.5 fill-current" />
                                {{ state.activeProduct.rating }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="toggleWishlist(state.activeProduct.id)"
                                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center cursor-pointer transition-colors"
                                :class="state.wishlist.includes(state.activeProduct.id) ? 'text-rose-400' : 'text-white'"
                                :title="ar ? 'المفضلة' : 'Wishlist'"
                            >
                                <Heart class="w-4 h-4" :class="{ 'fill-current': state.wishlist.includes(state.activeProduct.id) }" />
                            </button>
                            <RouterLink
                                :to="`/product/${state.activeProduct.slug}`"
                                @click="close"
                                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors"
                                :title="ar ? 'صفحة المنتج الكاملة' : 'Full Product Page'"
                            >
                                <ExternalLink class="w-4 h-4" />
                            </RouterLink>
                            <button
                                type="button"
                                @click="close"
                                class="w-9 h-9 rounded-xl bg-white/10 hover:bg-[#FE831C] hover:text-[#0D0F13] text-white flex items-center justify-center cursor-pointer transition-colors"
                            >
                                <X class="w-4.5 h-4.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Scrollable Drawer Content -->
                    <div class="flex-1 overflow-y-auto p-5 space-y-5">
                        <!-- Interactive Product Gallery -->
                        <div class="space-y-3">
                            <div
                                class="relative aspect-[4/3] rounded-2xl border border-slate-200/80 flex items-center justify-center overflow-hidden group"
                                :class="activeImg?.includes('/images/studio/') ? 'bg-[#0D0F13]' : 'bg-[#F8F9FB] p-5'"
                            >
                                <span
                                    v-if="state.activeProduct.discount_percent > 0"
                                    dir="ltr"
                                    class="absolute top-3 start-3 z-10 px-2.5 py-1 rounded-lg bg-[#FE831C] text-[#0D0F13] text-xs font-extrabold tabular-nums shadow"
                                >
                                    -{{ state.activeProduct.discount_percent }}%
                                </span>

                                <span
                                    v-if="gallery.length > 1"
                                    dir="ltr"
                                    class="absolute bottom-3 end-3 z-10 px-2.5 py-0.5 rounded-full bg-black/60 backdrop-blur-xs text-white text-[10px] font-extrabold tabular-nums"
                                >
                                    {{ activeIdx + 1 }} / {{ gallery.length }}
                                </span>

                                <img
                                    :src="activeImg"
                                    :alt="state.activeProduct.name"
                                    class="w-full h-full transition-all duration-300"
                                    :class="activeImg?.includes('/images/studio/') ? 'object-cover' : 'object-contain'"
                                />

                                <template v-if="gallery.length > 1">
                                    <button
                                        type="button"
                                        @click="prevImage"
                                        class="absolute start-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 hover:bg-[#0D0F13] hover:text-white text-[#0D0F13] shadow-md flex items-center justify-center cursor-pointer transition-all"
                                    >
                                        <ChevronLeft class="w-4.5 h-4.5 rtl:rotate-180" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="nextImage"
                                        class="absolute end-2.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/90 hover:bg-[#0D0F13] hover:text-white text-[#0D0F13] shadow-md flex items-center justify-center cursor-pointer transition-all"
                                    >
                                        <ChevronRight class="w-4.5 h-4.5 rtl:rotate-180" />
                                    </button>
                                </template>
                            </div>

                            <!-- Gallery Thumbnails Strip -->
                            <div v-if="gallery.length > 1" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                                <button
                                    v-for="(img, idx) in gallery"
                                    :key="idx"
                                    type="button"
                                    @click="activeIdx = idx"
                                    class="w-15 h-15 rounded-xl bg-white border-2 p-1 shrink-0 cursor-pointer transition-all overflow-hidden"
                                    :class="activeIdx === idx ? 'border-[#FE831C] ring-2 ring-[#FE831C]/25' : 'border-slate-200 opacity-75 hover:opacity-100'"
                                >
                                    <img :src="img" class="w-full h-full object-contain rounded-lg" />
                                </button>
                            </div>
                        </div>

                        <!-- Title & Price -->
                        <div class="space-y-2.5">
                            <div class="flex items-center gap-2 text-[11px] font-bold text-[#1C61E7]">
                                <span>{{ ar && state.activeProduct.category?.name_ar ? state.activeProduct.category.name_ar : state.activeProduct.category?.name }}</span>
                                <span class="text-slate-300">•</span>
                                <span class="text-emerald-600">{{ t('inStock') }} ({{ state.activeProduct.stock }})</span>
                            </div>

                            <h3 class="font-display font-extrabold text-2xl text-[#0D0F13] leading-snug">
                                {{ state.activeProduct.name }}
                            </h3>

                            <div class="flex items-baseline gap-2.5">
                                <span class="font-display text-3xl font-extrabold text-[#FE831C] tabular-nums">
                                    {{ formatPrice(effectiveUnitPrice) }}
                                </span>
                                <span
                                    v-if="state.activeProduct.sale_price"
                                    class="text-sm text-slate-400 line-through tabular-nums"
                                >
                                    {{ formatPrice(effectiveRegularPrice) }}
                                </span>
                            </div>
                        </div>

                        <!-- DYNAMIC PRODUCT ATTRIBUTE SELECTORS -->
                        <div
                            v-if="state.activeProduct.options?.length"
                            class="p-4 rounded-2xl bg-[#F8F9FB] border border-slate-200/80"
                        >
                            <ProductOptionsSelector
                                :options="state.activeProduct.options"
                                @update:selected="selectedOptions = $event"
                                @update:price-delta="priceDelta = $event"
                            />
                        </div>

                        <!-- Quick Specs Chips -->
                        <div v-if="state.activeProduct.servings || state.activeProduct.weight" class="flex flex-wrap gap-2">
                            <span v-if="state.activeProduct.servings" class="px-3 py-1.5 rounded-xl bg-[#F6F7F9] text-xs font-bold text-[#181A20]">
                                {{ state.activeProduct.servings }}
                            </span>
                            <span v-if="state.activeProduct.weight" class="px-3 py-1.5 rounded-xl bg-[#F6F7F9] text-xs font-bold text-[#181A20]">
                                {{ state.activeProduct.weight }}
                            </span>
                        </div>

                        <!-- Description -->
                        <p
                            v-if="ar ? state.activeProduct.display_short_description_ar : state.activeProduct.short_description"
                            class="text-xs sm:text-sm text-[#5C6370] leading-relaxed"
                        >
                            {{ ar ? state.activeProduct.display_short_description_ar : state.activeProduct.short_description }}
                        </p>

                        <!-- Highlights -->
                        <ul v-if="(ar ? state.activeProduct.display_highlights_ar : state.activeProduct.highlights)?.length" class="space-y-1.5">
                            <li
                                v-for="(h, idx) in (ar ? state.activeProduct.display_highlights_ar : state.activeProduct.highlights)"
                                :key="idx"
                                class="flex items-center gap-2 text-xs font-semibold text-[#181A20]"
                            >
                                <CheckCircle2 class="w-4 h-4 text-[#FE831C] shrink-0" />
                                <span>{{ h }}</span>
                            </li>
                        </ul>

                        <div class="flex items-center justify-between text-[11px] text-[#5C6370] pt-2 border-t border-slate-100">
                            <span class="flex items-center gap-1.5">
                                <ShieldCheck class="w-4 h-4 text-[#1C61E7]" />
                                {{ t('authenticBadge') }}
                            </span>
                            <RouterLink
                                :to="`/product/${state.activeProduct.slug}`"
                                @click="close"
                                class="font-extrabold text-[#1C61E7] hover:text-[#FE831C] transition-colors"
                            >
                                {{ ar ? 'عرض الصفحة الكاملة ←' : 'Full Product Page →' }}
                            </RouterLink>
                        </div>
                    </div>

                    <!-- Sticky Sleek Bottom CTA Footer -->
                    <div class="p-4 sm:p-5 bg-white border-t border-slate-200 space-y-2.5 shrink-0 pb-safe">
                        <div class="flex items-center gap-2.5">
                            <div class="flex items-center rounded-xl border border-slate-200 bg-[#F6F7F9] h-12 shrink-0">
                                <button
                                    type="button"
                                    @click="qty = Math.max(1, qty - 1)"
                                    class="w-10 h-full flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                >
                                    <Minus class="w-4 h-4" />
                                </button>
                                <span class="w-8 text-center font-extrabold text-sm tabular-nums">{{ qty }}</span>
                                <button
                                    type="button"
                                    @click="qty = Math.min(20, qty + 1)"
                                    class="w-10 h-full flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>

                            <button
                                type="button"
                                @click="addAndClose"
                                class="flex-1 h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-[0_8px_22px_rgba(254,131,28,0.35)] cursor-pointer transition-all active:scale-[0.98]"
                            >
                                <ShoppingBag class="w-4.5 h-4.5 shrink-0" />
                                <span class="truncate">{{ t('addToCart') }} · {{ formatPrice(effectiveUnitPrice * qty) }}</span>
                            </button>
                        </div>

                        <a
                            :href="buildWhatsAppOrderUrl(whatsappText)"
                            target="_blank"
                            rel="noopener"
                            class="w-full h-10 rounded-xl bg-[#25D366]/12 hover:bg-[#25D366]/20 text-[#128C7E] font-bold text-xs flex items-center justify-center gap-2 transition-colors"
                        >
                            <MessageCircle class="w-4 h-4" />
                            <span>{{ t('orderWhatsApp') }}</span>
                        </a>
                    </div>
                </aside>
            </Transition>
        </div>
    </Transition>
</template>
