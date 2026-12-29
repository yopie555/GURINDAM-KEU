<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { RefreshCw, Landmark, Wallet, TrendingUp, Percent, Table as TableIcon, BarChart3 } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import KpiCard from '@/Components/KPI/KpiCard.vue';
import EChartBox from '@/Components/Charts/EChartBox.vue';
import SongketDivider from '@/Components/Brand/SongketDivider.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateTime, formatIdr, formatPct } from '@/Utils/format';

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
const loadingFilter = ref(false);
const showChartTables = ref(false);

const selectedYear = ref(props.filters.fiscal_year);
const selectedOpd = ref(props.filters.opd_id || '');

let removeStartListener = null;
let removeFinishListener = null;

onMounted(() => {
    removeStartListener = router.on('start', () => {
        loadingFilter.value = true;
    });
    removeFinishListener = router.on('finish', () => {
        loadingFilter.value = false;
    });
});

onBeforeUnmount(() => {
    if (removeStartListener) removeStartListener();
    if (removeFinishListener) removeFinishListener();
});

function applyFilters() {
    router.get(
        '/admin/dashboard',
        {
            fiscal_year: selectedYear.value,
            opd_id: selectedOpd.value || undefined,
        },
        { preserveState: false }
    );
}

async function refreshAnalytics() {
    refreshing.value = true;
    try {
        await axios.post('/api/v1/dashboard/refresh');
        toast.success('Materialized views & cache analitik berhasil diperbarui.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyegarkan analitik.');
    } finally {
        refreshing.value = false;
    }
}

const trendOption = computed(() => ({
    tooltip: { trigger: 'axis', valueFormatter: (v) => formatIdr(v) },
    legend: {
        data: ['Realisasi Belanja', 'Realisasi Pendapatan', 'Kumulatif Belanja'],
        bottom: 0,
        textStyle: { fontSize: 12, color: '#334155' },
    },
    grid: { left: 72, right: 20, top: 20, bottom: 52 },
    xAxis: { type: 'category', data: props.monthlyTrend.map((m) => m.label), axisLabel: { fontSize: 12 } },
    yAxis: {
        type: 'value',
        min: 0,
        axisLabel: { fontSize: 12, formatter: (v) => (v >= 1e9 ? `${(v / 1e9).toFixed(0)} M` : v) },
    },
    series: [
        { name: 'Realisasi Belanja', type: 'bar', data: props.monthlyTrend.map((m) => Number(m.expenditure)), itemStyle: { color: '#0E9A6B', borderRadius: [4, 4, 0, 0] } },
        { name: 'Realisasi Pendapatan', type: 'bar', data: props.monthlyTrend.map((m) => Number(m.revenue)), itemStyle: { color: '#0B1F3A', borderRadius: [4, 4, 0, 0] } },
        { name: 'Kumulatif Belanja', type: 'line', smooth: true, data: props.monthlyTrend.map((m) => Number(m.cumulative_expenditure)), itemStyle: { color: '#D4A72C' }, lineStyle: { width: 3 } },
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
    const palette = ['#0B1F3A', '#0E9A6B', '#D4A72C', '#1D4ED8', '#047857', '#B45309'];
    return {
        color: palette,
        tooltip: { trigger: 'item', valueFormatter: (v) => formatIdr(v) },
        legend: {
            type: 'scroll',
            orient: 'horizontal',
            bottom: 0,
            left: 'center',
            textStyle: { fontSize: 12, color: '#334155' },
        },
        series: [
            {
                name: 'Komposisi Belanja',
                type: 'pie',
                radius: ['42%', '68%'],
                center: ['50%', '42%'],
                label: { show: false },
                data: entries.map(([name, value]) => ({ name, value })),
            },
        ],
    };
});

const opdRankOption = computed(() => {
    const top10 = [...props.opdPerformance].slice(0, 10).reverse();
    return {
        tooltip: { trigger: 'axis', valueFormatter: (v) => formatPct(v) },
        grid: { left: 125, right: 42, top: 12, bottom: 30 },
        xAxis: { type: 'value', min: 0, max: 100, axisLabel: { formatter: '{value}%', fontSize: 12 } },
        yAxis: { type: 'category', data: top10.map((o) => o.short_name || o.opd_code), axisLabel: { fontSize: 12 } },
        series: [
            {
                name: 'Serapan (%)',
                type: 'bar',
                data: top10.map((o) => o.realization_percentage),
                itemStyle: { color: '#0E9A6B', borderRadius: [0, 4, 4, 0] },
                label: { show: true, position: 'right', formatter: ({ value }) => `${Number(value).toFixed(1).replace('.', ',')}%`, fontSize: 12 },
            },
        ],
    };
});
</script>

<template>
    <Head title="Dashboard Ringkasan Keuangan" />

    <AdminLayout>
        <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center gap-4">
                <img
                    src="/images/brand/pak-gurindam-presentasi-200.webp"
                    alt="Pak Gurindam presentasi dashboard"
                    width="68"
                    height="68"
                    class="hidden sm:block h-16 w-16 shrink-0 object-contain"
                />
                <div>
                    <h1 class="text-2xl font-bold text-[#0B1F3A]">Dashboard Monitoring APBD</h1>
                    <p class="mt-0.5 text-[13px] text-slate-600">
                        Pemerintah Kota Tanjungpinang &bull; Pembaruan:
                        <strong>{{ formatDateTime(overview.last_updated_at) }}</strong>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select v-model="selectedYear" aria-label="Filter Tahun Anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-[#0B1F3A]" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="selectedOpd" aria-label="Filter OPD" class="min-h-10 max-w-xs rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="applyFilters">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.short_name || o.name }}</option>
                </select>
                <button
                    type="button"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-[13px] font-medium text-[#0B1F3A] hover:bg-slate-50"
                    @click="showChartTables = !showChartTables"
                >
                    <component :is="showChartTables ? BarChart3 : TableIcon" class="h-4 w-4 text-[#0E9A6B]" aria-hidden="true" />
                    <span>{{ showChartTables ? 'Sembunyikan Tabel' : 'Tabel Grafik' }}</span>
                </button>
                <button
                    v-if="hasPermission('analytics.refresh')"
                    type="button"
                    :disabled="refreshing"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-[#0b825a] disabled:opacity-60"
                    @click="refreshAnalytics"
                >
                    <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': refreshing }" aria-hidden="true" />
                    <span>Refresh Analitik</span>
                </button>
            </div>
        </div>

        <SongketDivider />

        <!-- Skeleton Loading State on Filter Change -->
        <div v-if="loadingFilter" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-busy="true" aria-label="Memuat data dashboard">
            <div v-for="n in 4" :key="n" class="h-28 animate-pulse rounded-xl border border-slate-200 bg-white p-5">
                <div class="h-3 w-28 rounded bg-slate-200" />
                <div class="mt-4 h-7 w-44 rounded bg-slate-200" />
                <div class="mt-3 h-3 w-32 rounded bg-slate-100" />
            </div>
        </div>

        <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard title="Total Pagu APBD" :value="formatIdr(overview.budget_total)" :subtitle="`TA ${selectedYear}`" accent="navy">
                <template #icon><Landmark class="h-5 w-5 text-[#0B1F3A]" aria-hidden="true" /></template>
            </KpiCard>
            <KpiCard title="Realisasi Belanja" :value="formatIdr(overview.realization_total)" :subtitle="`Serapan ${formatPct(overview.realization_percentage)}`" accent="emerald">
                <template #icon><Wallet class="h-5 w-5 text-[#0E9A6B]" aria-hidden="true" /></template>
            </KpiCard>
            <KpiCard title="Sisa Anggaran" :value="formatIdr(overview.remaining_budget)" subtitle="Pagu belum terserap" accent="gold">
                <template #icon><Percent class="h-5 w-5 text-[#D4A72C]" aria-hidden="true" /></template>
            </KpiCard>
            <KpiCard title="Realisasi Pendapatan" :value="formatIdr(overview.revenue_realization)" :subtitle="`Target ${formatIdr(overview.revenue_target)} (${formatPct(overview.revenue_percentage)})`" accent="emerald">
                <template #icon><TrendingUp class="h-5 w-5 text-[#0E9A6B]" aria-hidden="true" /></template>
            </KpiCard>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-bold text-[#0B1F3A]">Tren Realisasi &amp; Pendapatan Bulanan</h2>
                <EChartBox :option="trendOption" height="340px" class="mt-2" />
                <div v-if="showChartTables" class="mt-4 table-scroll border border-slate-200 rounded-lg">
                    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">Bulan</th>
                                <th class="px-3 py-2 text-right font-semibold">Belanja</th>
                                <th class="px-3 py-2 text-right font-semibold">Pendapatan</th>
                                <th class="px-3 py-2 text-right font-semibold">Kumulatif Belanja</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="m in monthlyTrend" :key="m.month">
                                <td class="px-3 py-1.5 sticky-col font-medium">{{ m.label }}</td>
                                <td class="px-3 py-1.5 text-right tabular-nums">{{ formatIdr(m.expenditure) }}</td>
                                <td class="px-3 py-1.5 text-right tabular-nums">{{ formatIdr(m.revenue) }}</td>
                                <td class="px-3 py-1.5 text-right tabular-nums">{{ formatIdr(m.cumulative_expenditure) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-bold text-[#0B1F3A]">Komposisi Jenis Belanja</h2>
                <EChartBox :option="compositionOption" height="340px" class="mt-2" />
            </section>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-bold text-[#0B1F3A]">Peringkat Serapan OPD (Top 10, Skala 0–100%)</h2>
                <EChartBox :option="opdRankOption" height="340px" class="mt-2" />
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-bold text-[#0B1F3A]">Ringkasan Kinerja OPD</h2>
                <div role="region" aria-label="Tabel kinerja OPD" class="table-scroll mt-3 rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                        <thead class="bg-slate-50 text-[#0B1F3A]">
                            <tr>
                                <th class="px-3 py-2.5 text-left font-bold">OPD</th>
                                <th class="px-3 py-2.5 text-right font-bold">Pagu</th>
                                <th class="px-3 py-2.5 text-right font-bold">Realisasi</th>
                                <th class="px-3 py-2.5 text-right font-bold">Serapan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="o in opdPerformance" :key="o.opd_id" class="hover:bg-slate-50">
                                <td class="px-3 py-2 sticky-col max-w-[200px] truncate font-medium text-[#0B1F3A]" :title="o.opd_name">
                                    {{ o.short_name || o.opd_name }}
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ formatIdr(o.budget_total) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ formatIdr(o.realization_total) }}</td>
                                <td class="px-3 py-2 text-right font-bold text-[#0E9A6B] whitespace-nowrap">{{ formatPct(o.realization_percentage) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AdminLayout>
</template>
