<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
});

const style = computed(() => {
    switch (props.status) {
        case 'APPROVED':
        case 'PUBLISHED':
        case 'POSTED':
        case 'VALID':
        case 'VALIDATED':
        case 'VERIFIED':
        case 'ACTIVE':
            return 'bg-emerald-50 text-emerald-800 border-emerald-200';
        case 'SUBMITTED':
        case 'UNDER_REVIEW':
        case 'PARSED':
        case 'CORRECTED':
            return 'bg-blue-50 text-blue-800 border-blue-200';
        case 'REJECTED':
        case 'ERROR':
        case 'VALIDATION_FAILED':
        case 'POST_FAILED':
            return 'bg-red-50 text-red-800 border-red-200';
        case 'WARNING':
        case 'PENDING':
        case 'PLANNING':
            return 'bg-amber-50 text-amber-800 border-amber-200';
        default:
            return 'bg-slate-100 text-slate-700 border-slate-200';
    }
});
</script>

<template>
    <span :class="['inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-wide', style]">
        {{ status }}
    </span>
</template>
