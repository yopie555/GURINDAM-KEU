<script setup>
import { CheckCircle2, XCircle, AlertTriangle, X } from 'lucide-vue-next';
import { useToast } from '@/Composables/useToast';

const { toasts, state, remove } = useToast();
</script>

<template>
    <div role="region" aria-label="Notifikasi sistem" class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-full max-w-sm flex-col gap-2 px-4 sm:px-0">
        <p class="visually-hidden">Pengumuman sistem</p>
        <div class="visually-hidden" aria-live="polite">{{ state.announcement }}</div>

        <div
            v-for="toast in toasts"
            :key="toast.id"
            role="status"
            class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-3.5 shadow-lg"
            :class="{
                'border-emerald-200 text-emerald-950': toast.type === 'success',
                'border-red-200 text-red-950': toast.type === 'error',
                'border-amber-200 text-amber-950': toast.type === 'warning',
            }"
        >
            <CheckCircle2 v-if="toast.type === 'success'" class="mt-0.5 h-5 w-5 shrink-0 text-[#16A34A]" aria-hidden="true" />
            <XCircle v-else-if="toast.type === 'error'" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" aria-hidden="true" />
            <AlertTriangle v-else class="mt-0.5 h-5 w-5 shrink-0 text-[#D99A22]" aria-hidden="true" />
            <p class="flex-1 text-sm font-medium leading-snug">{{ toast.message }}</p>
            <button
                type="button"
                aria-label="Tutup notifikasi"
                class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                @click="remove(toast.id)"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
