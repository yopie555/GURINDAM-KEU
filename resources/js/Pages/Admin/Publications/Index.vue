<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, RefreshCw, Send, CheckCircle2, Globe, Archive, XCircle, Upload, Eye, Download } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateTime, formatIdr, formatPct, translateCategory } from '@/Utils/format';

const props = defineProps({
    fiscalYears: Array,
    publications: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();
const createDialog = ref(null);
const docDialog = ref(null);
const previewDialog = ref(null);
const activePub = ref(null);
const docTargetId = ref(null);
const docFile = ref(null);

const form = ref({
    title: '',
    publication_type: 'ANNUAL_TRANSPARENCY',
    fiscal_year_id: props.fiscalYears?.[0]?.id || '',
    period_month: 12,
    summary_notes: '',
});

const docForm = ref({ title: '', description: '' });

function openCreate() {
    form.value = {
        title: '',
        publication_type: 'ANNUAL_TRANSPARENCY',
        fiscal_year_id: props.fiscalYears?.[0]?.id || '',
        period_month: 12,
        summary_notes: '',
    };
    createDialog.value?.showModal();
}

async function createDraft() {
    if (!form.value.title.trim()) {
        toast.error('Judul publikasi wajib diisi.');
        return;
    }
    try {
        await axios.post('/api/v1/publications', form.value);
        toast.success('Draf publikasi dan snapshot data berhasil dibuat.');
        createDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal membuat publikasi.');
    }
}

async function inspectPublication(id) {
    const res = await axios.get(`/api/v1/publications/${id}`);
    activePub.value = res.data.data;
    previewDialog.value?.showModal();
}

async function refreshSnapshot(id) {
    try {
        await axios.post(`/api/v1/publications/${id}/refresh-snapshot`);
        toast.success('Snapshot draf berhasil diperbarui.');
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
        toast.success('Status publikasi berhasil diperbarui.');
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
    if (!file) {
        toast.error('Pilih berkas terlebih dahulu.');
        return;
    }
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
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Manajemen Publikasi &amp; Snapshot Publik</h1>
                <p class="text-[13px] text-slate-600">Alur: Draf &rarr; Diajukan &rarr; Disetujui &rarr; Diterbitkan &rarr; Diarsipkan. Snapshot terbit bersifat immutable.</p>
            </div>
            <button v-if="hasPermission('publication.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Buat Snapshot Draf
            </button>
        </div>

        <div v-if="publications.data?.length" class="space-y-4">
            <div v-for="pub in publications.data" :key="pub.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <StatusBadge :status="pub.status" />
                            <span class="font-mono text-xs font-semibold text-slate-600">Versi {{ pub.version }} &bull; TA {{ pub.fiscal_year?.year }}</span>
                        </div>
                        <h2 class="mt-2 text-base font-bold text-[#0B1F3A]">{{ pub.title }}</h2>
                        <p class="mt-0.5 text-[13px] text-slate-600">
                            {{ translateCategory(pub.publication_type) }} &bull; Terbit: {{ formatDateTime(pub.published_at) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-[#0B1F3A]" @click="inspectPublication(pub.id)">
                            <Eye class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Pratinjau Snapshot
                        </button>
                        <button v-if="hasPermission('publication.manage') && ['DRAFT', 'REJECTED'].includes(pub.status)" type="button" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold" @click="refreshSnapshot(pub.id)">
                            <RefreshCw class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Perbarui Snapshot
                        </button>
                        <button v-if="hasPermission('publication.manage') && ['DRAFT', 'REJECTED'].includes(pub.status)" type="button" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold" @click="openDocModal(pub.id)">
                            <Upload class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Lampirkan Dokumen
                        </button>
                        <button v-if="hasPermission('publication.manage') && ['DRAFT', 'REJECTED'].includes(pub.status)" type="button" class="rounded-lg bg-[#0E9A6B] px-2.5 py-1.5 text-xs font-semibold text-white" @click="transition(pub.id, 'SUBMITTED')">
                            <Send class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ajukan
                        </button>
                        <button v-if="hasPermission('publication.approve') && ['SUBMITTED', 'UNDER_REVIEW'].includes(pub.status)" type="button" class="rounded-lg bg-[#0E9A6B] px-2.5 py-1.5 text-xs font-semibold text-white" @click="transition(pub.id, 'APPROVED')">
                            <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Setujui
                        </button>
                        <button v-if="hasPermission('publication.approve') && ['SUBMITTED', 'UNDER_REVIEW', 'APPROVED'].includes(pub.status)" type="button" class="rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white" @click="transition(pub.id, 'REJECTED')">
                            <XCircle class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Tolak
                        </button>
                        <button v-if="hasPermission('publication.approve') && pub.status === 'APPROVED'" type="button" class="rounded-lg bg-[#0B1F3A] px-2.5 py-1.5 text-xs font-semibold text-white" @click="transition(pub.id, 'PUBLISHED')">
                            <Globe class="inline h-3.5 w-3.5 mr-1 text-[#D4A72C]" aria-hidden="true" />Terbitkan ke Publik
                        </button>
                        <button v-if="hasPermission('publication.approve') && pub.status === 'PUBLISHED'" type="button" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700" @click="transition(pub.id, 'ARCHIVED')">
                            <Archive class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Tarik / Arsipkan
                        </button>
                    </div>
                </div>

                <div v-if="pub.documents?.length" class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                    <a
                        v-for="doc in pub.documents"
                        :key="doc.id"
                        :href="pub.status === 'PUBLISHED' ? `/api/v1/public/reports/${doc.id}/download` : undefined"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#F7F1DE] border border-[#D4A72C]/50 px-3 py-1 text-xs font-semibold text-[#0B1F3A]"
                    >
                        <Download class="h-3.5 w-3.5 text-[#0E9A6B]" aria-hidden="true" />
                        <span>{{ doc.title }} ({{ doc.original_filename }})</span>
                    </a>
                </div>
            </div>

            <div v-if="publications.links?.length > 3" class="flex justify-end gap-1 text-[13px]">
                <Link v-for="link in publications.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <EmptyState v-else pose="netral" title="Belum ada publikasi" description="Buat draf snapshot publikasi untuk menayangkan ringkasan keuangan ke portal publik." />

        <!-- Preview Snapshot Dialog -->
        <dialog ref="previewDialog" aria-labelledby="pub-prev-title" class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 id="pub-prev-title" class="text-lg font-bold text-[#0B1F3A]">{{ activePub?.title }}</h1>
                    <p class="text-[13px] text-slate-600">Versi {{ activePub?.version }} &bull; Terbit: {{ formatDateTime(activePub?.published_at) }}</p>
                </div>
                <button type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold" @click="previewDialog?.close()">Tutup</button>
            </div>
            <div v-if="activePub" class="mt-4 space-y-3 text-sm">
                <div v-for="it in activePub.items" :key="it.id" class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0E9A6B]">{{ it.item_type }}</p>
                    <div v-if="it.item_type === 'OVERVIEW'" class="mt-2 grid grid-cols-2 gap-2 text-[13px]">
                        <p>Pagu APBD: <strong>{{ formatIdr(it.payload.budget_total) }}</strong></p>
                        <p>Realisasi: <strong>{{ formatIdr(it.payload.realization_total) }}</strong> ({{ formatPct(it.payload.realization_percentage) }})</p>
                        <p>Target Pendapatan: <strong>{{ formatIdr(it.payload.revenue_target) }}</strong></p>
                        <p>Realisasi Pendapatan: <strong>{{ formatIdr(it.payload.revenue_realization) }}</strong> ({{ formatPct(it.payload.revenue_percentage) }})</p>
                    </div>
                    <p v-else class="mt-1 text-[13px] text-slate-600">
                        Snapshot berisi {{ Array.isArray(it.payload) ? it.payload.length : 1 }} entri ({{ it.source_reference }}).
                    </p>
                </div>
            </div>
        </dialog>

        <dialog ref="createDialog" aria-labelledby="pub-dlg" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="pub-dlg" class="text-lg font-bold text-[#0B1F3A]">Buat Draf &amp; Snapshot Publikasi</h1>
            <form novalidate class="mt-4 space-y-3.5" @submit.prevent="createDraft">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Judul Publikasi <span class="text-red-600">*</span></label>
                    <input v-model="form.title" type="text" required placeholder="Contoh: Ringkasan Transparansi APBD TA 2026" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0B1F3A]">Jenis Publikasi</label>
                        <select v-model="form.publication_type" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="ANNUAL_TRANSPARENCY">Transparansi Tahunan</option>
                            <option value="APBD_SUMMARY">Ringkasan APBD</option>
                            <option value="REALIZATION_REPORT">Laporan Realisasi</option>
                            <option value="OPD_PERFORMANCE">Kinerja OPD</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0B1F3A]">Tahun Anggaran</label>
                        <select v-model="form.fiscal_year_id" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.id">{{ fy.year }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Ringkasan Catatan</label>
                    <textarea v-model="form.summary_notes" rows="3" placeholder="Penjelasan singkat untuk masyarakat" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="createDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Tangkap Snapshot &amp; Simpan</button>
                </div>
            </form>
        </dialog>

        <dialog ref="docDialog" aria-labelledby="doc-dlg" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="doc-dlg" class="text-lg font-bold text-[#0B1F3A]">Lampirkan Dokumen Publik</h1>
            <form novalidate class="mt-4 space-y-3" @submit.prevent="uploadDoc">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Judul Dokumen <span class="text-red-600">*</span></label>
                    <input v-model="docForm.title" type="text" required placeholder="Contoh: Lampiran Ringkasan APBD PDF" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Berkas (PDF/XLSX/CSV/DOCX) <span class="text-red-600">*</span></label>
                    <input ref="docFile" type="file" accept=".pdf,.xlsx,.csv,.docx" required class="mt-1 w-full text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="docDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Unggah</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
