<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { formatDateTime, translateAuditAction } from '@/Utils/format';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    users: Array,
    logs: Object,
});

const actionFilter = ref(props.filters?.action || '');
const userIdFilter = ref(props.filters?.user_id || '');
const startDate = ref(props.filters?.start_date || '');
const endDate = ref(props.filters?.end_date || '');

function filterLogs() {
    router.get('/admin/audit-logs', {
        action: actionFilter.value || undefined,
        user_id: userIdFilter.value || undefined,
        start_date: startDate.value || undefined,
        end_date: endDate.value || undefined,
    }, { preserveState: true });
}

function exportCsvUrl() {
    const p = new URLSearchParams();
    if (actionFilter.value) p.set('action', actionFilter.value);
    if (userIdFilter.value) p.set('user_id', userIdFilter.value);
    if (startDate.value) p.set('start_date', startDate.value);
    if (endDate.value) p.set('end_date', endDate.value);
    return `/api/v1/audit-logs/export?${p.toString()}`;
}

function humanizeDetail(log) {
    if (log.reason) return log.reason;
    const data = log.after_data || log.before_data;
    if (!data || typeof data !== 'object') return '-';
    return Object.entries(data)
        .map(([k, v]) => `${k}: ${typeof v === 'object' ? JSON.stringify(v) : v}`)
        .join(' • ');
}
</script>

<template>
    <Head title="Jejak Audit" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Jejak Audit Aktivitas Sistem</h1>
                <p class="text-[13px] text-slate-600">Rekam jejak autentikasi, persetujuan, koreksi realisasi, impor, publikasi, dan perubahan hak akses.</p>
            </div>
            <a :href="exportCsvUrl()" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-[#0B1F3A] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#132f57]">
                <Download class="h-4 w-4 text-[#D4A72C]" aria-hidden="true" />Ekspor CSV
            </a>
        </div>

        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="filterLogs">
                <div class="relative flex-1 min-w-44">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="actionFilter" type="search" aria-label="Filter aksi" placeholder="Cari aksi (mis. LOGIN, IMPORT)..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="userIdFilter" aria-label="Filter pelaku" class="min-h-10 max-w-56 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    <option value="">Semua Pengguna</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }} ({{ u.email }})</option>
                </select>
                <input v-model="startDate" type="date" aria-label="Tanggal mulai" class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
                <input v-model="endDate" type="date" aria-label="Tanggal akhir" class="min-h-10 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
                <button type="submit" class="min-h-10 rounded-lg bg-[#0E9A6B] px-4 py-1.5 text-sm font-semibold text-white">Filter</button>
            </form>
        </search>

        <div v-if="logs.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Log audit sistem" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                    <thead class="bg-slate-50 text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Waktu (WIB)</th>
                            <th class="px-4 py-3 text-left font-bold">Pelaku</th>
                            <th class="px-4 py-3 text-left font-bold">Aksi</th>
                            <th class="px-4 py-3 text-left font-bold">Entitas</th>
                            <th class="px-4 py-3 text-left font-bold">Ringkasan / Alasan</th>
                            <th class="px-4 py-3 text-left font-bold">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 whitespace-nowrap text-slate-700 sticky-col">{{ formatDateTime(log.created_at) }}</td>
                            <td class="px-4 py-2.5 font-semibold text-[#0B1F3A] whitespace-nowrap">{{ log.user?.email || 'Sistem/Anonim' }}</td>
                            <td class="px-4 py-2.5 font-semibold text-[#0E9A6B] whitespace-nowrap">
                                {{ translateAuditAction(log.action) }}
                            </td>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ log.entity_type }} <span v-if="log.entity_id" class="font-mono text-xs text-slate-500">({{ log.entity_id.slice(0, 8) }})</span></td>
                            <td class="px-4 py-2.5 max-w-md truncate text-slate-600" :title="humanizeDetail(log)">{{ humanizeDetail(log) }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ log.ip_address || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="logs.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-[13px]">
                <Link v-for="link in logs.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <EmptyState
            v-else
            pose="berhitung"
            title="Tidak ada catatan audit ditemukan"
            description="Tidak ada aktivitas yang cocok dengan filter pengguna, aksi, atau rentang tanggal yang dipilih."
        />
    </AdminLayout>
</template>
