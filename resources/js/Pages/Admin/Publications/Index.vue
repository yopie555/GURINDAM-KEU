<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, RefreshCw, Send, CheckCircle2, Globe, Archive, XCircle, Upload } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateTime } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    publications: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();
const createDialog = ref(null);
const docDialog = ref(null);
const docTargetId = ref(null);
const docFile = ref(null);

const form = ref({
    title: 'Publikasi Transparansi Keuangan TA 2026 (DATA SIMULASI)',
    publication_type: 'ANNUAL_TRANSPARENCY',
    fiscal_year_id: props.fiscalYears?.[0]?.id || '',
    period_month: 12,
    summary_notes: 'Ringkasan APBD, pendapatan, belanja, dan serapan OPD.',
});

const docForm = ref({ title: '', description: '' });

async function createDraft() {
    try {
        await axios.post('/api/v1/publications', form.value);
        toast.success('Draft publikasi & snapshot data berhasil dibuat.');
        createDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal membuat publikasi.');
    }
}

async function refreshSnapshot(id) {
    try {
        await axios.post(`/api/v1/publications/${id}/refresh-snapshot`);
        toast.success('Snapshot draft berhasil diperbarui.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal memperbarui snapshot.');
    }
}

async function transition(id, status) {
    try {
        await axios.post(`/api/v1/publications/${id}/transition`, {
            status,
            notes: status === 'REJECTED' ? 'Perlu peninjauan ulang catatan metodologi.' : null,
        });
        toast.success(`Status publikasi diperbarui ke ${status}.`);
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal memperbarui status.');
    }
}

function openDocModal(id) {
    docTargetId.value = id;
    docForm.value = { title: '', description: '' };
    docDialog.value?.showModal();
}

async function uploadDoc() {
    const file = docFile.value?.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('file', file);
    fd.append('title', docForm.value.title);
    if (docForm.value.description) fd.append('description', docForm.value.description);

    try {
        await axios.post(`/api/v1/publications/${docTargetId.value}/documents`, fd);
        toast.success('Dokumen publik berhasil dilampirkan.');
        docDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengunggah dokumen.');
    }
}
</script>

<template>
    <Head title="Publikasi Portal Transparansi" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Manajemen Publikasi &amp; Snapshot Publik</h1>
                <p class="text-sm text-slate-600">Alur: DRAFT &rarr; SUBMITTED &rarr; APPROVED &rarr; PUBLISHED &rarr; ARCHIVED. Snapshot PUBLISHED bersifat immutable.</p>
            </div>
            <button v-if="hasPermission('publication.manage')" type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white" @click="createDialog?.showModal()">
                <Plus class="h-4 w-4" />Buat Snapshot Draft
            </button>
        </div>

        <div class="space-y-4">
            <div v-for="pub in publications.data" :key="pub.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <StatusBadge :status="pub.status" />
                            <span class="text-xs font-mono text-slate-500">v{{ pub.version }} &bull; TA {{ pub.fiscal_year?.year }}</span>
                        </div>
                        <h2 class="mt-1.5 text-base font-bold text-[#142D4E]">{{ pub.title }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ pub.publication_type }} &bull; Terbit: {{ formatDateTime(pub.published_at) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <button v-if="hasPermission('publication.manage') && ['DRAFT', 'REJECTED'].includes(pub.status)" type="button" class="rounded border border-slate-300 px-2.5 py-1 text-xs" @click="refreshSnapshot(pub.id)">
                            <RefreshCw class="inline h-3 w-3 mr-1" />Refresh Snapshot
                        </button>
                        <button v-if="hasPermission('publication.manage') && ['DRAFT', 'REJECTED'].includes(pub.status)" type="button" class="rounded border border-slate-300 px-2.5 py-1 text-xs" @click="openDocModal(pub.id)">
                            <Upload class="inline h-3 w-3 mr-1" />Lampirkan Dokumen
                        </button>
                        <button v-if="hasPermission('publication.manage') && ['DRAFT', 'REJECTED'].includes(pub.status)" type="button" class="rounded bg-[#2563EB] px-2.5 py-1 text-xs font-semibold text-white" @click="transition(pub.id, 'SUBMITTED')">
                            <Send class="inline h-3 w-3 mr-1" />Ajukan
                        </button>
                        <button v-if="hasPermission('publication.approve') && ['SUBMITTED', 'UNDER_REVIEW'].includes(pub.status)" type="button" class="rounded bg-[#16A34A] px-2.5 py-1 text-xs font-semibold text-white" @click="transition(pub.id, 'APPROVED')">
                            <CheckCircle2 class="inline h-3 w-3 mr-1" />Setujui
                        </button>
                        <button v-if="hasPermission('publication.approve') && ['SUBMITTED', 'UNDER_REVIEW', 'APPROVED'].includes(pub.status)" type="button" class="rounded bg-red-600 px-2.5 py-1 text-xs font-semibold text-white" @click="transition(pub.id, 'REJECTED')">
                            <XCircle class="inline h-3 w-3 mr-1" />Tolak
                        </button>
                        <button v-if="hasPermission('publication.approve') && pub.status === 'APPROVED'" type="button" class="rounded bg-[#142D4E] px-2.5 py-1 text-xs font-semibold text-white" @click="transition(pub.id, 'PUBLISHED')">
                            <Globe class="inline h-3 w-3 mr-1" />Terbitkan ke Publik
                        </button>
                        <button v-if="hasPermission('publication.approve') && pub.status === 'PUBLISHED'" type="button" class="rounded border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700" @click="transition(pub.id, 'ARCHIVED')">
                            <Archive class="inline h-3 w-3 mr-1" />Arsipkan
                        </button>
                    </div>
                </div>

                <div v-if="pub.documents?.length" class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                    <span v-for="doc in pub.documents" :key="doc.id" class="rounded bg-slate-100 px-2.5 py-1 text-xs text-slate-700">
                        Dokumen: {{ doc.title }} ({{ doc.original_filename }})
                    </span>
                </div>
            </div>
        </div>

        <dialog ref="createDialog" aria-labelledby="pub-dlg" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="pub-dlg" class="text-lg font-bold text-[#142D4E]">Buat Draft &amp; Snapshot Publikasi</h1>
            <form class="mt-4 space-y-3" @submit.prevent="createDraft">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Publikasi</label>
                    <input v-model="form.title" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Jenis</label>
                        <select v-model="form.publication_type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="ANNUAL_TRANSPARENCY">Transparansi Tahunan</option>
                            <option value="APBD_SUMMARY">Ringkasan APBD</option>
                            <option value="REALIZATION_REPORT">Laporan Realisasi</option>
                            <option value="OPD_PERFORMANCE">Kinerja OPD</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Tahun Anggaran</label>
                        <select v-model="form.fiscal_year_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Ringkasan</label>
                    <textarea v-model="form.summary_notes" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border px-4 py-2 text-sm" @click="createDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Tangkap Snapshot &amp; Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog ref="docDialog" aria-labelledby="doc-dlg" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="doc-dlg" class="text-lg font-bold text-[#142D4E]">Lampirkan Dokumen Publik</h1>
            <form class="mt-4 space-y-3" @submit.prevent="uploadDoc">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Judul Dokumen</label>
                    <input v-model="docForm.title" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Berkas (PDF/XLSX/CSV/DOCX)</label>
                    <input ref="docFile" type="file" accept=".pdf,.xlsx,.csv,.docx" required class="mt-1 w-full text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border px-4 py-2 text-sm" @click="docDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Unggah</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
