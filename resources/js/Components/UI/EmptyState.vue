<script setup>
import PucukRebungMotif from '@/Components/Brand/PucukRebungMotif.vue';

defineProps({
    pose: { type: String, default: 'berhitung' }, // berhitung | netral | merayakan | presentasi
    title: { type: String, default: 'Belum ada data ditemukan' },
    description: { type: String, default: 'Silakan sesuaikan filter atau tambahkan data baru.' },
});

const poseSrc = {
    berhitung: '/images/brand/pak-gurindam-berhitung-200.webp',
    netral: '/images/brand/pak-gurindam-netral-200.webp',
    merayakan: '/images/brand/pak-gurindam-merayakan-200.webp',
    presentasi: '/images/brand/pak-gurindam-presentasi-200.webp',
};
</script>

<template>
    <div class="relative flex flex-col items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white px-6 py-10 text-center">
        <PucukRebungMotif class="absolute bottom-0 left-1/2 -translate-x-1/2 w-64 h-12 opacity-60" />
        <img
            :src="poseSrc[pose] || poseSrc.berhitung"
            alt="Ilustrasi Pak Gurindam"
            width="112"
            height="112"
            class="relative h-28 w-28 object-contain"
        />
        <h3 class="relative mt-3 text-base font-bold text-[#0B1F3A]">{{ title }}</h3>
        <p class="relative mt-1 max-w-md text-[13px] text-slate-600">{{ description }}</p>
        <div v-if="$slots.action" class="relative mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
