<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EChartBox from '@/Components/Charts/EChartBox.vue';
import { formatCompactIdr, formatIdr, formatPct } from '@/Utils/format';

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
    tooltip: { trigger: 'axis', valueFormatter: v => formatCompactIdr(v) },
    legend: { data: ['Pagu APBD', 'Realisasi Belanja', 'Realisasi Pendapatan'], bottom: 0 },
    grid: { left: 65, right: 20, top: 20, bottom: 45 },
    xAxis: { type: 'category', data: props.multiYearComparison.map(y => `TA ${y.year}`) },
    yAxis: { type: 'value', axisLabel: { formatter: v => `${(v / 1e12).toFixed(1)} T` } },
    series: [
        { name: 'Pagu APBD', type: 'bar', data: props.multiYearComparison.map(y => Number(y.budget_total)), itemStyle: { color: '#142D4E' } },
        { name: 'Realisasi Belanja', type: 'bar', data: props.multiYearComparison.map(y => Number(y.realization_total)), itemStyle: { color: '#2563EB' } },
        { name: 'Realisasi Pendapatan', type: 'bar', data: props.multiYearComparison.map(y => Number(y.revenue_realization)), itemStyle: { color: '#16A34A' } },
    ],
}));
</script>

<template>
    <Head title="Analitik Lanjutan" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Analitik Tren, Deviasi &amp; Perbandingan</h1>
                <p class="text-sm text-slate-600">Analisis komparatif lintas tahun, antarversi anggaran, dan kinerja penyerapan OPD.</p>
            </div>
            <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
            </select>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#142D4E]">Perbandingan Kinerja Fiskal Lintas Tahun</h2>
            <EChartBox :option="multiYearOption" height="320px" class="mt-3" />
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#142D4E]">Perbandingan Antarversi Anggaran (TA {{ selectedYear }})</h2>
            <div tabindex="0" role="region" aria-label="Tabel perbandingan versi anggaran" class="table-wrapper mt-3 rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold">OPD</th>
                            <th v-for="v in versionComparison.versions" :key="v.id" class="px-4 py-3 text-right font-semibold">{{ v.version_code }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in versionComparison.items" :key="row.opd_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-xs">{{ row.opd_code }}</td>
                            <td class="px-4 py-2 font-medium">{{ row.opd_name }}</td>
                            <td v-for="v in versionComparison.versions" :key="v.id" class="px-4 py-2 text-right tabular-nums">
                                {{ formatIdr(row.versions[v.version_code] || 0) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#142D4E]">Deviasi &amp; Peringkat Kinerja Seluruh OPD</h2>
            <div tabindex="0" role="region" aria-label="Tabel kinerja seluruh OPD" class="table-wrapper mt-3 rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">OPD</th>
                            <th class="px-4 py-3 text-right font-semibold">Pagu</th>
                            <th class="px-4 py-3 text-right font-semibold">Realisasi</th>
                            <th class="px-4 py-3 text-right font-semibold">Deviasi (Sisa)</th>
                            <th class="px-4 py-3 text-right font-semibold">Serapan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="o in opdPerformance" :key="o.opd_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-medium">{{ o.opd_code }} — {{ o.opd_name }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ formatIdr(o.budget_total) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ formatIdr(o.realization_total) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums text-amber-800">{{ formatIdr(o.remaining_budget) }}</td>
                            <td class="px-4 py-2 text-right font-semibold text-[#142D4E]">{{ formatPct(o.realization_percentage) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
