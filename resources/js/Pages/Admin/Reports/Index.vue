<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, Printer } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { useAuth } from '@/Composables/useAuth';
import { formatDateTime } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    selectedType: String,
    selectedOpdId: String,
    opds: Array,
    report: Object,
});

const { hasPermission } = useAuth();
const year = ref(props.selectedYear);
const type = ref(props.selectedType);
const opdId = ref(props.selectedOpdId || '');

function reloadReport() {
    router.get('/admin/reports', {
        fiscal_year: year.value,
        type: type.value,
        opd_id: opdId.value || undefined,
    });
}

function exportUrl(format) {
    const params = new URLSearchParams({ fiscal_year: year.value, format });
    if (opdId.value) params.set('opd_id', opdId.value);
    return `/api/v1/reports/${type.value}/export?${params.toString()}`;
}

function printReport() {
    window.print();
}
</script>

<template>
    <Head title="Laporan Keuangan" />
    <AdminLayout>
        <!-- Print Header (visible on print/PDF) -->
        <div class="print-only mb-4 border-b-2 border-[#0B1F3A] pb-3">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-600">GURINDAM-KEU — Pemerintah Kota Tanjungpinang</p>
            <h1 class="text-xl font-bold text-[#0B1F3A]">{{ report.title }}</h1>
            <p class="text-xs text-slate-600">Dicetak pada: {{ formatDateTime(report.generated_at) }}</p>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-4 no-print">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Laporan &amp; Ekspor Data</h1>
                <p class="text-[13px] text-slate-600">
                    {{ report.title }} &bull; Dibuat: <strong>{{ formatDateTime(report.generated_at) }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select v-model="type" aria-label="Jenis laporan" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="reloadReport">
                    <option value="opd">Laporan Kinerja OPD</option>
                    <option value="apbd">Laporan Ringkasan APBD</option>
                    <option value="realization">Laporan Realisasi Bulanan</option>
                    <option value="revenue">Laporan Pendapatan Daerah</option>
                </select>
                <select v-model="year" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="reloadReport">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="opdId" aria-label="Filter OPD" class="min-h-10 max-w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="reloadReport">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.short_name || o.name }}</option>
                </select>
                <button type="button" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-[#0B1F3A] hover:bg-slate-50" @click="printReport">
                    <Printer class="h-4 w-4 text-[#0E9A6B]" aria-hidden="true" />Cetak / PDF
                </button>
                <template v-if="hasPermission('report.export')">
                    <a :href="exportUrl('xlsx')" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#0b825a]">
                        <Download class="h-4 w-4" aria-hidden="true" />Ekspor XLSX
                    </a>
                    <a :href="exportUrl('csv')" class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-[#0B1F3A] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#132f57]">
                        <Download class="h-4 w-4" aria-hidden="true" />Ekspor CSV
                    </a>
                </template>
            </div>
        </div>

        <div v-if="report.rows?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Tabel laporan keuangan" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th v-for="col in report.columns" :key="col" class="px-4 py-3 text-left font-bold whitespace-nowrap">{{ col }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(row, idx) in report.rows" :key="idx" class="hover:bg-slate-50">
                            <td
                                v-for="(cell, cIdx) in row"
                                :key="cIdx"
                                :class="['px-4 py-2.5 tabular-nums', cIdx === 0 ? 'sticky-col font-mono text-xs' : '', cIdx >= 2 ? 'whitespace-nowrap font-medium' : '']"
                            >
                                {{ cell }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot v-if="report.totals" class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td v-for="(cell, tIdx) in report.totals" :key="tIdx" class="px-4 py-3 tabular-nums whitespace-nowrap">{{ cell }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <EmptyState v-else pose="berhitung" title="Laporan belum memiliki data" description="Pilih tahun anggaran atau jenis laporan yang lain." />
    </AdminLayout>
</template>
