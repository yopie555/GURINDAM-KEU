<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Eye, AlertCircle, CheckCircle2, XCircle, Search } from 'lucide-vue-next';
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
    opds: Array,
    accountCodes: Array,
    realizations: Object,
    corrections: Array,
});

const { hasPermission } = useAuth();
const toast = useToast();

const createDialog = ref(null);
const detailDialog = ref(null);
const correctionDialog = ref(null);
const activeRealization = ref(null);
const formError = ref('');

const yearFilter = ref(props.selectedYear);
const opdFilter = ref(props.filters?.opd_id || '');
const monthFilter = ref(props.filters?.period_month || '');
const statusFilter = ref(props.filters?.status || '');
const searchQuery = ref(props.filters?.search || '');

const currentMonth = new Date().getMonth() + 1;

const recordForm = ref({
    fiscal_year_id: props.fiscalYears?.find((f) => f.year === props.selectedYear)?.id || props.fiscalYears?.[0]?.id || '',
    opd_id: '',
    period_month: currentMonth,
    account_code_id: '',
    transaction_ref: '',
    amount: '',
    description: '',
});

const correctionForm = ref({
    realization_id: '',
    realization_detail_id: '',
    corrected_amount: '',
    reason: '',
});

const opdOptions = computed(() => props.opds.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` })));
const accountOptions = computed(() => props.accountCodes.map((a) => ({ value: a.id, label: `${a.code} — ${a.name}` })));
const pageTotal = computed(() => (props.realizations.data || []).reduce((acc, r) => acc + Number(r.total_amount || 0), 0));

function applyFilters() {
    router.get('/admin/realizations', {
        fiscal_year: yearFilter.value,
        opd_id: opdFilter.value || undefined,
        period_month: monthFilter.value || undefined,
        status: statusFilter.value || undefined,
        search: searchQuery.value || undefined,
    }, { preserveState: true });
}

function openCreate() {
    formError.value = '';
    recordForm.value = {
        fiscal_year_id: props.fiscalYears?.find((f) => f.year === yearFilter.value)?.id || props.fiscalYears?.[0]?.id || '',
        opd_id: '',
        period_month: currentMonth,
        account_code_id: '',
        transaction_ref: '',
        amount: '',
        description: '',
    };
    createDialog.value?.showModal();
}

async function saveRealization() {
    formError.value = '';
    if (!recordForm.value.opd_id || !recordForm.value.account_code_id || !recordForm.value.transaction_ref.trim() || !recordForm.value.amount) {
        formError.value = 'OPD, kode rekening, nomor referensi SP2D, dan nominal wajib diisi.';
        return;
    }

    try {
        await axios.post('/api/v1/realizations', {
            fiscal_year_id: recordForm.value.fiscal_year_id,
            opd_id: recordForm.value.opd_id,
            period_month: Number(recordForm.value.period_month),
            details: [{
                account_code_id: recordForm.value.account_code_id,
                transaction_ref: recordForm.value.transaction_ref.trim(),
                amount: recordForm.value.amount,
                description: recordForm.value.description.trim() || null,
            }],
        });
        toast.success('Realisasi berhasil dicatat.');
        createDialog.value?.close();
        router.reload();
    } catch (e) {
        const msg = e.response?.data?.message || 'Gagal mencatat realisasi.';
        formError.value = msg;
        toast.error(msg);
    }
}

async function inspectRealization(id) {
    const res = await axios.get(`/api/v1/realizations/${id}`);
    activeRealization.value = res.data.data;
    detailDialog.value?.showModal();
}

function openCorrectionModal(realization, detail) {
    correctionForm.value = {
        realization_id: realization.id,
        realization_detail_id: detail.id,
        corrected_amount: detail.amount,
        reason: '',
    };
    detailDialog.value?.close();
    correctionDialog.value?.showModal();
}

async function submitCorrection() {
    if (!correctionForm.value.reason || correctionForm.value.reason.trim().length < 5) {
        toast.error('Alasan koreksi minimal 5 karakter.');
        return;
    }
    try {
        await axios.post(`/api/v1/realizations/${correctionForm.value.realization_id}/corrections`, {
            realization_detail_id: correctionForm.value.realization_detail_id,
            corrected_amount: correctionForm.value.corrected_amount,
            reason: correctionForm.value.reason.trim(),
        });
        toast.success('Permintaan koreksi berhasil diajukan.');
        correctionDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengajukan koreksi.');
    }
}

async function reviewCorrection(id, approved) {
    try {
        await axios.post(`/api/v1/realization-corrections/${id}/review`, { approved });
        toast.success(approved ? 'Koreksi disetujui dan transaksi pembalik dicatat.' : 'Koreksi ditolak.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal memproses koreksi.');
    }
}
</script>

<template>
    <Head title="Realisasi Keuangan" />

    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Realisasi Belanja &amp; Koreksi</h1>
                <p class="text-[13px] text-slate-600">Pencatatan realisasi bulanan per OPD, deteksi duplikasi referensi, dan koreksi berjejak audit.</p>
            </div>
            <button
                v-if="hasPermission('realization.manage')"
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]"
                @click="openCreate"
            >
                <Plus class="h-4 w-4" aria-hidden="true" />
                <span>Catat Realisasi</span>
            </button>
        </div>

        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari OPD" placeholder="Cari OPD..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="yearFilter" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="opdFilter" aria-label="Filter OPD" class="min-h-10 max-w-56 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                </select>
                <select v-model="monthFilter" aria-label="Filter bulan" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua Bulan</option>
                    <option v-for="m in 12" :key="m" :value="m">Bulan {{ m }}</option>
                </select>
                <select v-model="statusFilter" aria-label="Filter status" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua Status</option>
                    <option value="VERIFIED">Terverifikasi</option>
                    <option value="CORRECTED">Dikoreksi</option>
                    <option value="DRAFT">Draf</option>
                </select>
                <button type="submit" class="min-h-10 rounded-lg bg-[#0B1F3A] px-4 py-1.5 text-sm font-semibold text-white">Filter</button>
            </form>
        </search>

        <div v-if="realizations.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Daftar realisasi OPD" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">OPD</th>
                            <th class="px-4 py-3 text-center font-bold">Periode</th>
                            <th class="px-4 py-3 text-left font-bold">Sumber</th>
                            <th class="px-4 py-3 text-right font-bold">Total Realisasi</th>
                            <th class="px-4 py-3 text-center font-bold">Status</th>
                            <th class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in realizations.data" :key="r.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 sticky-col max-w-xs font-semibold text-[#0B1F3A] truncate" :title="r.opd?.name">{{ r.opd?.name }}</td>
                            <td class="px-4 py-3 text-center text-[13px] font-semibold whitespace-nowrap">Bulan {{ r.period_month }} / {{ r.period_year }}</td>
                            <td class="px-4 py-3 text-[13px] text-slate-600 whitespace-nowrap">{{ r.source?.name || 'Manual' }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-[#0B1F3A] whitespace-nowrap">{{ formatIdr(r.total_amount) }}</td>
                            <td class="px-4 py-3 text-center"><StatusBadge :status="r.status" /></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" :aria-label="`Lihat rincian realisasi ${r.opd?.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100" @click="inspectRealization(r.id)">
                                    <Eye class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Rincian
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-[#F7F1DE]/70 font-bold text-[#0B1F3A]">
                        <tr>
                            <td colspan="3" class="px-4 py-3">TOTAL HALAMAN INI ({{ realizations.data.length }} baris)</td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ formatIdr(pageTotal) }}</td>
                            <td colspan="2" />
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div v-if="realizations.links?.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-[13px] text-slate-600">
                <span>Menampilkan {{ realizations.from }}–{{ realizations.to }} dari {{ realizations.total }}</span>
                <div class="flex flex-wrap gap-1">
                    <Link
                        v-for="link in realizations.links"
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
            title="Tidak ada realisasi ditemukan"
            description="Sesuaikan filter OPD, bulan, atau tahun anggaran untuk melihat catatan realisasi."
        />

        <section v-if="corrections.length" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">Antrean Koreksi Realisasi</h2>
            <div class="mt-3 divide-y divide-slate-100">
                <div v-for="c in corrections" :key="c.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                    <div>
                        <p class="font-semibold text-[#0B1F3A]">{{ c.realization?.opd?.name }} &bull; {{ c.realization_detail?.account_code?.code }}</p>
                        <p class="text-[13px] text-slate-600">
                            {{ formatIdr(c.original_amount) }} &rarr; <strong>{{ formatIdr(c.corrected_amount) }}</strong> &bull; Alasan: {{ c.reason }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <StatusBadge :status="c.status" />
                        <template v-if="hasPermission('realization.approve') && c.status === 'PENDING'">
                            <button type="button" class="rounded-lg bg-[#0E9A6B] px-2.5 py-1.5 text-xs font-semibold text-white" @click="reviewCorrection(c.id, true)">
                                <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Setujui
                            </button>
                            <button type="button" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white" @click="reviewCorrection(c.id, false)">
                                <XCircle class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Tolak
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <!-- Record Realization Dialog -->
        <dialog ref="createDialog" aria-labelledby="rec-real-title" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="rec-real-title" class="text-lg font-bold text-[#0B1F3A]">Catat Realisasi Belanja</h1>
            <form novalidate class="mt-4 space-y-3.5" @submit.prevent="saveRealization">
                <div v-if="formError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-800">
                    {{ formError }}
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="rfy" class="block text-[13px] font-semibold text-[#0B1F3A]">Tahun Anggaran</label>
                        <select id="rfy" v-model="recordForm.fiscal_year_id" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="rmonth" class="block text-[13px] font-semibold text-[#0B1F3A]">Bulan (1–12)</label>
                        <input id="rmonth" v-model="recordForm.period_month" type="number" min="1" max="12" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ropd" class="block text-[13px] font-semibold text-[#0B1F3A]">OPD <span class="text-red-600">*</span></label>
                    <SearchCombobox id="ropd" v-model="recordForm.opd_id" :options="opdOptions" placeholder="Cari kode atau nama OPD..." required class="mt-1" />
                </div>
                <div>
                    <label for="rac" class="block text-[13px] font-semibold text-[#0B1F3A]">Kode Rekening <span class="text-red-600">*</span></label>
                    <SearchCombobox id="rac" v-model="recordForm.account_code_id" :options="accountOptions" placeholder="Cari kode atau nama rekening..." required class="mt-1" />
                </div>
                <div>
                    <label for="rref" class="block text-[13px] font-semibold text-[#0B1F3A]">No. Referensi (SP2D) <span class="text-red-600">*</span></label>
                    <input id="rref" v-model="recordForm.transaction_ref" type="text" required placeholder="Contoh: SP2D-2026-..." class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label for="ramt" class="block text-[13px] font-semibold text-[#0B1F3A]">Nominal Realisasi <span class="text-red-600">*</span></label>
                    <CurrencyInput id="ramt" v-model="recordForm.amount" placeholder="0" required class="mt-1" />
                </div>
                <div>
                    <label for="rdesc" class="block text-[13px] font-semibold text-[#0B1F3A]">Keterangan</label>
                    <input id="rdesc" v-model="recordForm.description" type="text" placeholder="Keterangan singkat transaksi" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="createDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]">Simpan</button>
                </div>
            </form>
        </dialog>

        <!-- Detail Realization Dialog -->
        <dialog ref="detailDialog" aria-labelledby="det-real-title" class="w-full max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 id="det-real-title" class="text-lg font-bold text-[#0B1F3A]">{{ activeRealization?.opd?.name }}</h1>
                    <p class="text-[13px] text-slate-600">Bulan {{ activeRealization?.period_month }}/{{ activeRealization?.period_year }} &bull; Total {{ formatIdr(activeRealization?.total_amount) }}</p>
                </div>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold" @click="detailDialog?.close()">Tutup</button>
            </div>
            <div class="mt-4 table-scroll border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                    <thead class="bg-slate-50 text-[#0B1F3A]">
                        <tr>
                            <th class="px-3 py-2 text-left font-bold">Referensi</th>
                            <th class="px-3 py-2 text-left font-bold">Rekening</th>
                            <th class="px-3 py-2 text-right font-bold">Nominal</th>
                            <th class="px-3 py-2 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="d in activeRealization?.details || []" :key="d.id">
                            <td class="px-3 py-2 font-mono text-xs sticky-col">{{ d.transaction_ref }} <span v-if="d.is_reversal" class="text-red-600 font-semibold">(Pembalik)</span></td>
                            <td class="px-3 py-2">{{ d.account_code?.code }} — {{ d.account_code?.name }}</td>
                            <td class="px-3 py-2 text-right tabular-nums whitespace-nowrap">{{ formatIdr(d.amount) }}</td>
                            <td class="px-3 py-2 text-right">
                                <button
                                    v-if="hasPermission('realization.manage') && !d.is_reversal"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded border border-[#D4A72C] bg-[#F7F1DE] px-2.5 py-1 text-xs font-semibold text-[#0B1F3A]"
                                    @click="openCorrectionModal(activeRealization, d)"
                                >
                                    <AlertCircle class="h-3.5 w-3.5" aria-hidden="true" />Koreksi
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </dialog>

        <!-- Correction Dialog -->
        <dialog ref="correctionDialog" aria-labelledby="cor-title" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="cor-title" class="text-lg font-bold text-[#0B1F3A]">Ajukan Koreksi Transaksi</h1>
            <form novalidate class="mt-4 space-y-4" @submit.prevent="submitCorrection">
                <div>
                    <label for="camt" class="block text-[13px] font-semibold text-[#0B1F3A]">Nominal Seharusnya</label>
                    <CurrencyInput id="camt" v-model="correctionForm.corrected_amount" required class="mt-1" />
                </div>
                <div>
                    <label for="creason" class="block text-[13px] font-semibold text-[#0B1F3A]">Alasan Koreksi <span class="text-red-600">*</span></label>
                    <textarea id="creason" v-model="correctionForm.reason" rows="3" required minlength="5" placeholder="Jelaskan alasan koreksi (min. 5 karakter)" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="correctionDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#D4A72C] px-4 py-2 text-sm font-semibold text-[#0B1F3A]">Ajukan Koreksi</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
