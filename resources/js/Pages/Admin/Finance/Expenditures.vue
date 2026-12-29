<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { formatIdr, formatPct } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    selectedOpdId: String,
    opds: Array,
    byAccount: Array,
    byOpd: Array,
});

const yearFilter = ref(props.selectedYear);
const opdFilter = ref(props.selectedOpdId || '');
const searchQuery = ref('');
const page = ref(1);
const perPage = 25;

const filtered = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.byAccount;
    return props.byAccount.filter((r) => r.code.toLowerCase().includes(q) || r.name.toLowerCase().includes(q));
});

const totalPages = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage)));
const paged = computed(() => {
    const start = (page.value - 1) * perPage;
    return filtered.value.slice(start, start + perPage);
});

const totalBudget = computed(() => filtered.value.reduce((a, r) => a + Number(r.budget_amount || 0), 0));
const totalReal = computed(() => filtered.value.reduce((a, r) => a + Number(r.realization_amount || 0), 0));
const totalRemaining = computed(() => totalBudget.value - totalReal.value);
const totalPct = computed(() => (totalBudget.value > 0 ? (totalReal.value / totalBudget.value) * 100 : 0));

function applyFilters() {
    router.get('/admin/expenditures', {
        fiscal_year: yearFilter.value,
        opd_id: opdFilter.value || undefined,
    }, { preserveState: true });
}
</script>

<template>
    <Head title="Belanja Daerah" />
    <AdminLayout>
        <div>
            <h1 class="text-2xl font-bold text-[#0B1F3A]">Ringkasan Belanja Daerah</h1>
            <p class="text-[13px] text-slate-600">Perbandingan anggaran dan realisasi belanja per kode rekening dan OPD.</p>
        </div>

        <search>
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari kode atau nama rekening belanja" placeholder="Cari kode atau nama rekening..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" @input="page = 1" />
                </div>
                <select v-model="yearFilter" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="opdFilter" aria-label="Filter OPD" class="min-h-10 max-w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                </select>
            </div>
        </search>

        <section v-if="paged.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Tabel belanja per rekening" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Kode</th>
                            <th class="px-4 py-3 text-left font-bold">Nama Rekening</th>
                            <th class="px-4 py-3 text-right font-bold">Anggaran</th>
                            <th class="px-4 py-3 text-right font-bold">Realisasi</th>
                            <th class="px-4 py-3 text-right font-bold">Sisa</th>
                            <th class="px-4 py-3 text-right font-bold">Serapan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in paged" :key="row.account_code_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs sticky-col">{{ row.code }}</td>
                            <td class="px-4 py-2.5">{{ row.name }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(row.budget_amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(row.realization_amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(row.remaining_amount) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-[#0E9A6B] whitespace-nowrap">{{ formatPct(row.percentage) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td colspan="2" class="px-4 py-3">TOTAL ({{ filtered.length }} rekening)</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalBudget) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalReal) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalRemaining) }}</td>
                            <td class="px-4 py-3 text-right text-[#0E9A6B] whitespace-nowrap">{{ formatPct(totalPct) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div v-if="totalPages > 1" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-[13px] text-slate-600">
                <span>Halaman {{ page }} dari {{ totalPages }} ({{ filtered.length }} rekening)</span>
                <div class="flex gap-1.5">
                    <button type="button" :disabled="page <= 1" class="rounded-lg border px-3 py-1 disabled:opacity-40" @click="page--">Sebelumnya</button>
                    <button type="button" :disabled="page >= totalPages" class="rounded-lg border px-3 py-1 disabled:opacity-40" @click="page++">Berikutnya</button>
                </div>
            </div>
        </section>

        <EmptyState v-else pose="berhitung" title="Tidak ada rincian belanja" description="Tidak ada rekening belanja yang cocok dengan filter Anda." />
    </AdminLayout>
</template>
