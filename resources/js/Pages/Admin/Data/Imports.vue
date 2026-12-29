<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Download, UploadCloud, Play, Send, CheckCircle2, XCircle, Eye } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateTime, translateCategory } from '@/Utils/format';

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
        toast.success('Berkas berhasil diunggah dan diparsing ke area staging.');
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
        toast.success(`Validasi selesai: ${d.valid_rows} valid, ${d.warning_rows} peringatan, ${d.error_rows} galat.`);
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
    <Head title="Impor &amp; Validasi Data" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Mesin Impor &amp; Validasi Staging</h1>
                <p class="text-[13px] text-slate-600">Alur terkontrol: Unduh Template &rarr; Unggah Privat &rarr; Staging &rarr; Validasi &rarr; Persetujuan Verifikator &rarr; Posting Atomik.</p>
            </div>
        </div>

        <!-- Templates -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">1. Unduh Template Excel / CSV</h2>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div v-for="t in templates" :key="t.type" class="rounded-xl border border-slate-200 bg-[#F7F1DE]/45 p-4">
                    <p class="text-[13px] font-bold text-[#0B1F3A]">{{ t.label }}</p>
                    <p class="mt-1 text-xs text-slate-600">Kolom: {{ t.columns.join(', ') }}</p>
                    <div class="mt-3 flex gap-2">
                        <a :href="`/api/v1/imports/templates/${t.type}/download?format=xlsx`" class="inline-flex items-center gap-1 rounded-lg bg-[#0E9A6B] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0b825a]">
                            <Download class="h-3.5 w-3.5" aria-hidden="true" />XLSX
                        </a>
                        <a :href="`/api/v1/imports/templates/${t.type}/download?format=csv`" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-[#0B1F3A] hover:bg-slate-100">
                            <Download class="h-3.5 w-3.5" aria-hidden="true" />CSV
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Upload Form -->
        <section v-if="hasPermission('import.upload')" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">2. Unggah Berkas ke Area Staging</h2>

            <div v-if="uploading" class="mt-4 flex items-center gap-4 rounded-xl border border-[#D4A72C] bg-[#F7F1DE] p-4">
                <img src="/images/brand/pak-gurindam-berhitung-200.webp" alt="Pak Gurindam memproses impor" class="h-14 w-14 object-contain animate-pulse" />
                <div>
                    <p class="text-sm font-bold text-[#0B1F3A]">Sedang membaca dan menyimpan berkas ke staging...</p>
                    <p class="text-[13px] text-slate-700">Mohon tunggu hingga proses parsing selesai.</p>
                </div>
            </div>

            <form class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-3" @submit.prevent="handleUpload">
                <div>
                    <label for="imp-type" class="block text-[13px] font-semibold text-[#0B1F3A]">Jenis Data</label>
                    <select id="imp-type" v-model="uploadForm.data_type" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="BUDGET">Anggaran (APBD)</option>
                        <option value="REALIZATION">Realisasi Belanja</option>
                        <option value="REVENUE">Pendapatan</option>
                        <option value="FINANCING">Pembiayaan</option>
                    </select>
                </div>
                <div>
                    <label for="imp-fy" class="block text-[13px] font-semibold text-[#0B1F3A]">Tahun Anggaran</label>
                    <select id="imp-fy" v-model="uploadForm.fiscal_year_id" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }} — {{ fy.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="imp-src" class="block text-[13px] font-semibold text-[#0B1F3A]">Sumber Data</label>
                    <select id="imp-src" v-model="uploadForm.source_id" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option v-for="s in sources" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="imp-opd" class="block text-[13px] font-semibold text-[#0B1F3A]">Cakupan OPD (Opsional)</label>
                    <select id="imp-opd" v-model="uploadForm.opd_id" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Lintas OPD (Sesuai kolom opd_code)</option>
                        <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                    </select>
                </div>
                <div>
                    <label for="imp-file" class="block text-[13px] font-semibold text-[#0B1F3A]">Berkas (.xlsx, .xls, .csv)</label>
                    <input id="imp-file" ref="fileInput" type="file" accept=".xlsx,.xls,.csv,.txt" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-[#0B1F3A] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white" />
                </div>
                <div class="flex items-end">
                    <button type="submit" :disabled="uploading" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-[#0E9A6B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b825a] disabled:opacity-60">
                        <UploadCloud class="h-4 w-4" aria-hidden="true" />
                        <span>{{ uploading ? 'Mengunggah...' : 'Unggah &amp; Parse' }}</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Batch History Table -->
        <section v-if="batches.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <h2 class="px-5 pt-4 text-base font-bold text-[#0B1F3A]">3. Riwayat Batch Impor &amp; Verifikasi</h2>
            <div role="region" aria-label="Riwayat batch impor" class="table-scroll mt-3">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Berkas &amp; Jenis</th>
                            <th class="px-4 py-3 text-center font-bold">Tahun</th>
                            <th class="px-4 py-3 text-center font-bold">Baris (Valid / Peringatan / Galat)</th>
                            <th class="px-4 py-3 text-center font-bold">Status</th>
                            <th class="px-4 py-3 text-left font-bold">Pengunggah</th>
                            <th class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="b in batches.data" :key="b.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 sticky-col">
                                <p class="font-semibold text-[#0B1F3A]">{{ b.original_filename }}</p>
                                <p class="text-[13px] text-slate-600">{{ translateCategory(b.data_type) }} &bull; {{ b.source?.name }}</p>
                            </td>
                            <td class="px-4 py-3 text-center text-[13px] font-semibold">{{ b.fiscal_year?.year }}</td>
                            <td class="px-4 py-3 text-center font-mono text-xs whitespace-nowrap">
                                {{ b.total_rows }} (<span class="text-[#0E9A6B] font-bold">{{ b.valid_rows }}</span> / <span class="text-[#9c7610] font-bold">{{ b.warning_rows }}</span> / <span class="text-red-700 font-bold">{{ b.error_rows }}</span>)
                            </td>
                            <td class="px-4 py-3 text-center"><StatusBadge :status="b.status" /></td>
                            <td class="px-4 py-3 text-[13px] text-slate-600">
                                <p class="font-medium text-[#0B1F3A]">{{ b.uploader?.name }}</p>
                                <p>{{ formatDateTime(b.created_at) }}</p>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <button type="button" :aria-label="`Pratinjau ${b.original_filename}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openPreview(b)">
                                        <Eye class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Pratinjau
                                    </button>
                                    <a v-if="b.error_rows > 0 || b.warning_rows > 0" :href="`/api/v1/imports/${b.id}/errors/download`" class="rounded-lg border border-red-300 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-800">
                                        Unduh Galat
                                    </a>
                                    <button v-if="hasPermission('import.upload') && ['PARSED', 'VALIDATION_FAILED', 'REJECTED'].includes(b.status)" type="button" class="rounded-lg bg-[#D4A72C] px-2.5 py-1 text-xs font-semibold text-[#0B1F3A]" @click="runValidate(b.id)">
                                        <Play class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Validasi
                                    </button>
                                    <button v-if="hasPermission('import.upload') && b.status === 'VALIDATED'" type="button" class="rounded-lg bg-[#0E9A6B] px-2.5 py-1 text-xs font-semibold text-white" @click="submitBatch(b.id)">
                                        <Send class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ajukan
                                    </button>
                                    <button v-if="hasPermission('import.approve') && b.status === 'SUBMITTED'" type="button" class="rounded-lg bg-[#0E9A6B] px-2.5 py-1 text-xs font-semibold text-white" @click="approveBatch(b.id)">
                                        <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Setujui &amp; Post
                                    </button>
                                    <button v-if="hasPermission('import.approve') && b.status === 'SUBMITTED'" type="button" class="rounded-lg bg-red-600 px-2.5 py-1 text-xs font-semibold text-white" @click="rejectBatch(b.id)">
                                        <XCircle class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="batches.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-[13px]">
                <Link v-for="link in batches.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </section>

        <EmptyState v-else pose="berhitung" title="Belum ada riwayat impor" description="Unggah berkas Excel atau CSV menggunakan template di atas untuk memulai." />

        <!-- Preview Staging Dialog -->
        <dialog ref="previewDialog" aria-labelledby="prev-title" class="w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 id="prev-title" class="text-lg font-bold text-[#0B1F3A]">Pratinjau Baris Staging: {{ activeBatch?.original_filename }}</h1>
                    <p class="text-[13px] text-slate-600">Total {{ activeBatch?.total_rows }} baris</p>
                </div>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold" @click="previewDialog?.close()">Tutup</button>
            </div>
            <div class="mt-4 table-scroll border border-slate-200 rounded-lg">
                <table class="min-w-full divide-y divide-slate-200 text-[13px]">
                    <thead class="bg-slate-50 text-[#0B1F3A]">
                        <tr>
                            <th class="px-3 py-2 text-left font-bold">Baris</th>
                            <th class="px-3 py-2 text-center font-bold">Status</th>
                            <th class="px-3 py-2 text-left font-bold">Data Mentah</th>
                            <th class="px-3 py-2 text-left font-bold">Pesan Validasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in previewRows" :key="row.id">
                            <td class="px-3 py-2 font-mono text-xs sticky-col">{{ row.row_number }}</td>
                            <td class="px-3 py-2 text-center"><StatusBadge :status="row.validation_status" /></td>
                            <td class="px-3 py-2 font-mono text-xs max-w-sm truncate" :title="JSON.stringify(row.raw_data)">{{ JSON.stringify(row.raw_data) }}</td>
                            <td class="px-3 py-2 text-red-700">{{ (row.errors || row.warnings || []).join('; ') || '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </dialog>
    </AdminLayout>
</template>
