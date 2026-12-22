<script setup>
import { ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import {
    X,
    ShoppingBag,
    CheckCircle2,
    ShieldCheck,
    Truck,
    Minus,
    Plus,
    MessageCircle,
    Star,
} from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, t, formatPrice, addToCart, buildWhatsAppOrderUrl } = useStore();

const activeImg = ref('');
const qty = ref(1);

watch(
    () => state.activeProduct,
    (p) => {
        if (p) {
            activeImg.value = p.display_gallery?.[0] || p.display_image || '';
            qty.value = 1;
        }
    }
);

const close = () => {
    state.activeProduct = null;
};

const addAndClose = () => {
    if (!state.activeProduct) return;
    addToCart(state.activeProduct, qty.value, true);
    close();
};
</script>

<template>
    <Transition name="fade">
        <div
            v-if="state.activeProduct"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm"
            @click.self="close"
        >
            <div class="relative w-full max-w-4xl max-h-[92vh] overflow-y-auto bg-white rounded-3xl shadow-2xl border border-slate-200">
                <button
                    type="button"
                    @click="close"
                    class="absolute top-4 end-4 z-10 w-10 h-10 rounded-xl bg-slate-100 hover:bg-[#0D0F13] hover:text-white text-slate-600 flex items-center justify-center cursor-pointer transition-colors"
                >
                    <X class="w-5 h-5" />
                </button>

                <div class="grid md:grid-cols-12 gap-6 p-6 sm:p-8">
                    <!-- Gallery Column -->
                    <div class="md:col-span-6 space-y-3">
                        <div class="aspect-square rounded-2xl bg-[#F6F7F9] border border-slate-100 p-6 flex items-center justify-center overflow-hidden">
                            <img
                                :src="activeImg"
                                :alt="state.activeProduct.name"
                                class="w-full h-full object-contain"
                            />
                        </div>

                        <div
                            v-if="state.activeProduct.display_gallery?.length > 1"
                            class="flex items-center gap-2.5 overflow-x-auto pb-1"
                        >
                            <button
                                v-for="(img, idx) in state.activeProduct.display_gallery"
                                :key="idx"
                                type="button"
                                @click="activeImg = img"
                                class="w-16 h-16 rounded-xl bg-white border-2 p-1.5 shrink-0 cursor-pointer transition-all"
                                :class="
                                    activeImg === img
                                        ? 'border-[#FE831C]'
                                        : 'border-slate-200 hover:border-slate-400'
                                "
                            >
                                <img :src="img" class="w-full h-full object-contain" />
                            </button>
                        </div>
                    </div>

                    <!-- Details Column -->
                    <div class="md:col-span-6 flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-[#E1EBFF] text-[#1C61E7] text-xs font-bold">
                                    {{ state.activeProduct.brand }}
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-xs font-semibold">
                                    {{ state.activeProduct.category?.name }}
                                </span>
                                <span class="flex items-center gap-1 text-xs font-bold text-amber-500 tabular-nums">
                                    <Star class="w-3.5 h-3.5 fill-current" />
                                    {{ state.activeProduct.rating }} ({{ state.activeProduct.reviews_count }})
                                </span>
                            </div>

                            <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] leading-tight">
                                {{ state.activeProduct.name }}
                            </h3>

                            <!-- Price -->
                            <div class="flex items-baseline gap-3">
                                <span class="text-3xl font-extrabold text-[#FE831C] tabular-nums">
                                    {{ formatPrice(state.activeProduct.price) }}
                                </span>
                                <span
                                    v-if="state.activeProduct.sale_price"
                                    class="text-base text-slate-400 line-through tabular-nums"
                                >
                                    {{ formatPrice(state.activeProduct.regular_price) }}
                                </span>
                                <span
                                    v-if="state.activeProduct.discount_percent > 0"
                                    class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-xs font-extrabold tabular-nums"
                                >
                                    -{{ state.activeProduct.discount_percent }}%
                                </span>
                            </div>

                            <!-- Specs -->
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-if="state.activeProduct.servings"
                                    class="px-3 py-1.5 rounded-xl bg-[#F6F7F9] text-xs font-bold text-[#181A20]"
                                >
                                    {{ state.activeProduct.servings }}
                                </span>
                                <span
                                    v-if="state.activeProduct.weight"
                                    class="px-3 py-1.5 rounded-xl bg-[#F6F7F9] text-xs font-bold text-[#181A20]"
                                >
                                    {{ state.activeProduct.weight }}
                                </span>
                                <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold">
                                    {{ t('inStock') }} ({{ state.activeProduct.stock }})
                                </span>
                            </div>

                            <p
                                v-if="state.activeProduct.short_description"
                                class="text-sm text-[#5C6370] leading-relaxed"
                            >
                                {{ state.activeProduct.short_description }}
                            </p>

                            <ul v-if="state.activeProduct.highlights?.length" class="space-y-1.5 pt-1">
                                <li
                                    v-for="(h, idx) in state.activeProduct.highlights"
                                    :key="idx"
                                    class="flex items-center gap-2 text-xs font-semibold text-[#181A20]"
                                >
                                    <CheckCircle2 class="w-4 h-4 text-[#FE831C] shrink-0" />
                                    <span>{{ h }}</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Actions -->
                        <div class="space-y-3 pt-4 border-t border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="flex items-center rounded-xl border border-slate-200 bg-[#F6F7F9] h-12">
                                    <button
                                        type="button"
                                        @click="qty = Math.max(1, qty - 1)"
                                        class="w-10 h-full flex items-center justify-center text-slate-600 hover:text-[#0D0F13] cursor-pointer"
                                    >
                                        <Minus class="w-4 h-4" />
                                    </button>
                                    <span class="w-9 text-center font-extrabold text-sm tabular-nums">{{ qty }}</span>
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
                                    class="flex-1 h-12 rounded-xl bg-[#FE831C] hover:bg-[#E06B0A] text-[#0D0F13] font-extrabold text-sm flex items-center justify-center gap-2 shadow-[0_8px_22px_rgba(254,131,28,0.35)] cursor-pointer transition-all"
                                >
                                    <ShoppingBag class="w-4.5 h-4.5" />
                                    <span>{{ t('addToCart') }} · {{ formatPrice(state.activeProduct.price * qty) }}</span>
                                </button>
                            </div>

                            <a
                                :href="buildWhatsAppOrderUrl(`Hello Nutrition Shop! I want to order: ${state.activeProduct.name} × ${qty} (${state.activeProduct.price * qty} EGP)`)"
                                target="_blank"
                                rel="noopener"
                                class="w-full h-11 rounded-xl bg-[#25D366]/12 hover:bg-[#25D366]/20 text-[#128C7E] font-bold text-xs flex items-center justify-center gap-2 transition-colors"
                            >
                                <MessageCircle class="w-4 h-4" />
                                <span>{{ t('orderWhatsApp') }}</span>
                            </a>

                            <div class="flex items-center justify-between text-[11px] text-[#5C6370] pt-1">
                                <span class="flex items-center gap-1.5">
                                    <ShieldCheck class="w-3.5 h-3.5 text-[#1C61E7]" />
                                    {{ t('authenticBadge') }}
                                </span>
                                <RouterLink
                                    :to="`/product/${state.activeProduct.slug}`"
                                    @click="close"
                                    class="font-extrabold text-[#1C61E7] hover:text-[#FE831C] transition-colors"
                                >
                                    View Full Product Page →
                                </RouterLink>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
