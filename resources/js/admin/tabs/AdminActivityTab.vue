<script setup>
import { ref, computed } from 'vue';
import { Search, History } from 'lucide-vue-next';
import { useAdminStore } from '../useAdminStore';

const { adminState, t } = useAdminStore();
const search = ref('');

const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) return adminState.activityLogs || [];
    return (adminState.activityLogs || []).filter((l) =>
        String(l.description || '').toLowerCase().includes(q) ||
        String(l.admin_name || '').toLowerCase().includes(q) ||
        String(l.action || '').toLowerCase().includes(q)
    );
});
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-display font-extrabold text-lg text-[#0D0F13] flex items-center gap-2">
                <History class="w-5 h-5 text-[#FE831C]" />
                <span>{{ t('سجل النشاطات والعمليات (Audit Log)', 'Admin Audit & Activity Log') }}</span>
            </h3>
            <div class="relative w-64">
                <Search class="w-4 h-4 text-slate-400 absolute start-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                    v-model="search"
                    type="text"
                    :placeholder="t('بحث بالموظف أو العملية...', 'Search staff or action...')"
                    class="w-full h-9 ps-9 pe-3 rounded-xl bg-white border border-slate-200 text-xs"
                />
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100">
            <div v-if="!filtered.length" class="p-8 text-center text-xs text-slate-400">
                {{ t('لا توجد سجلات نشاط مطابقة.', 'No activity logs found.') }}
            </div>
            <div v-for="log in filtered" :key="log.id" class="p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="space-y-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-[#0D0F13] text-[#FE831C] text-[10px] font-extrabold">{{ log.action }}</span>
                        <span class="font-bold text-[#0D0F13]">{{ log.description }}</span>
                    </div>
                    <div class="text-[11px] text-slate-500">
                        {{ t('بواسطة:', 'By:') }} <strong>{{ log.admin_name }}</strong>
                        <span v-if="log.ip_address"> · IP: {{ log.ip_address }}</span>
                    </div>
                </div>
                <div class="text-[11px] text-slate-400 tabular-nums shrink-0">
                    {{ new Date(log.created_at).toLocaleString() }}
                </div>
            </div>
        </div>
    </div>
</template>
