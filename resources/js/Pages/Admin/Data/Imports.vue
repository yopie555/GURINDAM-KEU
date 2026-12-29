<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Download, UploadCloud, Play, Send, CheckCircle2, XCircle, Eye } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateTime } from '@/Utils/format';

const props = defineProps({
    templates: Array,
    sources: Array,
    fiscalYears: Array,
    budgetVersions: Array,
    opds: Array,
    batches: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();

const fileInput = ref(null);
const uploading = ref(false);
const previewDialog = ref(null);
const activeBatch = ref(null);
const previewRows = ref([]);

const uploadForm = ref({
    data_type: 'REALIZATION',
    fiscal_year_id: props.fiscalYears?.[0]?.id || '',
    source_id: props.sources?.[0]?.id || '',
    opd_id: '',
    budget_version_id: props.budgetVersions?.[0]?.id || '',
});

async function handleUpload() {
    const file = fileInput.value?.files?.[0];
    if (!file) {
        toast.warning('Pilih berkas Excel (.xlsx/.xls) atau CSV terlebih dahulu.');
        return;
    }

    const fd = new FormData();
    fd.append('file', file);
    fd.append('data_type', uploadForm.value.data_type);
    fd.append('fiscal_year_id', uploadForm.value.fiscal_year_id);
    fd.append('source_id', uploadForm.value.source_id);
    if (uploadForm.value.opd_id) fd.append('opd_id', uploadForm.value.opd_id);
    if (uploadForm.value.budget_version_id) fd.append('budget_version_id', uploadForm.value.budget_version_id);

    uploading.value = true;
    try {
        await axios.post('/api/v1/imports/upload', fd);
        toast.success('Berkas berhasil diunggah dan diparsing ke tabel staging.');
        fileInput.value.value = '';
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengunggah berkas.');
    } finally {
        uploading.value = false;
    }
}

async function runValidate(batchId) {
    try {
        const res = await axios.post(`/api/v1/imports/${batchId}/validate`);
        const d = res.data.data;
        toast.success(`Validasi selesai: ${d.valid_rows} valid, ${d.warning_rows} warning, ${d.error_rows} error.`);
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal memvalidasi batch.');
    }
}

async function openPreview(batch) {
    activeBatch.value = batch;
    const res = await axios.get(`/api/v1/imports/${batch.id}/preview`);
    previewRows.value = res.data.data || [];
    previewDialog.value?.showModal();
}

async function submitBatch(batchId) {
    try {
        await axios.post(`/api/v1/imports/${batchId}/submit`);
        toast.success('Batch berhasil diajukan ke verifikator.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengajukan batch.');
    }
}

async function approveBatch(batchId) {
    try {
        await axios.post(`/api/v1/imports/${batchId}/approve`, { notes: 'Disetujui melalui panel verifikasi' });
        toast.success('Batch disetujui dan diposting ke tabel operasional.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyetujui batch.');
    }
}

async function rejectBatch(batchId) {
    try {
        await axios.post(`/api/v1/imports/${batchId}/reject`, { notes: 'Ditolak karena ketidaksesuaian data sumber.' });
        toast.warning('Batch ditolak.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menolak batch.');
    }
}
</script>

<template>
    <Head title="Import &amp; Validasi Data" />
    <AdminLayout>
        <div>
            <h1 class="text-2xl font-bold text-[#142D4E]">Import Engine &amp; Validasi Staging</h1>
            <p class="text-sm text-slate-600">Alur terkontrol: Template &rarr; Unggah Privat &rarr; Staging &rarr; Validasi &rarr; Persetujuan Verifikator &rarr; Posting Atomik.</p>
        </div>

        <!-- Templates -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#142D4E]">1. Unduh Template Excel / CSV</h2>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div v-for="t in templates" :key="t.type" class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5">
                    <p class="text-xs font-bold text-[#142D4E]">{{ t.label }}</p>
                    <p class="mt-1 text-[11px] text-slate-500">Kolom: {{ t.columns.join(', ') }}</p>
                    <div class="mt-2.5 flex gap-2">
                        <a :href="`/api/v1/imports/templates/${t.type}/download?format=xlsx`" class="inline-flex items-center gap-1 rounded bg-white border border-slate-300 px-2.5 py-1 text-xs font-medium text-[#142D4E] hover:bg-slate-100">
                            <Download class="h-3 w-3" />XLSX
                        </a>
                        <a :href="`/api/v1/imports/templates/${t.type}/download?format=csv`" class="inline-flex items-center gap-1 rounded bg-white border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                            <Download class="h-3 w-3" />CSV
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Upload Form -->
        <section v-if="hasPermission('import.upload')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-[#142D4E]">2. Unggah Berkas ke Area Staging</h2>
            <form class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3" @submit.prevent="handleUpload">
                <div>
                    <label for="imp-type" class="block text-xs font-semibold text-slate-700">Jenis Data</label>
                    <select id="imp-type" v-model="uploadForm.data_type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="BUDGET">Anggaran (BUDGET)</option>
                        <option value="REALIZATION">Realisasi Belanja (REALIZATION)</option>
                        <option value="REVENUE">Pendapatan (REVENUE)</option>
                        <option value="FINANCING">Pembiayaan (FINANCING)</option>
                    </select>
                </div>
                <div>
                    <label for="imp-fy" class="block text-xs font-semibold text-slate-700">Tahun Anggaran</label>
                    <select id="imp-fy" v-model="uploadForm.fiscal_year_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }} — {{ fy.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="imp-src" class="block text-xs font-semibold text-slate-700">Sumber Data</label>
                    <select id="imp-src" v-model="uploadForm.source_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="s in sources" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="imp-opd" class="block text-xs font-semibold text-slate-700">Scope OPD (Opsional)</label>
                    <select id="imp-opd" v-model="uploadForm.opd_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Lintas OPD (Sesuai kolom opd_code)</option>
                        <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="imp-file" class="block text-xs font-semibold text-slate-700">Berkas (.xlsx, .xls, .csv)</label>
                    <input id="imp-file" ref="fileInput" type="file" accept=".xlsx,.xls,.csv,.txt" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm file:mr-3 file:rounded file:border-0 file:bg-[#142D4E] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white" />
                </div>
                <div class="flex items-end">
                    <button type="submit" :disabled="uploading" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-60">
                        <UploadCloud class="h-4 w-4" aria-hidden="true" />
                        <span>{{ uploading ? 'Mengunggah...' : 'Unggah &amp; Parse' }}</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Batch History Table -->
        <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <h2 class="px-5 pt-4 text-base font-semibold text-[#142D4E]">3. Riwayat Batch Impor &amp; Verifikasi</h2>
            <div tabindex="0" role="region" aria-label="Riwayat batch impor" class="table-wrapper mt-3">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Berkas &amp; Jenis</th>
                            <th class="px-4 py-3 text-center font-semibold">Tahun</th>
                            <th class="px-4 py-3 text-center font-semibold">Baris (V / W / E)</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                            <th class="px-4 py-3 text-left font-semibold">Pengunggah</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="b in batches.data" :key="b.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ b.original_filename }}</p>
                                <p class="text-xs text-slate-500">{{ b.data_type }} &bull; {{ b.source?.name }}</p>
                            </td>
                            <td class="px-4 py-3 text-center text-xs font-semibold">{{ b.fiscal_year?.year }}</td>
                            <td class="px-4 py-3 text-center font-mono text-xs">
                                {{ b.total_rows }} (<span class="text-emerald-700">{{ b.valid_rows }}</span> / <span class="text-amber-700">{{ b.warning_rows }}</span> / <span class="text-red-700">{{ b.error_rows }}</span>)
                            </td>
                            <td class="px-4 py-3 text-center"><StatusBadge :status="b.status" /></td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <p>{{ b.uploader?.name }}</p>
                                <p>{{ formatDateTime(b.created_at) }}</p>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button" class="rounded border border-slate-200 px-2 py-1 text-xs" @click="openPreview(b)">
                                        <Eye class="inline h-3.5 w-3.5 mr-1" />Pratinjau
                                    </button>
                                    <a v-if="b.error_rows > 0 || b.warning_rows > 0" :href="`/api/v1/imports/${b.id}/errors/download`" class="rounded border border-red-200 bg-red-50 px-2 py-1 text-xs font-medium text-red-700">
                                        Unduh Error
                                    </a>
                                    <button v-if="hasPermission('import.upload') && ['PARSED', 'VALIDATION_FAILED', 'REJECTED'].includes(b.status)" type="button" class="rounded bg-amber-600 px-2.5 py-1 text-xs font-semibold text-white" @click="runValidate(b.id)">
                                        <Play class="inline h-3 w-3 mr-1" />Validasi
                                    </button>
                                    <button v-if="hasPermission('import.upload') && b.status === 'VALIDATED'" type="button" class="rounded bg-[#2563EB] px-2.5 py-1 text-xs font-semibold text-white" @click="submitBatch(b.id)">
                                        <Send class="inline h-3 w-3 mr-1" />Ajukan
                                    </button>
                                    <button v-if="hasPermission('import.approve') && b.status === 'SUBMITTED'" type="button" class="rounded bg-[#16A34A] px-2.5 py-1 text-xs font-semibold text-white" @click="approveBatch(b.id)">
                                        <CheckCircle2 class="inline h-3 w-3 mr-1" />Setujui &amp; Post
                                    </button>
                                    <button v-if="hasPermission('import.approve') && b.status === 'SUBMITTED'" type="button" class="rounded bg-red-600 px-2.5 py-1 text-xs font-semibold text-white" @click="rejectBatch(b.id)">
                                        <XCircle class="inline h-3 w-3 mr-1" />Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="batches.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-xs">
                <Link v-for="link in batches.links" :key="link.label" :href="link.url || '#'" :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </section>

        <!-- Preview Staging Dialog -->
        <dialog ref="previewDialog" aria-labelledby="prev-title" class="w-full max-w-4xl rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between">
                <div>
                    <h1 id="prev-title" class="text-lg font-bold text-[#142D4E]">Pratinjau Baris Staging: {{ activeBatch?.original_filename }}</h1>
                    <p class="text-xs text-slate-500">Status: {{ activeBatch?.status }} &bull; Total {{ activeBatch?.total_rows }} baris</p>
                </div>
                <button type="button" class="rounded border px-3 py-1 text-xs" @click="previewDialog?.close()">Tutup</button>
            </div>
            <div class="mt-4 max-h-96 overflow-auto border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left">Baris</th>
                            <th class="px-3 py-2 text-center">Status</th>
                            <th class="px-3 py-2 text-left">Data Mentah</th>
                            <th class="px-3 py-2 text-left">Pesan Validasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in previewRows" :key="row.id">
                            <td class="px-3 py-2 font-mono">{{ row.row_number }}</td>
                            <td class="px-3 py-2 text-center"><StatusBadge :status="row.validation_status" /></td>
                            <td class="px-3 py-2 font-mono text-[11px] max-w-sm truncate">{{ JSON.stringify(row.raw_data) }}</td>
                            <td class="px-3 py-2 text-red-700">{{ (row.errors || row.warnings || []).join('; ') || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </dialog>
    </AdminLayout>
</template>
