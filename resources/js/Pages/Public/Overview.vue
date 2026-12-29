<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, FileText, Landmark, TrendingUp, Wallet, Building2, Table as TableIcon, BarChart3 } from 'lucide-vue-next';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import KpiCard from '@/Components/KPI/KpiCard.vue';
import EChartBox from '@/Components/Charts/EChartBox.vue';
import SongketDivider from '@/Components/Brand/SongketDivider.vue';
import AwanLaratHeroBg from '@/Components/Brand/AwanLaratHeroBg.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { formatDateTime, formatIdr, formatPct } from '@/Utils/format';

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

const showChartTables = ref(false);

function changeYear(e) {
    router.get('/', { year: e.target.value }, { preserveState: false });
}

const totalOpdBudget = computed(() =>
    props.opdSummary.reduce((acc, r) => acc + Number(r.budget_total || 0), 0)
);
const totalOpdRealization = computed(() =>
    props.opdSummary.reduce((acc, r) => acc + Number(r.realization_total || 0), 0)
);
const totalOpdPct = computed(() =>
    totalOpdBudget.value > 0 ? (totalOpdRealization.value / totalOpdBudget.value) * 100 : 0
);

const trendChartOption = computed(() => ({
    tooltip: {
        trigger: 'axis',
        valueFormatter: (v) => formatIdr(v),
    },
    legend: {
        data: ['Realisasi Belanja', 'Realisasi Pendapatan'],
        bottom: 0,
        textStyle: { fontSize: 13, color: '#334155' },
    },
    grid: { left: 72, right: 24, top: 20, bottom: 52 },
    xAxis: {
        type: 'category',
        data: props.monthlyTrend.map((m) => m.label),
        axisLabel: { fontSize: 12, color: '#334155' },
    },
    yAxis: {
        type: 'value',
        min: 0,
        axisLabel: {
            fontSize: 12,
            color: '#334155',
            formatter: (v) => (v >= 1e9 ? `${(v / 1e9).toFixed(0)} M` : v),
        },
    },
    series: [
        {
            name: 'Realisasi Belanja',
            type: 'bar',
            data: props.monthlyTrend.map((m) => Number(m.expenditure)),
            itemStyle: { color: '#0E9A6B', borderRadius: [4, 4, 0, 0] },
        },
        {
            name: 'Realisasi Pendapatan',
            type: 'line',
            smooth: true,
            symbol: 'circle',
            symbolSize: 7,
            lineStyle: { width: 3, color: '#D4A72C' },
            itemStyle: { color: '#D4A72C' },
            data: props.monthlyTrend.map((m) => Number(m.revenue)),
        },
    ],
}));

const topOpdChartOption = computed(() => {
    const top10 = [...props.opdSummary].slice(0, 10).reverse();
    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: { type: 'shadow' },
            valueFormatter: (v) => formatPct(v),
        },
        grid: { left: 130, right: 32, top: 15, bottom: 32 },
        xAxis: {
            type: 'value',
            min: 0,
            max: 100,
            axisLabel: { formatter: '{value}%', fontSize: 12, color: '#334155' },
        },
        yAxis: {
            type: 'category',
            data: top10.map((o) => o.short_name || o.opd_code),
            axisLabel: { fontSize: 12, color: '#0B1F3A' },
        },
        series: [
            {
                name: 'Serapan (%)',
                type: 'bar',
                data: top10.map((o) => o.realization_percentage),
                itemStyle: { color: '#0B1F3A', borderRadius: [0, 4, 4, 0] },
                label: {
                    show: true,
                    position: 'right',
                    formatter: ({ value }) => `${Number(value).toFixed(1).replace('.', ',')}%`,
                    fontSize: 12,
                    color: '#0B1F3A',
                },
            },
        ],
    };
});
</script>

<template>
    <Head title="Portal Transparansi Keuangan Daerah — Kota Tanjungpinang" />

    <PublicLayout>
        <!-- Branded Hero Section with Pak Gurindam & Awan Larat -->
        <section class="relative overflow-hidden rounded-2xl bg-[#0B1F3A] text-white shadow-md">
            <AwanLaratHeroBg class="pointer-events-none absolute inset-x-0 bottom-0 h-40 w-full opacity-80" />

            <div class="relative grid grid-cols-1 items-center gap-6 px-6 py-7 lg:grid-cols-12 lg:px-10">
                <div class="lg:col-span-8 space-y-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <img
                            src="/images/brand/icon-192.png"
                            alt="Lambang Gerbang GURINDAM-KEU"
                            width="56"
                            height="56"
                            class="h-14 w-14 rounded-xl border border-[#D4A72C]/50 bg-[#0B1F3A] object-contain shadow-md"
                        />
                        <div>
                            <p class="text-[13px] font-semibold uppercase tracking-wider text-[#D4A72C]">
                                Pemerintah Kota Tanjungpinang &bull; Kepulauan Riau
                            </p>
                            <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">
                                Portal Transparansi APBD &amp; Realisasi
                            </h1>
                        </div>
                    </div>

                    <p class="text-base font-medium text-[#F7F1DE]">
                        &ldquo;Bijak Mengelola, Amanah Membangun Tanjungpinang.&rdquo;
                    </p>

                    <div class="flex flex-wrap items-center gap-4 pt-1 text-[13px] text-slate-200">
                        <span v-if="publication">
                            {{ publication.title }} &bull; Versi {{ publication.version }} &bull; Terbit:
                            <strong class="text-white">{{ formatDateTime(publication.published_at) }}</strong>
                        </span>
                        <span v-else class="text-amber-300">
                            Belum ada snapshot publikasi yang diterbitkan untuk Tahun Anggaran {{ selectedYear }}.
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <label for="pub-year" class="text-[13px] font-semibold text-[#F7F1DE]">Pilih Tahun Anggaran:</label>
                        <select
                            id="pub-year"
                            :value="selectedYear"
                            class="min-h-10 rounded-lg border border-[#D4A72C]/60 bg-white px-3.5 py-1.5 text-sm font-semibold text-[#0B1F3A]"
                            @change="changeYear"
                        >
                            <option v-for="y in years" :key="y" :value="y">Tahun Anggaran {{ y }}</option>
                        </select>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 py-2 text-[13px] font-medium text-white hover:bg-white/20"
                            @click="showChartTables = !showChartTables"
                        >
                            <component :is="showChartTables ? BarChart3 : TableIcon" class="h-4 w-4 text-[#D4A72C]" aria-hidden="true" />
                            <span>{{ showChartTables ? 'Sembunyikan Tabel Grafik' : 'Lihat Tabel Data Grafik' }}</span>
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-4 flex justify-center lg:justify-end">
                    <img
                        src="/images/brand/pak-gurindam-presentasi-400.webp"
                        alt="Pak Gurindam mempresentasikan buku APBD Kota Tanjungpinang"
                        width="220"
                        height="220"
                        class="h-48 w-48 lg:h-56 lg:w-56 object-contain drop-shadow-xl"
                    />
                </div>
            </div>
        </section>

        <SongketDivider />

        <template v-if="overview">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <KpiCard title="Total Pagu Belanja APBD" :value="formatIdr(overview.budget_total)" :subtitle="`TA ${selectedYear}`" accent="navy">
                    <template #icon><Landmark class="h-5 w-5 text-[#0B1F3A]" aria-hidden="true" /></template>
                </KpiCard>
                <KpiCard title="Realisasi Belanja" :value="formatIdr(overview.realization_total)" :subtitle="`Serapan ${formatPct(overview.realization_percentage)}`" accent="emerald">
                    <template #icon><Wallet class="h-5 w-5 text-[#0E9A6B]" aria-hidden="true" /></template>
                </KpiCard>
                <KpiCard title="Target Pendapatan" :value="formatIdr(overview.revenue_target)" :subtitle="`TA ${selectedYear}`" accent="gold">
                    <template #icon><TrendingUp class="h-5 w-5 text-[#D4A72C]" aria-hidden="true" /></template>
                </KpiCard>
                <KpiCard title="Realisasi Pendapatan" :value="formatIdr(overview.revenue_realization)" :subtitle="`Capaian ${formatPct(overview.revenue_percentage)}`" accent="emerald">
                    <template #icon><Building2 class="h-5 w-5 text-[#0E9A6B]" aria-hidden="true" /></template>
                </KpiCard>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-bold text-[#0B1F3A]">Tren Realisasi Belanja &amp; Pendapatan Bulanan</h2>
                    <p class="text-[13px] text-slate-600">Perbandingan realisasi bulanan dalam Rupiah (mulai dari nol).</p>
                    <EChartBox :option="trendChartOption" class="mt-3" />
                    <div v-if="showChartTables" class="mt-4 table-scroll border border-slate-200 rounded-lg">
                        <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold">Bulan</th>
                                    <th class="px-3 py-2 text-right font-semibold">Belanja</th>
                                    <th class="px-3 py-2 text-right font-semibold">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="m in monthlyTrend" :key="m.month">
                                    <td class="px-3 py-1.5 sticky-col font-medium">{{ m.label }}</td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ formatIdr(m.expenditure) }}</td>
                                    <td class="px-3 py-1.5 text-right tabular-nums">{{ formatIdr(m.revenue) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    <h2 class="text-base font-bold text-[#0B1F3A]">10 OPD dengan Serapan Tertinggi (Skala 0–100%)</h2>
                    <p class="text-[13px] text-slate-600">Persentase serapan anggaran berdasarkan pagu yang disetujui.</p>
                    <EChartBox :option="topOpdChartOption" class="mt-3" />
                </section>
            </div>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#0B1F3A]">Ringkasan Anggaran &amp; Realisasi per OPD</h2>
                        <p class="text-[13px] text-slate-600">Menampilkan {{ opdSummary.length }} OPD pada snapshot TA {{ selectedYear }}.</p>
                    </div>
                </div>
                <div role="region" aria-label="Tabel Ringkasan OPD Publik" class="table-scroll mt-4 rounded-lg border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Kode &amp; OPD</th>
                                <th class="px-4 py-3 text-right font-bold">Anggaran</th>
                                <th class="px-4 py-3 text-right font-bold">Realisasi</th>
                                <th class="px-4 py-3 text-right font-bold">Serapan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="row in opdSummary" :key="row.opd_id" class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 sticky-col max-w-xs" :title="row.opd_name">
                                    <p class="font-mono text-xs text-slate-600">{{ row.opd_code }}</p>
                                    <p class="font-semibold text-[#0B1F3A] truncate">{{ row.opd_name }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(row.budget_total) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(row.realization_total) }}</td>
                                <td class="px-4 py-2.5 text-right font-bold text-[#0E9A6B] whitespace-nowrap">{{ formatPct(row.realization_percentage) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                            <tr>
                                <td class="px-4 py-3">TOTAL ({{ opdSummary.length }} OPD)</td>
                                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalOpdBudget) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalOpdRealization) }}</td>
                                <td class="px-4 py-3 text-right text-[#0E9A6B] whitespace-nowrap">{{ formatPct(totalOpdPct) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </template>

        <EmptyState
            v-else
            pose="netral"
            title="Belum ada publikasi untuk tahun ini"
            :description="`Snapshot transparansi resmi untuk Tahun Anggaran ${selectedYear} belum diterbitkan oleh pengelola.`"
        />

        <SongketDivider />

        <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-base font-bold text-[#0B1F3A]">Dokumen &amp; Publikasi Resmi (TA {{ selectedYear }})</h2>
                <div v-if="publishedReports.length" class="mt-3 divide-y divide-slate-100">
                    <div v-for="pub in publishedReports" :key="pub.id" class="py-3">
                        <p class="font-semibold text-sm text-[#0B1F3A]">{{ pub.title }}</p>
                        <p class="text-[13px] text-slate-600">
                            TA {{ pub.fiscal_year?.year }} &bull; Versi {{ pub.version }} &bull; {{ formatDateTime(pub.published_at) }}
                        </p>
                        <div v-if="pub.documents?.length" class="mt-2.5 flex flex-wrap gap-2">
                            <a
                                v-for="doc in pub.documents"
                                :key="doc.id"
                                :href="`/api/v1/public/reports/${doc.id}/download`"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-[#0E9A6B]/40 bg-emerald-50 px-3 py-1.5 text-[13px] font-semibold text-[#0B1F3A] hover:bg-emerald-100"
                            >
                                <Download class="h-4 w-4 text-[#0E9A6B]" aria-hidden="true" />
                                <span>{{ doc.title }}</span>
                            </a>
                        </div>
                        <p v-else class="mt-1.5 text-[13px] text-slate-500">Tidak ada lampiran berkas tambahan.</p>
                    </div>
                </div>
                <p v-else class="mt-3 text-[13px] text-slate-600">Belum ada dokumen publik untuk Tahun Anggaran {{ selectedYear }}.</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center gap-2">
                    <FileText class="h-5 w-5 text-[#0E9A6B]" aria-hidden="true" />
                    <h2 class="text-base font-bold text-[#0B1F3A]">Sumber Data &amp; Metodologi</h2>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-slate-700">
                    {{ publication?.methodology_notes || 'Data pada portal ini berasal dari snapshot publikasi resmi Pemerintah Kota Tanjungpinang yang telah melewati proses verifikasi dan persetujuan internal.' }}
                </p>
                <p v-if="publication?.summary_notes" class="mt-3 rounded-lg border border-[#D4A72C]/40 bg-[#F7F1DE]/70 p-3.5 text-[13px] text-[#0B1F3A]">
                    {{ publication.summary_notes }}
                </p>
            </div>
        </section>
    </PublicLayout>
</template>
