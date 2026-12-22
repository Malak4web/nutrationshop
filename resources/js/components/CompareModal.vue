<script setup>
import { X, ShoppingBag, Trash2 } from 'lucide-vue-next';
import { useStore } from '../store/useStore';

const { state, t, formatPrice, compareProducts, toggleCompare, addToCart } = useStore();
</script>

<template>
    <Transition name="fade">
        <div
            v-if="state.compareOpen"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm"
            @click.self="state.compareOpen = false"
        >
            <div class="w-full max-w-4xl max-h-[88vh] overflow-y-auto bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 sm:p-8">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-[#0D0F13] uppercase">
                            Side-by-Side Supplement Compare
                        </h3>
                        <p class="text-xs text-[#5C6370]">Compare up to 3 formulas by price, servings, and savings.</p>
                    </div>
                    <button
                        type="button"
                        @click="state.compareOpen = false"
                        class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-[#0D0F13] hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <div v-if="compareProducts.length === 0" class="py-12 text-center text-sm text-[#5C6370]">
                    Click the compare icon on any 2–3 products in the catalog to inspect them side-by-side here.
                </div>

                <div v-else class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div
                        v-for="item in compareProducts"
                        :key="item.id"
                        class="rounded-2xl border border-slate-200 p-4 flex flex-col justify-between gap-4"
                    >
                        <div>
                            <div class="flex justify-end mb-2">
                                <button
                                    type="button"
                                    @click="toggleCompare(item.id)"
                                    class="text-slate-400 hover:text-rose-500 cursor-pointer"
                                >
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                            <div class="aspect-square rounded-xl bg-[#F6F7F9] p-4 mb-3 flex items-center justify-center">
                                <img :src="item.display_image" :alt="item.name" class="w-full h-full object-contain" />
                            </div>
                            <div class="text-[11px] font-bold text-[#1C61E7] uppercase">{{ item.brand }}</div>
                            <div class="font-bold text-sm text-[#0D0F13] mt-0.5 line-clamp-2 min-h-[2.5rem]">
                                {{ item.name }}
                            </div>

                            <dl class="mt-3 pt-3 border-t border-slate-100 space-y-2 text-xs">
                                <div class="flex justify-between">
                                    <dt class="text-slate-500">Price</dt>
                                    <dd class="font-extrabold text-[#FE831C] tabular-nums">{{ formatPrice(item.price) }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-500">Category</dt>
                                    <dd class="font-semibold">{{ item.category?.name }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-500">Servings</dt>
                                    <dd class="font-semibold">{{ item.servings || '—' }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-500">Weight</dt>
                                    <dd class="font-semibold">{{ item.weight || '—' }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-slate-500">Savings</dt>
                                    <dd class="font-bold text-emerald-600 tabular-nums">
                                        {{ item.discount_percent > 0 ? `-${item.discount_percent}% (${formatPrice(item.savings_amount)})` : 'Regular' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <button
                            type="button"
                            @click="addToCart(item, 1, true); state.compareOpen = false"
                            class="w-full h-10 rounded-xl bg-[#0D0F13] hover:bg-[#FE831C] hover:text-[#0D0F13] text-white font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer transition-colors"
                        >
                            <ShoppingBag class="w-3.5 h-3.5" />
                            <span>{{ t('addToCart') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>
