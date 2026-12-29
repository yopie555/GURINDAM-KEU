<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Eye, AlertCircle, CheckCircle2, XCircle } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatIdr } from '@/Utils/format';

const props = defineProps({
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

const recordForm = ref({
    fiscal_year_id: props.fiscalYears?.find(f => f.year === props.selectedYear)?.id || props.fiscalYears?.[0]?.id || '',
    opd_id: props.opds?.[0]?.id || '',
    period_month: 3,
    account_code_id: props.accountCodes?.[0]?.id || '',
    transaction_ref: 'SP2D-MANUAL-' + Date.now(),
    amount: '25000000.00',
    description: 'Realisasi Belanja Operasional',
});

const correctionForm = ref({
    realization_id: '',
    realization_detail_id: '',
    corrected_amount: '',
    reason: '',
});

function changeYear(e) {
    router.get('/admin/realizations', { fiscal_year: e.target.value });
}

async function saveRealization() {
    try {
        await axios.post('/api/v1/realizations', {
            fiscal_year_id: recordForm.value.fiscal_year_id,
            opd_id: recordForm.value.opd_id,
            period_month: Number(recordForm.value.period_month),
            details: [{
                account_code_id: recordForm.value.account_code_id,
                transaction_ref: recordForm.value.transaction_ref,
                amount: recordForm.value.amount,
                description: recordForm.value.description,
            }],
        });
        toast.success('Realisasi berhasil dicatat.');
        createDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mencatat realisasi.');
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
    try {
        await axios.post(`/api/v1/realizations/${correctionForm.value.realization_id}/corrections`, {
            realization_detail_id: correctionForm.value.realization_detail_id,
            corrected_amount: correctionForm.value.corrected_amount,
            reason: correctionForm.value.reason,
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
                <h1 class="text-2xl font-bold text-[#142D4E]">Realisasi Belanja &amp; Koreksi</h1>
                <p class="text-sm text-slate-600">Pencatatan realisasi bulanan per OPD, deteksi duplikasi referensi, dan koreksi berjejak audit.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <button
                    v-if="hasPermission('realization.manage')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                    @click="createDialog?.showModal()"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Catat Realisasi</span>
                </button>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Daftar realisasi OPD" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">OPD</th>
                            <th class="px-4 py-3 text-center font-semibold">Periode</th>
                            <th class="px-4 py-3 text-left font-semibold">Sumber</th>
                            <th class="px-4 py-3 text-right font-semibold">Total Realisasi</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="r in realizations.data" :key="r.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ r.opd?.name }}</td>
                            <td class="px-4 py-3 text-center text-xs font-semibold">Bulan {{ r.period_month }} / {{ r.period_year }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ r.source?.name || 'Manual' }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-[#142D4E]">{{ formatIdr(r.total_amount) }}</td>
                            <td class="px-4 py-3 text-center"><StatusBadge :status="r.status" /></td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="rounded border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100" @click="inspectRealization(r.id)">
                                    <Eye class="inline h-3.5 w-3.5 mr-1" />Rincian
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="realizations.links?.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                <span>Menampilkan {{ realizations.from }}-{{ realizations.to }} dari {{ realizations.total }}</span>
                <div class="flex gap-1">
                    <Link
                        v-for="link in realizations.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white border-[#142D4E]' : 'bg-white border-slate-200', !link.url ? 'opacity-40 pointer-events-none' : '']"
                    ><span v-html="link.label" /></Link>
                </div>
            </div>
        </div>

        <section v-if="corrections.length" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#142D4E]">Antrean Koreksi Realisasi</h2>
            <div class="mt-3 divide-y divide-slate-100">
                <div v-for="c in corrections" :key="c.id" class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                    <div>
                        <p class="font-medium text-slate-900">{{ c.realization?.opd?.name }} &bull; {{ c.realization_detail?.account_code?.code }}</p>
                        <p class="text-xs text-slate-600">
                            {{ formatIdr(c.original_amount) }} &rarr; <strong>{{ formatIdr(c.corrected_amount) }}</strong> &bull; Alasan: {{ c.reason }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <StatusBadge :status="c.status" />
                        <template v-if="hasPermission('realization.approve') && c.status === 'PENDING'">
                            <button type="button" class="rounded bg-[#16A34A] px-2.5 py-1 text-xs font-semibold text-white" @click="reviewCorrection(c.id, true)">
                                <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" />Setujui
                            </button>
                            <button type="button" class="rounded bg-red-600 px-2.5 py-1 text-xs font-semibold text-white" @click="reviewCorrection(c.id, false)">
                                <XCircle class="inline h-3.5 w-3.5 mr-1" />Tolak
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <!-- Record Realization Dialog -->
        <dialog ref="createDialog" aria-labelledby="rec-real-title" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="rec-real-title" class="text-lg font-bold text-[#142D4E]">Catat Realisasi Belanja</h1>
            <form class="mt-4 space-y-3.5" @submit.prevent="saveRealization">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="rfy" class="block text-xs font-semibold text-slate-700">Tahun Anggaran</label>
                        <select id="rfy" v-model="recordForm.fiscal_year_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="rmonth" class="block text-xs font-semibold text-slate-700">Bulan (1-12)</label>
                        <input id="rmonth" v-model="recordForm.period_month" type="number" min="1" max="12" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="ropd" class="block text-xs font-semibold text-slate-700">OPD</label>
                    <select id="ropd" v-model="recordForm.opd_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="rac" class="block text-xs font-semibold text-slate-700">Kode Rekening</label>
                    <select id="rac" v-model="recordForm.account_code_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="a in accountCodes" :key="a.id" :value="a.id">{{ a.code }} — {{ a.name }}</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="rref" class="block text-xs font-semibold text-slate-700">No. Referensi (SP2D)</label>
                        <input id="rref" v-model="recordForm.transaction_ref" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label for="ramt" class="block text-xs font-semibold text-slate-700">Nominal (Rp)</label>
                        <input id="ramt" v-model="recordForm.amount" type="number" step="0.01" min="0" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label for="rdesc" class="block text-xs font-semibold text-slate-700">Keterangan</label>
                    <input id="rdesc" v-model="recordForm.description" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="createDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>

        <!-- Detail Realization Dialog -->
        <dialog ref="detailDialog" aria-labelledby="det-real-title" class="w-full max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between">
                <div>
                    <h1 id="det-real-title" class="text-lg font-bold text-[#142D4E]">{{ activeRealization?.opd?.name }}</h1>
                    <p class="text-xs text-slate-500">Bulan {{ activeRealization?.period_month }}/{{ activeRealization?.period_year }} &bull; Total {{ formatIdr(activeRealization?.total_amount) }}</p>
                </div>
                <button type="button" class="rounded border border-slate-300 px-3 py-1 text-xs" @click="detailDialog?.close()">Tutup</button>
            </div>
            <div class="mt-4 max-h-96 overflow-y-auto border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left">Referensi</th>
                            <th class="px-3 py-2 text-left">Rekening</th>
                            <th class="px-3 py-2 text-right">Nominal</th>
                            <th class="px-3 py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="d in activeRealization?.details || []" :key="d.id">
                            <td class="px-3 py-2 font-mono">{{ d.transaction_ref }} <span v-if="d.is_reversal" class="text-red-600">(Pembalik)</span></td>
                            <td class="px-3 py-2">{{ d.account_code?.code }} — {{ d.account_code?.name }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ formatIdr(d.amount) }}</td>
                            <td class="px-3 py-2 text-right">
                                <button
                                    v-if="hasPermission('realization.manage') && !d.is_reversal"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded border border-amber-300 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-900"
                                    @click="openCorrectionModal(activeRealization, d)"
                                >
                                    <AlertCircle class="h-3 w-3" />Koreksi
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </dialog>

        <!-- Correction Dialog -->
        <dialog ref="correctionDialog" aria-labelledby="cor-title" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="cor-title" class="text-lg font-bold text-[#142D4E]">Ajukan Koreksi Transaksi</h1>
            <form class="mt-4 space-y-4" @submit.prevent="submitCorrection">
                <div>
                    <label for="camt" class="block text-xs font-semibold text-slate-700">Nominal Seharusnya (Rp)</label>
                    <input id="camt" v-model="correctionForm.corrected_amount" type="number" step="0.01" min="0" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label for="creason" class="block text-xs font-semibold text-slate-700">Alasan Koreksi</label>
                    <textarea id="creason" v-model="correctionForm.reason" rows="3" required minlength="5" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="correctionDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#D99A22] px-4 py-2 text-sm font-semibold text-white">Ajukan Koreksi</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
