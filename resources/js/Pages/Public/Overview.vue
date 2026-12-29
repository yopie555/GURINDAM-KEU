<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, FileText, Landmark, TrendingUp, Wallet, Building2 } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KpiCard from '@/Components/KPI/KpiCard.vue';
import EChartBox from '@/Components/Charts/EChartBox.vue';
import { formatCompactIdr, formatDateTime, formatIdr, formatPct } from '@/Utils/format';

const props = defineProps({
    years: { type: Array, default: () => [] },
    selectedYear: { type: Number, default: 2026 },
    publication: { type: Object, default: null },
    overview: { type: Object, default: null },
    revenue: { type: Array, default: () => [] },
    expenditure: { type: Array, default: () => [] },
    monthlyTrend: { type: Array, default: () => [] },
    opdSummary: { type: Array, default: () => [] },
    publishedReports: { type: Array, default: () => [] },
});

function changeYear(e) {
    router.get('/', { year: e.target.value }, { preserveState: true });
}

const trendChartOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    legend: { data: ['Realisasi Belanja', 'Realisasi Pendapatan'], bottom: 0 },
    grid: { left: 55, right: 20, top: 20, bottom: 45 },
    xAxis: { type: 'category', data: props.monthlyTrend.map(m => m.label) },
    yAxis: {
        type: 'value',
        axisLabel: { formatter: (v) => (v / 1e9).toFixed(0) + ' M' },
    },
    series: [
        {
            name: 'Realisasi Belanja',
            type: 'bar',
            data: props.monthlyTrend.map(m => Number(m.expenditure)),
            itemStyle: { color: '#2563EB', borderRadius: [4, 4, 0, 0] },
        },
        {
            name: 'Realisasi Pendapatan',
            type: 'line',
            smooth: true,
            data: props.monthlyTrend.map(m => Number(m.revenue)),
            itemStyle: { color: '#16A34A' },
        },
    ],
}));

const topOpdChartOption = computed(() => {
    const top10 = [...props.opdSummary].slice(0, 10).reverse();
    return {
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        grid: { left: 120, right: 30, top: 15, bottom: 25 },
        xAxis: { type: 'value', max: 100, axisLabel: { formatter: '{value}%' } },
        yAxis: { type: 'category', data: top10.map(o => o.short_name || o.opd_code) },
        series: [
            {
                name: 'Serapan (%)',
                type: 'bar',
                data: top10.map(o => o.realization_percentage),
                itemStyle: { color: '#142D4E', borderRadius: [0, 4, 4, 0] },
            },
        ],
    };
});
</script>

<template>
    <Head title="Portal Transparansi Keuangan Daerah" />

    <PublicLayout>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Ringkasan Transparansi APBD &amp; Realisasi</h1>
                <p v-if="publication" class="mt-1 text-sm text-slate-600">
                    {{ publication.title }} &bull; Versi {{ publication.version }} &bull; Terbit: {{ formatDateTime(publication.published_at) }}
                </p>
                <p v-else class="mt-1 text-sm text-amber-700">Belum ada snapshot publikasi yang diterbitkan untuk tahun ini.</p>
            </div>

            <div class="flex items-center gap-2">
                <label for="pub-year" class="text-xs font-semibold text-slate-600">Tahun Anggaran:</label>
                <select
                    id="pub-year"
                    :value="selectedYear"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-[#142D4E]"
                    @change="changeYear"
                >
                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                </select>
            </div>
        </div>

        <template v-if="overview">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard title="Total Belanja APBD" :value="formatCompactIdr(overview.budget_total)" :subtitle="formatIdr(overview.budget_total)" accent="navy">
                    <template #icon><Landmark class="h-5 w-5 text-[#142D4E]" aria-hidden="true" /></template>
                </KpiCard>
                <KpiCard title="Realisasi Belanja" :value="formatCompactIdr(overview.realization_total)" :subtitle="`Serapan ${formatPct(overview.realization_percentage)}`" accent="blue">
                    <template #icon><Wallet class="h-5 w-5 text-[#2563EB]" aria-hidden="true" /></template>
                </KpiCard>
                <KpiCard title="Target Pendapatan" :value="formatCompactIdr(overview.revenue_target)" :subtitle="formatIdr(overview.revenue_target)" accent="gold">
                    <template #icon><TrendingUp class="h-5 w-5 text-[#D99A22]" aria-hidden="true" /></template>
                </KpiCard>
                <KpiCard title="Realisasi Pendapatan" :value="formatCompactIdr(overview.revenue_realization)" :subtitle="`Capaian ${formatPct(overview.revenue_percentage)}`" accent="green">
                    <template #icon><Building2 class="h-5 w-5 text-[#16A34A]" aria-hidden="true" /></template>
                </KpiCard>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-semibold text-[#142D4E]">Tren Realisasi Bulanan</h2>
                    <EChartBox :option="trendChartOption" class="mt-3" />
                </section>
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-semibold text-[#142D4E]">10 OPD dengan Serapan Tertinggi</h2>
                    <EChartBox :option="topOpdChartOption" class="mt-3" />
                </section>
            </div>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#142D4E]">Ringkasan Anggaran &amp; Realisasi per OPD</h2>
                <div tabindex="0" role="region" aria-label="Tabel Ringkasan OPD Publik" class="table-wrapper mt-4 rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Kode</th>
                                <th class="px-4 py-3 text-left font-semibold">OPD</th>
                                <th class="px-4 py-3 text-right font-semibold">Anggaran</th>
                                <th class="px-4 py-3 text-right font-semibold">Realisasi</th>
                                <th class="px-4 py-3 text-right font-semibold">Serapan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="row in opdSummary" :key="row.opd_id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ row.opd_code }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ row.opd_name }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ formatIdr(row.budget_total) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ formatIdr(row.realization_total) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-[#142D4E]">{{ formatPct(row.realization_percentage) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>

        <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#142D4E]">Dokumen &amp; Publikasi Resmi</h2>
                <div v-if="publishedReports.length" class="mt-3 divide-y divide-slate-100">
                    <div v-for="pub in publishedReports" :key="pub.id" class="py-3">
                        <p class="font-medium text-sm text-[#142D4E]">{{ pub.title }}</p>
                        <p class="text-xs text-slate-500">TA {{ pub.fiscal_year?.year }} &bull; Versi {{ pub.version }} &bull; {{ formatDateTime(pub.published_at) }}</p>
                        <div v-if="pub.documents?.length" class="mt-2 flex flex-wrap gap-2">
                            <a
                                v-for="doc in pub.documents"
                                :key="doc.id"
                                :href="`/api/v1/public/reports/${doc.id}/download`"
                                class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-[#2563EB] hover:bg-blue-50"
                            >
                                <Download class="h-3.5 w-3.5" aria-hidden="true" />
                                <span>{{ doc.title }}</span>
                            </a>
                        </div>
                    </div>
                </div>
                <p v-else class="mt-3 text-sm text-slate-500">Belum ada dokumen publik yang diterbitkan.</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center gap-2">
                    <FileText class="h-4 w-4 text-[#2563EB]" aria-hidden="true" />
                    <h2 class="text-base font-semibold text-[#142D4E]">Sumber &amp; Metodologi</h2>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-slate-600">
                    {{ publication?.methodology_notes || 'Data pada portal ini berasal dari snapshot publikasi resmi yang telah melewati proses verifikasi dan persetujuan internal.' }}
                </p>
                <p v-if="publication?.summary_notes" class="mt-3 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                    {{ publication.summary_notes }}
                </p>
            </div>
        </section>
    </PublicLayout>
</template>
