<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EChartBox from '@/Components/Charts/EChartBox.vue';
import { formatIdr, formatPct } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    overview: Object,
    monthlyTrend: Array,
    opdPerformance: Array,
    multiYearComparison: Array,
    versionComparison: Object,
});

function changeYear(e) {
    router.get('/admin/analytics', { fiscal_year: e.target.value });
}

const multiYearOption = computed(() => ({
    tooltip: { trigger: 'axis', valueFormatter: (v) => formatIdr(v) },
    legend: {
        data: ['Pagu APBD', 'Realisasi Belanja', 'Realisasi Pendapatan'],
        bottom: 0,
        textStyle: { fontSize: 12, color: '#334155' },
    },
    grid: { left: 75, right: 24, top: 20, bottom: 52 },
    xAxis: { type: 'category', data: props.multiYearComparison.map((y) => `TA ${y.year}`), axisLabel: { fontSize: 12 } },
    yAxis: {
        type: 'value',
        min: 0,
        axisLabel: { fontSize: 12, formatter: (v) => `${(v / 1e12).toFixed(1)} T` },
    },
    series: [
        { name: 'Pagu APBD', type: 'bar', data: props.multiYearComparison.map((y) => Number(y.budget_total)), itemStyle: { color: '#0B1F3A', borderRadius: [4, 4, 0, 0] } },
        { name: 'Realisasi Belanja', type: 'bar', data: props.multiYearComparison.map((y) => Number(y.realization_total)), itemStyle: { color: '#0E9A6B', borderRadius: [4, 4, 0, 0] } },
        { name: 'Realisasi Pendapatan', type: 'bar', data: props.multiYearComparison.map((y) => Number(y.revenue_realization)), itemStyle: { color: '#D4A72C', borderRadius: [4, 4, 0, 0] } },
    ],
}));

const totalOpdBudget = computed(() => props.opdPerformance.reduce((a, o) => a + Number(o.budget_total || 0), 0));
const totalOpdReal = computed(() => props.opdPerformance.reduce((a, o) => a + Number(o.realization_total || 0), 0));
const totalOpdPct = computed(() => (totalOpdBudget.value > 0 ? (totalOpdReal.value / totalOpdBudget.value) * 100 : 0));
</script>

<template>
    <Head title="Analitik Lanjutan" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Analitik Tren, Deviasi &amp; Perbandingan</h1>
                <p class="text-[13px] text-slate-600">Analisis komparatif lintas tahun, antarversi anggaran, dan kinerja penyerapan OPD.</p>
            </div>
            <select :value="selectedYear" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold" @change="changeYear">
                <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
            </select>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">Perbandingan Kinerja Fiskal Lintas Tahun (Skala Nol)</h2>
            <EChartBox :option="multiYearOption" height="340px" class="mt-3" />
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">Perbandingan Antarversi Anggaran (TA {{ selectedYear }})</h2>
            <div role="region" aria-label="Tabel perbandingan versi anggaran" class="table-scroll mt-3 rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Kode</th>
                            <th class="px-4 py-3 text-left font-bold">OPD</th>
                            <th v-for="v in versionComparison.versions" :key="v.id" class="px-4 py-3 text-right font-bold whitespace-nowrap">{{ v.version_code }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in versionComparison.items" :key="row.opd_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-xs sticky-col">{{ row.opd_code }}</td>
                            <td class="px-4 py-2 font-semibold text-[#0B1F3A]" :title="row.opd_name">{{ row.opd_name }}</td>
                            <td v-for="v in versionComparison.versions" :key="v.id" class="px-4 py-2 text-right tabular-nums whitespace-nowrap">
                                {{ formatIdr(row.versions[v.version_code] || 0) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">Deviasi &amp; Peringkat Kinerja Seluruh OPD</h2>
            <div role="region" aria-label="Tabel kinerja seluruh OPD" class="table-scroll mt-3 rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">OPD</th>
                            <th class="px-4 py-3 text-right font-bold">Pagu</th>
                            <th class="px-4 py-3 text-right font-bold">Realisasi</th>
                            <th class="px-4 py-3 text-right font-bold">Deviasi (Sisa)</th>
                            <th class="px-4 py-3 text-right font-bold">Serapan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="o in opdPerformance" :key="o.opd_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 sticky-col font-semibold text-[#0B1F3A] max-w-xs truncate" :title="o.opd_name">{{ o.opd_code }} — {{ o.opd_name }}</td>
                            <td class="px-4 py-2 text-right tabular-nums whitespace-nowrap">{{ formatIdr(o.budget_total) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums whitespace-nowrap">{{ formatIdr(o.realization_total) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums text-[#9c7610] whitespace-nowrap">{{ formatIdr(o.remaining_budget) }}</td>
                            <td class="px-4 py-2 text-right font-bold text-[#0E9A6B] whitespace-nowrap">{{ formatPct(o.realization_percentage) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td class="px-4 py-3">TOTAL ({{ opdPerformance.length }} OPD)</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalOpdBudget) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalOpdReal) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalOpdBudget - totalOpdReal) }}</td>
                            <td class="px-4 py-3 text-right text-[#0E9A6B] whitespace-nowrap">{{ formatPct(totalOpdPct) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
