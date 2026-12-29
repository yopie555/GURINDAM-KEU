<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Home } from 'lucide-vue-next';
import PucukRebungMotif from '@/Components/Brand/PucukRebungMotif.vue';

const props = defineProps({
    status: { type: Number, default: 404 },
});

const info = computed(() => {
    switch (props.status) {
        case 403:
            return {
                title: 'Akses Dibatasi',
                message: 'Maaf, akun Anda tidak memiliki kewenangan untuk membuka halaman atau data OPD ini.',
            };
        case 503:
            return {
                title: 'Sistem Sedang Pemeliharaan',
                message: 'GURINDAM-KEU sedang menjalani pemeliharaan singkat. Silakan coba beberapa saat lagi.',
            };
        case 500:
            return {
                title: 'Terjadi Gangguan Server',
                message: 'Mohon maaf, terjadi kendala saat memproses permintaan Anda. Tim teknis telah mencatat kejadian ini.',
            };
        default:
            return {
                title: 'Halaman Tidak Ditemukan',
                message: 'Halaman yang Anda cari mungkin telah dipindahkan atau alamatnya tidak sesuai.',
            };
    }
});
</script>

<template>
    <Head :title="`${status} — ${info.title}`" />

    <div class="min-h-screen flex items-center justify-center bg-[#F7F1DE]/50 px-4 py-12">
        <div class="relative w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-lg">
            <PucukRebungMotif class="pointer-events-none absolute inset-x-0 bottom-0 h-14 w-full opacity-70" />

            <div class="relative flex flex-col items-center">
                <img
                    src="/images/brand/pak-gurindam-netral-400.webp"
                    alt="Pak Gurindam"
                    width="180"
                    height="180"
                    class="h-44 w-44 object-contain"
                />
                <span class="mt-2 rounded-full border border-[#D4A72C] bg-[#F7F1DE] px-3 py-0.5 font-mono text-xs font-bold text-[#0B1F3A]">
                    KODE {{ status }}
                </span>
                <h1 class="mt-3 text-2xl font-bold text-[#0B1F3A]">{{ info.title }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ info.message }}</p>

                <div class="mt-6 flex flex-wrap justify-center gap-3">
                    <Link
                        href="/"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#0E9A6B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b825a]"
                    >
                        <Home class="h-4 w-4" aria-hidden="true" />
                        <span>Portal Publik</span>
                    </Link>
                    <Link
                        href="/admin/dashboard"
                        class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-[#0B1F3A] hover:bg-slate-50"
                    >
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                        <span>Dashboard Internal</span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
