<script setup>
import { ref, computed } from 'vue';
import { Search, Download, Trash2, Copy } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t, can, deleteSubscriber, exportCsv, notify } = useAdminStore();
const search = ref('');

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return adminState.subscribers || [];
    return (adminState.subscribers || []).filter((s) =>
        String(s.contact || '').toLowerCase().includes(q) || String(s.goal || '').toLowerCase().includes(q)
    );
});

const copyContact = (contact) => {
    navigator.clipboard?.writeText(contact);
    notify(t('تم النسخ', 'Copied to clipboard'));
};

const exportSubscribersCsv = () => {
    exportCsv(
        `vip-subscribers-${new Date().toISOString().slice(0, 10)}.csv`,
        ['Contact', 'Goal', 'Joined Date'],
        filtered.value.map((s) => [s.contact, s.goal || '', new Date(s.created_at).toLocaleString()])
    );
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="relative w-64">
                <Search class="w-4 h-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    v-model="search"
                    type="text"
                    :placeholder="t('بحث بالرقم أو الإيميل...', 'Search phone or email...')"
                    class="w-full h-9 ps-9 pe-3 rounded-xl bg-white border border-slate-200 text-xs"
                />
            </div>
            <button
                type="button"
                @click="exportSubscribersCsv"
                class="h-9 px-3.5 rounded-xl bg-white border border-slate-200 hover:border-[#0D0F13] text-xs font-bold flex items-center gap-1.5 cursor-pointer"
            >
                <Download class="w-3.5 h-3.5 text-[#1C61E7]" />
                <span>{{ t('تصدير CSV', 'Export CSV') }}</span>
            </button>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
            <div v-if="!filtered.length" class="p-8 text-center text-xs text-slate-400">
                {{ t('لا يوجد مشتركين في نادي VIP بعد.', 'No VIP Club subscribers yet.') }}
            </div>
            <div v-for="sub in filtered" :key="sub.id" class="p-4 flex items-center justify-between gap-3 text-xs">
                <div>
                    <div class="font-bold text-[#0D0F13]" dir="ltr">{{ sub.contact }}</div>
                    <div class="text-[11px] text-slate-400">
                        {{ sub.goal ? `${sub.goal} · ` : '' }}{{ new Date(sub.created_at).toLocaleString() }}
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        @click="copyContact(sub.contact)"
                        class="h-8 w-8 rounded-lg bg-[#F3F5F8] hover:bg-[#0D0F13] hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Copy class="w-3.5 h-3.5" />
                    </button>
                    <button
                        v-if="can('subscribers.manage')"
                        type="button"
                        @click="deleteSubscriber(sub)"
                        class="h-8 w-8 rounded-lg bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white flex items-center justify-center cursor-pointer transition-colors"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
