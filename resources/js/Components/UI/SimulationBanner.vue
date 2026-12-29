<script setup>
import { AlertTriangle } from 'lucide-vue-next';

defineProps({
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <div
        v-if="compact"
        class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-900"
    >
        <AlertTriangle class="h-3.5 w-3.5 text-amber-600" aria-hidden="true" />
        <span>DATA SIMULASI</span>
    </div>
    <div
        v-else
        role="note"
        class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-300 bg-amber-50/90 px-4 py-2 text-xs text-amber-950"
    >
        <div class="flex items-center gap-2">
            <AlertTriangle class="h-4 w-4 shrink-0 text-amber-600" aria-hidden="true" />
            <span>
                <strong class="font-semibold">DATA SIMULASI:</strong>
                Angka anggaran, realisasi, dan entitas OPD pada lingkungan ini adalah data dummy pengembangan, bukan data resmi Pemda.
            </span>
        </div>
        <span class="rounded bg-amber-200/80 px-2 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-wide text-amber-900">
            SIMULATED
        </span>
    </div>
</template>
