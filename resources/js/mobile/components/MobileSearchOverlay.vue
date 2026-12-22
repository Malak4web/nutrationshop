<script setup>
import { ref, computed } from 'vue';
import { useRouter } from 'vue-router';
import { Search, X, Plus, TrendingUp } from 'lucide-vue-next';
import { useStore } from '../../store/useStore';

const props = defineProps({
    open: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const router = useRouter();
const { state, formatPrice, addToCart } = useStore();

const query = ref('');

const trendingTags = ['Gold Iso', 'Creatine', 'Total War', 'Animal Cuts', 'Azgard', 'Mass', 'Omega'];

const results = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (q.length < 1) return [];
    return state.products
        .filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.brand && p.brand.toLowerCase().includes(q)) ||
                (p.category?.name && p.category.name.toLowerCase().includes(q))
        )
        .slice(0, 12);
});

const goProduct = (slug) => {
    emit('close');
    router.push(`/product/${slug}`);
};

const submitSearch = () => {
    emit('close');
    router.push({ path: '/shop', query: query.value.trim() ? { q: query.value.trim() } : {} });
};
</script>

<template>
    <Transition name="fade">
        <div v-if="open" class="fixed inset-0 z-50 bg-[#F6F7F9] flex flex-col">
            <!-- Native Search Top Bar -->
            <div class="bg-white px-4 py-3 border-b border-slate-100 flex items-center gap-2.5">
                <div class="relative flex-1">
                    <Search class="w-4.5 h-4.5 text-slate-400 absolute start-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="query"
                        type="text"
                        autofocus
                        :placeholder="state.lang === 'ar' ? 'ابحث عن واي، كرياتين، براند...' : 'Search Whey, Creatine, Brands...'"
                        @keydown.enter="submitSearch"
                        class="w-full h-11 ps-10 pe-9 rounded-2xl bg-[#F2F4F8] text-sm font-medium text-[#0D0F13] focus:outline-none focus:ring-2 focus:ring-[#FE831C]"
                    />
                    <button
                        v-if="query"
                        type="button"
                        @click="query = ''"
                        class="absolute end-3 top-1/2 -translate-y-1/2 text-slate-400"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="text-xs font-bold text-[#1C61E7] px-2 py-2"
                >
                    {{ state.lang === 'ar' ? 'إلغاء' : 'Cancel' }}
                </button>
            </div>

            <!-- Body -->
            <div class="flex-1 overflow-y-auto p-4 space-y-5">
                <!-- Trending Searches -->
                <div v-if="!query" class="space-y-3">
                    <div class="flex items-center gap-1.5 text-xs font-extrabold text-[#5C6370]">
                        <TrendingUp class="w-3.5 h-3.5 text-[#FE831C]" />
                        <span>{{ state.lang === 'ar' ? 'الأكثر بحثاً' : 'Trending Searches' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="tag in trendingTags"
                            :key="tag"
                            type="button"
                            @click="query = tag"
                            class="px-3.5 py-2 rounded-full bg-white border border-slate-200 text-xs font-bold text-[#0D0F13] active:scale-95 transition-transform"
                        >
                            {{ tag }}
                        </button>
                    </div>
                </div>

                <!-- Live Results -->
                <div v-else-if="results.length" class="space-y-2.5">
                    <div class="text-xs font-bold text-[#5C6370]">
                        {{ results.length }} {{ state.lang === 'ar' ? 'نتيجة' : 'matches' }}
                    </div>
                    <div
                        v-for="item in results"
                        :key="item.id"
                        class="bg-white rounded-2xl p-2.5 flex items-center gap-3 shadow-xs border border-slate-100"
                    >
                        <button
                            type="button"
                            @click="goProduct(item.slug)"
                            class="flex items-center gap-3 flex-1 min-w-0 text-start"
                        >
                            <img
                                :src="item.display_image"
                                class="w-13 h-13 rounded-xl shrink-0"
                                :class="item.display_image?.includes('/images/studio/') ? 'object-cover bg-[#0D0F13]' : 'object-contain bg-[#F6F7F9] p-1'"
                            />
                            <div class="min-w-0">
                                <div dir="ltr" class="text-xs font-bold text-[#0D0F13] rtl:text-right truncate">{{ item.name }}</div>
                                <div class="text-xs font-extrabold text-[#FE831C] mt-0.5 tabular-nums">{{ formatPrice(item.price) }}</div>
                            </div>
                        </button>
                        <button
                            type="button"
                            @click="addToCart(item, 1, false)"
                            class="w-9 h-9 rounded-full bg-[#FE831C] text-[#0D0F13] flex items-center justify-center shrink-0 active:scale-90"
                        >
                            <Plus class="w-4.5 h-4.5 stroke-[2.5]" />
                        </button>
                    </div>
                </div>

                <div v-else class="py-16 text-center text-sm font-semibold text-[#5C6370]">
                    {{ state.lang === 'ar' ? 'لا توجد منتجات مطابقة لبحثك' : 'No matching supplements found' }}
                </div>
            </div>
        </div>
    </Transition>
</template>
