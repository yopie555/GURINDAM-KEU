<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import SearchCombobox from '@/Components/Forms/SearchCombobox.vue';
import CurrencyInput from '@/Components/Forms/CurrencyInput.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatIdr, formatPct } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    selectedOpdId: String,
    opds: Array,
    accountCodes: Array,
    breakdown: Array,
});

const { hasPermission } = useAuth();
const toast = useToast();
const searchQuery = ref('');
const yearFilter = ref(props.selectedYear);
const opdFilter = ref(props.selectedOpdId || '');

const targetDialog = ref(null);
const targetForm = ref({
    fiscal_year_id: props.fiscalYears?.find((f) => f.year === props.selectedYear)?.id || '',
    account_code_id: '',
    opd_id: '',
    amount: '',
});

const accountOptions = computed(() => props.accountCodes.map((a) => ({ value: a.id, label: `${a.code} — ${a.name}` })));
const opdOptions = computed(() => props.opds.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` })));

const filtered = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.breakdown;
    return props.breakdown.filter((r) => r.code.toLowerCase().includes(q) || r.name.toLowerCase().includes(q));
});

const totalTarget = computed(() => filtered.value.reduce((a, r) => a + Number(r.target_amount || 0), 0));
const totalReal = computed(() => filtered.value.reduce((a, r) => a + Number(r.realization_amount || 0), 0));
const totalPct = computed(() => (totalTarget.value > 0 ? (totalReal.value / totalTarget.value) * 100 : 0));

function applyFilters() {
    router.get('/admin/revenues', {
        fiscal_year: yearFilter.value,
        opd_id: opdFilter.value || undefined,
    }, { preserveState: true });
}

async function saveTarget() {
    if (!targetForm.value.account_code_id || !targetForm.value.amount) {
        toast.error('Kode rekening dan nominal target wajib diisi.');
        return;
    }
    try {
        await axios.post('/api/v1/revenues/targets', {
            ...targetForm.value,
            opd_id: targetForm.value.opd_id || null,
        });
        toast.success('Target pendapatan berhasil disimpan.');
        targetDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan target pendapatan.');
    }
}
</script>

<template>
    <Head title="Pendapatan Daerah" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Target &amp; Realisasi Pendapatan Daerah</h1>
                <p class="text-[13px] text-slate-600">Ringkasan target dan realisasi pendapatan berdasarkan klasifikasi kode rekening.</p>
            </div>
            <button
                v-if="hasPermission('realization.manage')"
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]"
                @click="targetDialog?.showModal()"
            >
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Tambah / Ubah Target</span>
            </button>
        </div>

        <search>
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari kode atau uraian pendapatan" placeholder="Cari kode atau uraian pendapatan..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="yearFilter" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="opdFilter" aria-label="Filter OPD" class="min-h-10 max-w-60 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                </select>
            </div>
        </search>

        <div v-if="filtered.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Tabel pendapatan" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Kode Rekening</th>
                            <th class="px-4 py-3 text-left font-bold">Uraian Pendapatan</th>
                            <th class="px-4 py-3 text-right font-bold">Target</th>
                            <th class="px-4 py-3 text-right font-bold">Realisasi</th>
                            <th class="px-4 py-3 text-right font-bold">Capaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in filtered" :key="row.account_code_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs sticky-col">{{ row.code }}</td>
                            <td class="px-4 py-2.5">{{ row.name }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(row.target_amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums font-semibold text-[#0B1F3A] whitespace-nowrap">{{ formatIdr(row.realization_amount) }}</td>
                            <td class="px-4 py-2.5 text-right font-bold text-[#0E9A6B] whitespace-nowrap">{{ formatPct(row.percentage) }}</td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td colspan="2" class="px-4 py-3">TOTAL ({{ filtered.length }} rekening)</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalTarget) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totalReal) }}</td>
                            <td class="px-4 py-3 text-right text-[#0E9A6B] whitespace-nowrap">{{ formatPct(totalPct) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <EmptyState v-else pose="berhitung" title="Tidak ada data pendapatan" description="Ubah kata kunci pencarian atau pilih tahun anggaran lain." />

        <dialog ref="targetDialog" aria-labelledby="rev-dlg" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="rev-dlg" class="text-lg font-bold text-[#0B1F3A]">Simpan Target Pendapatan</h1>
            <form novalidate class="mt-4 space-y-3.5" @submit.prevent="saveTarget">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Tahun Anggaran</label>
                    <select v-model="targetForm.fiscal_year_id" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Kode Rekening Pendapatan <span class="text-red-600">*</span></label>
                    <SearchCombobox v-model="targetForm.account_code_id" :options="accountOptions" placeholder="Cari rekening pendapatan..." required class="mt-1" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">OPD Pengelola (Opsional)</label>
                    <SearchCombobox v-model="targetForm.opd_id" :options="opdOptions" placeholder="Pilih OPD (opsional)..." class="mt-1" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nominal Target <span class="text-red-600">*</span></label>
                    <CurrencyInput v-model="targetForm.amount" required class="mt-1" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="targetDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan Target</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
