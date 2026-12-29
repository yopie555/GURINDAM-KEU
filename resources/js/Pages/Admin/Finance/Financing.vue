<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Pencil, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import SearchCombobox from '@/Components/Forms/SearchCombobox.vue';
import CurrencyInput from '@/Components/Forms/CurrencyInput.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatIdr } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    accountCodes: Array,
    items: Array,
});

const { hasPermission } = useAuth();
const toast = useToast();
const searchQuery = ref('');
const directionFilter = ref('');
const dialogRef = ref(null);
const editingId = ref(null);

const form = ref({
    fiscal_year_id: props.fiscalYears?.find((f) => f.year === props.selectedYear)?.id || '',
    account_code_id: '',
    direction: 'RECEIPT',
    budget_amount: '',
    realization_amount: '',
});

const accountOptions = computed(() => props.accountCodes.map((a) => ({ value: a.id, label: `${a.code} — ${a.name}` })));

const orderedFiltered = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return [...props.items]
        .filter((i) => !directionFilter.value || i.direction === directionFilter.value)
        .filter((i) => !q || (i.account_code?.code || '').toLowerCase().includes(q) || (i.account_code?.name || '').toLowerCase().includes(q))
        .sort((a, b) => {
            if (a.direction !== b.direction) return a.direction === 'RECEIPT' ? -1 : 1;
            return (a.account_code?.code || '').localeCompare(b.account_code?.code || '');
        });
});

const totals = computed(() => {
    let recB = 0, recR = 0, expB = 0, expR = 0;
    for (const i of orderedFiltered.value) {
        if (i.direction === 'RECEIPT') {
            recB += Number(i.budget_amount || 0);
            recR += Number(i.realization_amount || 0);
        } else {
            expB += Number(i.budget_amount || 0);
            expR += Number(i.realization_amount || 0);
        }
    }
    return {
        netBudget: recB - expB,
        netReal: recR - expR,
    };
});

function changeYear(e) {
    router.get('/admin/financing', { fiscal_year: e.target.value });
}

function openCreate() {
    editingId.value = null;
    form.value = {
        fiscal_year_id: props.fiscalYears?.find((f) => f.year === props.selectedYear)?.id || '',
        account_code_id: '',
        direction: 'RECEIPT',
        budget_amount: '',
        realization_amount: '',
    };
    dialogRef.value?.showModal();
}

function openEdit(item) {
    editingId.value = item.id;
    form.value = {
        fiscal_year_id: item.fiscal_year_id,
        account_code_id: item.account_code_id,
        direction: item.direction,
        budget_amount: item.budget_amount,
        realization_amount: item.realization_amount,
    };
    dialogRef.value?.showModal();
}

async function saveFinancing() {
    try {
        if (editingId.value) {
            await axios.put(`/api/v1/financing/${editingId.value}`, form.value);
            toast.success('Data pembiayaan berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/financing', form.value);
            toast.success('Data pembiayaan berhasil ditambahkan.');
        }
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan data pembiayaan.');
    }
}
</script>

<template>
    <Head title="Pembiayaan Daerah" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Ringkasan Pembiayaan Daerah</h1>
                <p class="text-[13px] text-slate-600">Penerimaan dan pengeluaran pembiayaan daerah beserta perhitungan pembiayaan neto.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <select :value="selectedYear" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold" @change="changeYear">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <button v-if="hasPermission('realization.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white" @click="openCreate">
                    <Plus class="h-4 w-4" aria-hidden="true" />Tambah Pembiayaan
                </button>
            </div>
        </div>

        <search>
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari rekening pembiayaan" placeholder="Cari kode atau uraian pembiayaan..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="directionFilter" aria-label="Filter jenis pembiayaan" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm">
                    <option value="">Semua Jenis</option>
                    <option value="RECEIPT">Penerimaan Pembiayaan</option>
                    <option value="EXPENDITURE">Pengeluaran Pembiayaan</option>
                </select>
            </div>
        </search>

        <div v-if="orderedFiltered.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Tabel pembiayaan" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Kode Rekening</th>
                            <th class="px-4 py-3 text-left font-bold">Uraian</th>
                            <th class="px-4 py-3 text-center font-bold">Jenis</th>
                            <th class="px-4 py-3 text-right font-bold">Anggaran</th>
                            <th class="px-4 py-3 text-right font-bold">Realisasi</th>
                            <th v-if="hasPermission('realization.manage')" class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in orderedFiltered" :key="item.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs sticky-col">{{ item.account_code?.code }}</td>
                            <td class="px-4 py-2.5">{{ item.account_code?.name }}</td>
                            <td class="px-4 py-2.5 text-center"><StatusBadge :status="item.direction" /></td>
                            <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">{{ formatIdr(item.budget_amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums font-semibold whitespace-nowrap">{{ formatIdr(item.realization_amount) }}</td>
                            <td v-if="hasPermission('realization.manage')" class="px-4 py-2.5 text-right">
                                <button type="button" :aria-label="`Ubah ${item.account_code?.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openEdit(item)">
                                    <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ubah
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td colspan="3" class="px-4 py-3">PEMBIAYAAN NETO (Penerimaan - Pengeluaran)</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(totals.netBudget) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-[#0E9A6B] whitespace-nowrap">{{ formatIdr(totals.netReal) }}</td>
                            <td v-if="hasPermission('realization.manage')" />
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <EmptyState v-else pose="berhitung" title="Tidak ada data pembiayaan" description="Belum ada rincian pembiayaan pada tahun anggaran ini." />

        <dialog ref="dialogRef" aria-labelledby="fin-dlg" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="fin-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingId ? 'Ubah Pembiayaan' : 'Tambah Pembiayaan' }}</h1>
            <form novalidate class="mt-4 space-y-3.5" @submit.prevent="saveFinancing">
                <div v-if="!editingId">
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Kode Rekening Pembiayaan</label>
                    <SearchCombobox v-model="form.account_code_id" :options="accountOptions" placeholder="Cari kode rekening pembiayaan..." required class="mt-1" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Jenis Pembiayaan</label>
                    <select v-model="form.direction" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="RECEIPT">Penerimaan Pembiayaan</option>
                        <option value="EXPENDITURE">Pengeluaran Pembiayaan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nominal Anggaran</label>
                    <CurrencyInput v-model="form.budget_amount" required class="mt-1" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nominal Realisasi</label>
                    <CurrencyInput v-model="form.realization_amount" required class="mt-1" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
