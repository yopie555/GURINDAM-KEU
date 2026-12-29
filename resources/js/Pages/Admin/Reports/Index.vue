<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/Composables/useAuth';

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
</script>

<template>
    <Head title="Laporan Keuangan" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Laporan &amp; Ekspor Data</h1>
                <p class="text-sm text-slate-600">{{ report.title }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select v-model="type" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="reloadReport">
                    <option value="opd">Laporan Kinerja OPD</option>
                    <option value="apbd">Laporan Ringkasan APBD</option>
                    <option value="realization">Laporan Realisasi Bulanan</option>
                    <option value="revenue">Laporan Pendapatan Daerah</option>
                </select>
                <select v-model="year" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="reloadReport">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="opdId" class="max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="reloadReport">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.short_name || o.name }}</option>
                </select>
                <template v-if="hasPermission('report.export')">
                    <a :href="exportUrl('xlsx')" class="inline-flex items-center gap-1.5 rounded-lg bg-[#16A34A] px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                        <Download class="h-3.5 w-3.5" />Ekspor XLSX
                    </a>
                    <a :href="exportUrl('csv')" class="inline-flex items-center gap-1.5 rounded-lg bg-[#142D4E] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#1e3f6b]">
                        <Download class="h-3.5 w-3.5" />Ekspor CSV
                    </a>
                </template>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Tabel laporan keuangan" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th v-for="col in report.columns" :key="col" class="px-4 py-3 text-left font-semibold">{{ col }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(row, idx) in report.rows" :key="idx" class="hover:bg-slate-50">
                            <td v-for="(cell, cIdx) in row" :key="cIdx" class="px-4 py-2.5 tabular-nums">{{ cell }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
