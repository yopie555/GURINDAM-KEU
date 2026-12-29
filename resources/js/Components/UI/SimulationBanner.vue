<script setup>
import { AlertTriangle } from 'lucide-vue-next';

defineProps({
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <div
        v-if="compact"
        class="inline-flex items-center gap-1.5 rounded-full border border-[#D4A72C] bg-[#F7F1DE] px-3 py-1 text-xs font-bold text-[#0B1F3A]"
    >
        <AlertTriangle class="h-3.5 w-3.5 text-[#9c7610]" aria-hidden="true" />
        <span>DATA SIMULASI</span>
    </div>
    <div
        v-else
        role="note"
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#D4A72C]/70 bg-[#F7F1DE] px-4 py-2.5 text-[13px] text-[#0B1F3A] shadow-2xs"
    >
        <div class="flex items-center gap-2.5">
            <AlertTriangle class="h-4 w-4 shrink-0 text-[#9c7610]" aria-hidden="true" />
            <span>
                <strong class="font-bold">DATA SIMULASI:</strong>
                Angka anggaran, realisasi, dan entitas OPD pada lingkungan ini adalah data simulasi pengembangan Pemerintah Kota Tanjungpinang.
            </span>
        </div>
        <span class="rounded-md border border-[#D4A72C] bg-[#D4A72C]/25 px-2.5 py-0.5 font-mono text-xs font-bold uppercase tracking-wide text-[#0B1F3A]">
            SIMULASI
        </span>
    </div>
</template>
