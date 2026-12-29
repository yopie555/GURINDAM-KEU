<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Send, CheckCircle2, XCircle, Eye } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatIdr } from '@/Utils/format';

const props = defineProps({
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

const draftForm = ref({
    budget_version_id: props.versions?.[0]?.id || '',
    opd_id: props.opds?.[0]?.id || '',
    account_code_id: props.accountCodes?.[0]?.id || '',
    description: 'Rincian Anggaran Operasional',
    amount: '100000000.00',
});

function changeYear(e) {
    router.get('/admin/budgets', { fiscal_year: e.target.value });
}

async function createDraft() {
    try {
        await axios.post('/api/v1/budgets', {
            budget_version_id: draftForm.value.budget_version_id,
            opd_id: draftForm.value.opd_id,
            details: [{
                account_code_id: draftForm.value.account_code_id,
                description: draftForm.value.description,
                amount: draftForm.value.amount,
            }],
        });
        toast.success('Draft anggaran berhasil disimpan.');
        createDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan anggaran.');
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
        toast.success(approved ? 'Anggaran disetujui.' : 'Anggaran dikembalikan (ditolak).');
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
                <h1 class="text-2xl font-bold text-[#142D4E]">Pengelolaan APBD &amp; Anggaran OPD</h1>
                <p class="text-sm text-slate-600">Kelola versi anggaran, rincian DPA/RKA per OPD, pengajuan, dan persetujuan.</p>
            </div>

            <div class="flex items-center gap-2.5">
                <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <button
                    v-if="hasPermission('budget.manage')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                    @click="createDialog?.showModal()"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Input Rincian Draft</span>
                </button>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Daftar anggaran OPD" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">OPD</th>
                            <th class="px-4 py-3 text-left font-semibold">Versi</th>
                            <th class="px-4 py-3 text-right font-semibold">Total Pagu</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="b in budgets.data" :key="b.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ b.opd?.name }}</p>
                                <p class="font-mono text-xs text-slate-500">{{ b.opd?.code }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-slate-700">
                                {{ b.budget_version?.version_code }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums text-[#142D4E]">
                                {{ formatIdr(b.total_amount) }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <StatusBadge :status="b.status" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" class="rounded border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100" @click="inspectBudget(b.id)">
                                        <Eye class="inline h-3.5 w-3.5 mr-1" />Detail
                                    </button>
                                    <button
                                        v-if="hasPermission('budget.manage') && (b.status === 'DRAFT' || b.status === 'REJECTED')"
                                        type="button"
                                        class="rounded bg-[#2563EB] px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700"
                                        @click="submitBudget(b.id)"
                                    >
                                        <Send class="inline h-3.5 w-3.5 mr-1" />Ajukan
                                    </button>
                                    <button
                                        v-if="hasPermission('budget.approve') && b.status === 'SUBMITTED'"
                                        type="button"
                                        class="rounded bg-[#16A34A] px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700"
                                        @click="verifyBudget(b.id, true)"
                                    >
                                        <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" />Setujui
                                    </button>
                                    <button
                                        v-if="hasPermission('budget.approve') && b.status === 'SUBMITTED'"
                                        type="button"
                                        class="rounded bg-red-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-red-700"
                                        @click="verifyBudget(b.id, false)"
                                    >
                                        <XCircle class="inline h-3.5 w-3.5 mr-1" />Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="budgets.links?.length > 3" class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                <span>Menampilkan {{ budgets.from }}-{{ budgets.to }} dari {{ budgets.total }}</span>
                <div class="flex gap-1">
                    <Link
                        v-for="link in budgets.links"
                        :key="link.label"
                        :href="link.url || '#'"
                        :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white border-[#142D4E]' : 'bg-white border-slate-200', !link.url ? 'opacity-40 pointer-events-none' : '']"
                    ><span v-html="link.label" /></Link>
                </div>
            </div>
        </div>

        <!-- Create Draft Dialog -->
        <dialog ref="createDialog" aria-labelledby="new-budget-title" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="new-budget-title" class="text-lg font-bold text-[#142D4E]">Tambah Rincian Draft Anggaran</h1>
            <form class="mt-4 space-y-4" @submit.prevent="createDraft">
                <div>
                    <label for="bv" class="block text-xs font-semibold text-slate-700">Versi Anggaran</label>
                    <select id="bv" v-model="draftForm.budget_version_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="v in versions" :key="v.id" :value="v.id">{{ v.version_code }} — {{ v.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="opd" class="block text-xs font-semibold text-slate-700">OPD</label>
                    <select id="opd" v-model="draftForm.opd_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="ac" class="block text-xs font-semibold text-slate-700">Kode Rekening</label>
                    <select id="ac" v-model="draftForm.account_code_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="a in accountCodes" :key="a.id" :value="a.id">{{ a.code }} — {{ a.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="desc" class="block text-xs font-semibold text-slate-700">Uraian</label>
                    <input id="desc" v-model="draftForm.description" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label for="amt" class="block text-xs font-semibold text-slate-700">Nominal (Rp)</label>
                    <input id="amt" v-model="draftForm.amount" type="number" step="0.01" min="0" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="createDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Simpan Draft</button>
                </div>
            </form>
        </dialog>

        <!-- Detail Dialog -->
        <dialog ref="detailDialog" aria-labelledby="detail-budget-title" class="w-full max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 id="detail-budget-title" class="text-lg font-bold text-[#142D4E]">{{ activeBudget?.opd?.name }}</h1>
                    <p class="text-xs text-slate-500">{{ activeBudget?.budget_version?.version_code }} &bull; Total: {{ formatIdr(activeBudget?.total_amount) }}</p>
                </div>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1 text-xs" @click="detailDialog?.close()">Tutup</button>
            </div>
            <div class="mt-4 max-h-96 overflow-y-auto border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left">Rekening</th>
                            <th class="px-3 py-2 text-left">Uraian</th>
                            <th class="px-3 py-2 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="d in activeBudget?.details || []" :key="d.id">
                            <td class="px-3 py-2 font-mono">{{ d.account_code?.code }}</td>
                            <td class="px-3 py-2">{{ d.description || d.account_code?.name }}</td>
                            <td class="px-3 py-2 text-right tabular-nums font-medium">{{ formatIdr(d.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </dialog>
    </AdminLayout>
</template>
