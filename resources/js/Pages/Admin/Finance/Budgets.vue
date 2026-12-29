<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Send, CheckCircle2, XCircle, Eye, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import SearchCombobox from '@/Components/Forms/SearchCombobox.vue';
import CurrencyInput from '@/Components/Forms/CurrencyInput.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatIdr } from '@/Utils/format';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    fiscalYears: Array,
    selectedYear: Number,
    versions: Array,
    opds: Array,
    accountCodes: Array,
    budgets: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();

const createDialog = ref(null);
const detailDialog = ref(null);
const activeBudget = ref(null);
const formError = ref('');

const searchQuery = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const yearFilter = ref(props.selectedYear);

const draftForm = ref({
    budget_version_id: props.versions?.find((v) => v.is_current)?.id || props.versions?.[0]?.id || '',
    opd_id: '',
    account_code_id: '',
    description: '',
    amount: '',
});

const opdOptions = computed(() => props.opds.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` })));
const accountOptions = computed(() => props.accountCodes.map((a) => ({ value: a.id, label: `${a.code} — ${a.name}` })));

const pageTotal = computed(() =>
    (props.budgets.data || []).reduce((acc, b) => acc + Number(b.total_amount || 0), 0)
);

function applyFilters() {
    router.get('/admin/budgets', {
        fiscal_year: yearFilter.value,
        search: searchQuery.value || undefined,
        status: statusFilter.value || undefined,
    }, { preserveState: true });
}

function openCreate() {
    formError.value = '';
    draftForm.value = {
        budget_version_id: props.versions?.find((v) => v.fiscal_year?.year === yearFilter.value && v.is_current)?.id || props.versions?.[0]?.id || '',
        opd_id: '',
        account_code_id: '',
        description: '',
        amount: '',
    };
    createDialog.value?.showModal();
}

async function createDraft() {
    formError.value = '';
    if (!draftForm.value.opd_id || !draftForm.value.account_code_id || !draftForm.value.description.trim() || !draftForm.value.amount) {
        formError.value = 'Seluruh kolom bertanda wajib (OPD, kode rekening, uraian, dan nominal) harus diisi.';
        return;
    }

    try {
        await axios.post('/api/v1/budgets', {
            budget_version_id: draftForm.value.budget_version_id,
            opd_id: draftForm.value.opd_id,
            details: [{
                account_code_id: draftForm.value.account_code_id,
                description: draftForm.value.description.trim(),
                amount: draftForm.value.amount,
            }],
        });
        toast.success('Draf anggaran berhasil disimpan.');
        createDialog.value?.close();
        router.reload();
    } catch (e) {
        const msg = e.response?.data?.message || 'Gagal menyimpan anggaran.';
        formError.value = msg;
        toast.error(msg);
    }
}

async function inspectBudget(id) {
    const res = await axios.get(`/api/v1/budgets/${id}`);
    activeBudget.value = res.data.data;
    detailDialog.value?.showModal();
}

async function submitBudget(id) {
    try {
        await axios.post(`/api/v1/budgets/${id}/submit`);
        toast.success('Anggaran berhasil diajukan untuk persetujuan.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengajukan anggaran.');
    }
}

async function verifyBudget(id, approved) {
    try {
        await axios.post(`/api/v1/budgets/${id}/approve`, {
            approved,
            notes: approved ? 'Disetujui oleh verifikator' : 'Perlu perbaikan rincian',
        });
        toast.success(approved ? 'Anggaran disetujui.' : 'Anggaran ditolak untuk perbaikan.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal memproses persetujuan.');
    }
}
</script>

<template>
    <Head title="APBD &amp; Anggaran" />

    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Pengelolaan APBD &amp; Anggaran OPD</h1>
                <p class="text-[13px] text-slate-600">Kelola versi anggaran, rincian RKA/DPA per OPD, pengajuan, dan persetujuan.</p>
            </div>

            <button
                v-if="hasPermission('budget.manage')"
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]"
                @click="openCreate"
            >
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Input Rincian Draf</span>
            </button>
        </div>

        <!-- Search & Filter Bar -->
        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-52">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        aria-label="Cari kode atau nama OPD"
                        placeholder="Cari kode atau nama OPD..."
                        class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm"
                    />
                </div>
                <select v-model="yearFilter" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="statusFilter" aria-label="Filter status anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua Status</option>
                    <option value="DRAFT">Draf</option>
                    <option value="SUBMITTED">Diajukan</option>
                    <option value="APPROVED">Disetujui</option>
                    <option value="REJECTED">Ditolak</option>
                </select>
                <button type="submit" class="min-h-10 rounded-lg bg-[#0B1F3A] px-4 py-1.5 text-sm font-semibold text-white hover:bg-[#132f57]">
                    Cari
                </button>
            </form>
        </search>

        <div v-if="budgets.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Daftar anggaran OPD" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">OPD</th>
                            <th class="px-4 py-3 text-left font-bold">Versi</th>
                            <th class="px-4 py-3 text-right font-bold">Total Pagu</th>
                            <th class="px-4 py-3 text-center font-bold">Status</th>
                            <th class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="b in budgets.data" :key="b.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 sticky-col max-w-xs" :title="b.opd?.name">
                                <p class="font-semibold text-[#0B1F3A] truncate">{{ b.opd?.name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ b.opd?.code }}</p>
                            </td>
                            <td class="px-4 py-3 text-[13px] font-medium text-slate-700 whitespace-nowrap">
                                {{ b.budget_version?.version_code }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-[#0B1F3A] whitespace-nowrap">
                                {{ formatIdr(b.total_amount) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <StatusBadge :status="b.status" />
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" :aria-label="`Lihat rincian anggaran ${b.opd?.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100" @click="inspectBudget(b.id)">
                                        <Eye class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Rincian
                                    </button>
                                    <button
                                        v-if="hasPermission('budget.manage') && (b.status === 'DRAFT' || b.status === 'REJECTED')"
                                        type="button"
                                        class="rounded-lg bg-[#0E9A6B] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#0b825a]"
                                        @click="submitBudget(b.id)"
                                    >
                                        <Send class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ajukan
                                    </button>
                                    <button
                                        v-if="hasPermission('budget.approve') && b.status === 'SUBMITTED'"
                                        type="button"
                                        class="rounded-lg bg-[#0E9A6B] px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-[#0b825a]"
                                        @click="verifyBudget(b.id, true)"
                                    >
                                        <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Setujui
                                    </button>
                                    <button
                                        v-if="hasPermission('budget.approve') && b.status === 'SUBMITTED'"
                                        type="button"
                                        class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700"
                                        @click="verifyBudget(b.id, false)"
                                    >
                                        <XCircle class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td colspan="2" class="px-4 py-3">TOTAL HALAMAN INI ({{ budgets.data.length }} baris)</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(pageTotal) }}</td>
                            <td colspan="2" />
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div v-if="budgets.links?.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-[13px] text-slate-600">
                <span>Menampilkan {{ budgets.from }}–{{ budgets.to }} dari {{ budgets.total }}</span>
                <div class="flex flex-wrap gap-1">
                    <Link
                        v-for="link in budgets.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white border-[#0B1F3A]' : 'bg-white border-slate-200', !link.url ? 'opacity-40 pointer-events-none' : '']"
                    ><span v-html="link.label" /></Link>
                </div>
            </div>
        </div>

        <EmptyState
            v-else
            pose="berhitung"
            title="Tidak ada data anggaran ditemukan"
            description="Belum ada anggaran yang cocok dengan kriteria pencarian atau tahun anggaran yang dipilih."
        />

        <!-- Create Draft Dialog -->
        <dialog ref="createDialog" aria-labelledby="new-budget-title" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="new-budget-title" class="text-lg font-bold text-[#0B1F3A]">Tambah Rincian Draf Anggaran</h1>
            <form novalidate class="mt-4 space-y-4" @submit.prevent="createDraft">
                <div v-if="formError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-800">
                    {{ formError }}
                </div>
                <div>
                    <label for="bv" class="block text-[13px] font-semibold text-[#0B1F3A]">Versi Anggaran <span class="text-red-600">*</span></label>
                    <select id="bv" v-model="draftForm.budget_version_id" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="v in versions" :key="v.id" :value="v.id">{{ v.version_code }} — {{ v.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="opd-combo" class="block text-[13px] font-semibold text-[#0B1F3A]">OPD <span class="text-red-600">*</span></label>
                    <SearchCombobox id="opd-combo" v-model="draftForm.opd_id" :options="opdOptions" placeholder="Cari kode atau nama OPD..." required class="mt-1" />
                </div>
                <div>
                    <label for="ac-combo" class="block text-[13px] font-semibold text-[#0B1F3A]">Kode Rekening Belanja <span class="text-red-600">*</span></label>
                    <SearchCombobox id="ac-combo" v-model="draftForm.account_code_id" :options="accountOptions" placeholder="Cari kode atau nama rekening..." required class="mt-1" />
                </div>
                <div>
                    <label for="desc" class="block text-[13px] font-semibold text-[#0B1F3A]">Uraian Rincian <span class="text-red-600">*</span></label>
                    <input id="desc" v-model="draftForm.description" type="text" required placeholder="Masukkan uraian kegiatan atau belanja" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label for="amt" class="block text-[13px] font-semibold text-[#0B1F3A]">Nominal Anggaran <span class="text-red-600">*</span></label>
                    <CurrencyInput id="amt" v-model="draftForm.amount" placeholder="0" required class="mt-1" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700" @click="createDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]">Simpan Draf</button>
                </div>
            </form>
        </dialog>

        <!-- Detail Dialog -->
        <dialog ref="detailDialog" aria-labelledby="detail-budget-title" class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 id="detail-budget-title" class="text-lg font-bold text-[#0B1F3A]">{{ activeBudget?.opd?.name }}</h1>
                    <p class="text-[13px] text-slate-600">{{ activeBudget?.budget_version?.version_code }} &bull; Total: <strong>{{ formatIdr(activeBudget?.total_amount) }}</strong></p>
                </div>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold" @click="detailDialog?.close()">Tutup</button>
            </div>
            <div class="mt-4 table-scroll border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                    <thead class="bg-slate-50 text-[#0B1F3A]">
                        <tr>
                            <th class="px-3 py-2 text-left font-bold">Rekening</th>
                            <th class="px-3 py-2 text-left font-bold">Uraian</th>
                            <th class="px-3 py-2 text-right font-bold">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="d in activeBudget?.details || []" :key="d.id">
                            <td class="px-3 py-2 font-mono text-xs sticky-col">{{ d.account_code?.code }}</td>
                            <td class="px-3 py-2">{{ d.description || d.account_code?.name }}</td>
                            <td class="px-3 py-2 text-right tabular-nums font-semibold whitespace-nowrap">{{ formatIdr(d.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </dialog>
    </AdminLayout>
</template>
