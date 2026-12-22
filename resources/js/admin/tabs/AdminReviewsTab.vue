<script setup>
import { Star, CheckCircle2, EyeOff, Trash2, ShieldCheck } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t, can, updateReview, deleteReview } = useAdminStore();

const handleDelete = async (r) => {
    if (!confirm(t('هل تريد حذف هذا التقييم؟', 'Delete this review?'))) return;
    await deleteReview(r);
};
</script>

<template>
    <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
        <div v-if="!adminState.reviews.length" class="p-10 text-center text-xs text-slate-400">
            {{ t('لا توجد تقييمات منتجات مسجلة بعد.', 'No customer reviews submitted yet.') }}
        </div>
        <div v-for="rev in adminState.reviews" :key="rev.id" class="p-4 flex flex-wrap items-start justify-between gap-4 text-xs">
            <div class="space-y-1 max-w-2xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-extrabold text-[#0D0F13]">{{ rev.author_name }}</span>
                    <span class="text-slate-400">· {{ rev.city || 'Egypt' }}</span>
                    <span class="inline-flex items-center gap-0.5 text-amber-500 font-extrabold">
                        <Star class="w-3.5 h-3.5 fill-amber-400" />
                        <span>{{ rev.rating }}/5</span>
                    </span>
                    <span v-if="rev.product?.name" class="px-2 py-0.5 rounded bg-[#F3F5F8] text-slate-700 font-bold text-[10px]">
                        {{ rev.product.name }}
                    </span>
                </div>
                <div v-if="rev.title" class="font-bold text-[#0D0F13]">{{ rev.title }}</div>
                <p class="text-slate-600 leading-relaxed">{{ rev.body }}</p>
                <div class="text-[10px] text-slate-400">{{ new Date(rev.created_at).toLocaleString() }}</div>
            </div>

            <div v-if="can('reviews.manage')" class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="updateReview(rev, { is_approved: !rev.is_approved })"
                    class="h-8 px-2.5 rounded-lg font-bold flex items-center gap-1 cursor-pointer"
                    :class="rev.is_approved ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'"
                >
                    <CheckCircle2 v-if="rev.is_approved" class="w-3.5 h-3.5" />
                    <EyeOff v-else class="w-3.5 h-3.5" />
                    <span>{{ rev.is_approved ? t('معتمد', 'Approved') : t('مخفي', 'Hidden') }}</span>
                </button>
                <button
                    type="button"
                    @click="updateReview(rev, { is_verified: !rev.is_verified })"
                    class="h-8 px-2.5 rounded-lg font-bold flex items-center gap-1 cursor-pointer"
                    :class="rev.is_verified ? 'bg-[#E1EBFF] text-[#1C61E7]' : 'bg-slate-100 text-slate-500'"
                >
                    <ShieldCheck class="w-3.5 h-3.5" />
                    <span>{{ t('موثّق', 'Verified') }}</span>
                </button>
                <button
                    type="button"
                    @click="handleDelete(rev)"
                    class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                >
                    <Trash2 class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>
