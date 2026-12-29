<script setup>
import { computed } from 'vue';
import { CheckCircle2, Clock, FileEdit, Send, XCircle, AlertTriangle, Archive, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    status: { type: String, required: true },
});

const meta = computed(() => {
    switch (props.status) {
        case 'APPROVED':
            return { label: 'Disetujui', cls: 'bg-emerald-50 text-emerald-900 border-emerald-300', icon: CheckCircle2 };
        case 'PUBLISHED':
            return { label: 'Diterbitkan', cls: 'bg-emerald-100 text-emerald-950 border-emerald-400', icon: ShieldCheck };
        case 'POSTED':
            return { label: 'Diposting', cls: 'bg-emerald-50 text-emerald-900 border-emerald-300', icon: CheckCircle2 };
        case 'VALID':
        case 'VALIDATED':
            return { label: 'Tervalidasi', cls: 'bg-emerald-50 text-emerald-900 border-emerald-300', icon: CheckCircle2 };
        case 'VERIFIED':
            return { label: 'Terverifikasi', cls: 'bg-emerald-50 text-emerald-900 border-emerald-300', icon: CheckCircle2 };
        case 'ACTIVE':
            return { label: 'Aktif', cls: 'bg-emerald-50 text-emerald-900 border-emerald-300', icon: CheckCircle2 };
        case 'SUBMITTED':
            return { label: 'Diajukan', cls: 'bg-amber-50 text-amber-950 border-[#D4A72C]', icon: Send };
        case 'UNDER_REVIEW':
            return { label: 'Ditinjau', cls: 'bg-amber-50 text-amber-950 border-[#D4A72C]', icon: Clock };
        case 'PARSED':
            return { label: 'Diparsing', cls: 'bg-slate-100 text-slate-800 border-slate-300', icon: Clock };
        case 'CORRECTED':
            return { label: 'Dikoreksi', cls: 'bg-amber-50 text-amber-950 border-[#D4A72C]', icon: AlertTriangle };
        case 'REJECTED':
            return { label: 'Ditolak', cls: 'bg-red-50 text-red-900 border-red-300', icon: XCircle };
        case 'ERROR':
            return { label: 'Galat', cls: 'bg-red-50 text-red-900 border-red-300', icon: XCircle };
        case 'VALIDATION_FAILED':
            return { label: 'Validasi Gagal', cls: 'bg-red-50 text-red-900 border-red-300', icon: XCircle };
        case 'POST_FAILED':
            return { label: 'Posting Gagal', cls: 'bg-red-50 text-red-900 border-red-300', icon: XCircle };
        case 'WARNING':
            return { label: 'Peringatan', cls: 'bg-amber-50 text-amber-950 border-[#D4A72C]', icon: AlertTriangle };
        case 'PENDING':
            return { label: 'Menunggu', cls: 'bg-amber-50 text-amber-950 border-[#D4A72C]', icon: Clock };
        case 'PLANNING':
            return { label: 'Perencanaan', cls: 'bg-[#F7F1DE] text-[#0B1F3A] border-[#D4A72C]', icon: Clock };
        case 'CLOSED':
            return { label: 'Ditutup', cls: 'bg-slate-100 text-slate-700 border-slate-300', icon: Archive };
        case 'ARCHIVED':
            return { label: 'Diarsipkan', cls: 'bg-slate-100 text-slate-700 border-slate-300', icon: Archive };
        case 'DRAFT':
            return { label: 'Draf', cls: 'bg-slate-100 text-slate-800 border-slate-300', icon: FileEdit };
        case 'INACTIVE':
            return { label: 'Nonaktif', cls: 'bg-slate-100 text-slate-700 border-slate-300', icon: XCircle };
        case 'RECEIPT':
            return { label: 'Penerimaan', cls: 'bg-emerald-50 text-emerald-900 border-emerald-300', icon: CheckCircle2 };
        case 'EXPENDITURE':
            return { label: 'Pengeluaran', cls: 'bg-amber-50 text-amber-950 border-[#D4A72C]', icon: AlertTriangle };
        default:
            return { label: props.status, cls: 'bg-slate-100 text-slate-800 border-slate-300', icon: Clock };
    }
});
</script>

<template>
    <span :class="['inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap', meta.cls]">
        <component :is="meta.icon" class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
        <span>{{ meta.label }}</span>
    </span>
</template>
