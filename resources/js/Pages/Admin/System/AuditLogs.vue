<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDateTime } from '@/Utils/format';

defineProps({ logs: Object });

const actionFilter = ref('');

function filterLogs() {
    router.get('/admin/audit-logs', { action: actionFilter.value || undefined }, { preserveState: true });
}
</script>

<template>
    <Head title="Audit Trail" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Audit Trail Aktivitas Sistem</h1>
                <p class="text-sm text-slate-600">Rekam jejak autentikasi, persetujuan, koreksi realisasi, impor, publikasi, dan perubahan hak akses.</p>
            </div>
            <div class="flex items-center gap-2">
                <input v-model="actionFilter" type="text" placeholder="Filter action (mis. IMPORT_POSTED)" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @keyup.enter="filterLogs" />
                <button type="button" class="rounded-lg bg-[#142D4E] px-3.5 py-2 text-xs font-semibold text-white" @click="filterLogs">Filter</button>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Log audit sistem" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Waktu</th>
                            <th class="px-4 py-3 text-left font-semibold">Pelaku</th>
                            <th class="px-4 py-3 text-left font-semibold">Aksi</th>
                            <th class="px-4 py-3 text-left font-semibold">Entitas</th>
                            <th class="px-4 py-3 text-left font-semibold">Ringkasan / Alasan</th>
                            <th class="px-4 py-3 text-left font-semibold">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-600">{{ formatDateTime(log.created_at) }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ log.user?.email || 'Sistem/Anonim' }}</td>
                            <td class="px-4 py-2.5 font-mono font-semibold text-[#142D4E]">{{ log.action }}</td>
                            <td class="px-4 py-2.5">{{ log.entity_type }} <span v-if="log.entity_id" class="font-mono text-[10px] text-slate-500">({{ log.entity_id.slice(0, 8) }})</span></td>
                            <td class="px-4 py-2.5 max-w-md truncate text-slate-600">{{ log.reason || JSON.stringify(log.after_data || log.before_data || '-') }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-500">{{ log.ip_address || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="logs.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-xs">
                <Link v-for="link in logs.links" :key="link.label" :href="link.url || '#'" :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>
    </AdminLayout>
</template>
