<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { RefreshCw, Landmark, Wallet, TrendingUp, Percent } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import KpiCard from '@/Components/KPI/KpiCard.vue';
import EChartBox from '@/Components/Charts/EChartBox.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatCompactIdr, formatDateTime, formatIdr, formatPct } from '@/Utils/format';

const props = defineProps({
    filters: Object,
    fiscalYears: Array,
    opds: Array,
    overview: Object,
    monthlyTrend: Array,
    revenueBreakdown: Array,
    expenditureBreakdown: Array,
    opdPerformance: Array,
});

const { hasPermission } = useAuth();
const toast = useToast();
const refreshing = ref(false);

const selectedYear = ref(props.filters.fiscal_year);
const selectedOpd = ref(props.filters.opd_id || '');

function applyFilters() {
    router.get('/admin/dashboard', {
        fiscal_year: selectedYear.value,
        opd_id: selectedOpd.value || undefined,
    }, { preserveState: true });
}

async function refreshAnalytics() {
    refreshing.value = true;
    try {
        await axios.post('/api/v1/dashboard/refresh');
        toast.success('Materialized views & cache analitik berhasil diperbarui.');
        router.reload({ preserveState: true });
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyegarkan analitik.');
    } finally {
        refreshing.value = false;
    }
}

const trendOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    legend: { data: ['Realisasi Belanja', 'Realisasi Pendapatan', 'Kumulatif Belanja'], bottom: 0 },
    grid: { left: 60, right: 20, top: 20, bottom: 45 },
    xAxis: { type: 'category', data: props.monthlyTrend.map(m => m.label) },
    yAxis: { type: 'value', axisLabel: { formatter: v => `${(v / 1e9).toFixed(0)} M` } },
    series: [
        { name: 'Realisasi Belanja', type: 'bar', data: props.monthlyTrend.map(m => Number(m.expenditure)), itemStyle: { color: '#2563EB', borderRadius: [4, 4, 0, 0] } },
        { name: 'Realisasi Pendapatan', type: 'bar', data: props.monthlyTrend.map(m => Number(m.revenue)), itemStyle: { color: '#16A34A', borderRadius: [4, 4, 0, 0] } },
        { name: 'Kumulatif Belanja', type: 'line', smooth: true, data: props.monthlyTrend.map(m => Number(m.cumulative_expenditure)), itemStyle: { color: '#D99A22' } },
    ],
}));

const compositionOption = computed(() => {
    const grouped = {};
    for (const item of props.expenditureBreakdown) {
        const prefix = item.code.split('.').slice(0, 3).join('.');
        const label = item.name.split('—')[0].trim();
        const key = `${prefix} ${label}`;
        grouped[key] = (grouped[key] || 0) + Number(item.budget_amount);
    }
    const entries = Object.entries(grouped).sort((a, b) => b[1] - a[1]).slice(0, 6);
    return {
        tooltip: { trigger: 'item', valueFormatter: v => formatCompactIdr(v) },
        legend: { orient: 'vertical', right: 0, top: 'middle', textStyle: { fontSize: 11 } },
        series: [{
            name: 'Komposisi Belanja',
            type: 'pie',
            radius: ['45%', '72%'],
            center: ['32%', '50%'],
            label: { show: false },
            data: entries.map(([name, value]) => ({ name, value })),
        }],
    };
});

const opdRankOption = computed(() => {
    const top10 = [...props.opdPerformance].slice(0, 10).reverse();
    return {
        tooltip: { trigger: 'axis' },
        grid: { left: 110, right: 30, top: 10, bottom: 25 },
        xAxis: { type: 'value', max: 100, axisLabel: { formatter: '{value}%' } },
        yAxis: { type: 'category', data: top10.map(o => o.short_name || o.opd_code) },
        series: [{
            name: 'Serapan (%)',
            type: 'bar',
            data: top10.map(o => o.realization_percentage),
            itemStyle: { color: '#142D4E', borderRadius: [0, 4, 4, 0] },
        }],
    };
});
</script>

<template>
    <Head title="Dashboard Ringkasan Keuangan" />

    <AdminLayout>
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Dashboard Monitoring APBD</h1>
                <p class="mt-0.5 text-xs text-slate-500">
                    Pembaruan terakhir: <strong>{{ formatDateTime(overview.last_updated_at) }}</strong>
                    &bull; Zona waktu: Asia/Jakarta
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select v-model="selectedYear" aria-label="Filter Tahun Anggaran" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="selectedOpd" aria-label="Filter OPD" class="max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="applyFilters">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.short_name || o.name }}</option>
                </select>
                <button
                    v-if="hasPermission('analytics.refresh')"
                    type="button"
                    :disabled="refreshing"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#142D4E] px-3.5 py-2 text-xs font-semibold text-white hover:bg-[#1e3f6b] disabled:opacity-60"
                    @click="refreshAnalytics"
                >
                    <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': refreshing }" aria-hidden="true" />
                    <span>Refresh Analitik</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard title="Total Pagu APBD" :value="formatCompactIdr(overview.budget_total)" :subtitle="formatIdr(overview.budget_total)" accent="navy">
                <template #icon><Landmark class="h-5 w-5 text-[#142D4E]" aria-hidden="true" /></template>
            </KpiCard>
            <KpiCard title="Realisasi Belanja" :value="formatCompactIdr(overview.realization_total)" :subtitle="`Serapan ${formatPct(overview.realization_percentage)}`" accent="blue">
                <template #icon><Wallet class="h-5 w-5 text-[#2563EB]" aria-hidden="true" /></template>
            </KpiCard>
            <KpiCard title="Sisa Anggaran" :value="formatCompactIdr(overview.remaining_budget)" :subtitle="formatIdr(overview.remaining_budget)" accent="gold">
                <template #icon><Percent class="h-5 w-5 text-[#D99A22]" aria-hidden="true" /></template>
            </KpiCard>
            <KpiCard title="Realisasi Pendapatan" :value="formatCompactIdr(overview.revenue_realization)" :subtitle="`Target ${formatCompactIdr(overview.revenue_target)} (${formatPct(overview.revenue_percentage)})`" accent="green">
                <template #icon><TrendingUp class="h-5 w-5 text-[#16A34A]" aria-hidden="true" /></template>
            </KpiCard>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#142D4E]">Tren Realisasi &amp; Pendapatan Bulanan</h2>
                <EChartBox :option="trendOption" height="330px" class="mt-2" />
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#142D4E]">Komposisi Jenis Belanja</h2>
                <EChartBox :option="compositionOption" height="330px" class="mt-2" />
            </section>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#142D4E]">Peringkat Serapan OPD (Top 10)</h2>
                <EChartBox :option="opdRankOption" height="320px" class="mt-2" />
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-semibold text-[#142D4E]">Ringkasan Kinerja OPD</h2>
                <div tabindex="0" role="region" aria-label="Tabel kinerja OPD" class="table-wrapper mt-3 rounded-lg border border-slate-200" style="max-block-size: 320px">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 uppercase text-slate-600">
                            <tr>
                                <th class="px-3 py-2.5 text-left font-semibold">OPD</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Pagu</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Realisasi</th>
                                <th class="px-3 py-2.5 text-right font-semibold">%</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="o in opdPerformance" :key="o.opd_id" class="hover:bg-slate-50">
                                <td class="px-3 py-2 font-medium text-slate-900">{{ o.short_name || o.opd_name }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ formatCompactIdr(o.budget_total) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ formatCompactIdr(o.realization_total) }}</td>
                                <td class="px-3 py-2 text-right font-semibold text-[#142D4E]">{{ formatPct(o.realization_percentage) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
