<script setup>
import { Link } from '@inertiajs/vue3';
import { Landmark, LogIn, ShieldCheck } from 'lucide-vue-next';
import SimulationBanner from '@/Components/UI/SimulationBanner.vue';
import ToastContainer from '@/Components/UI/ToastContainer.vue';
import { useAuth } from '@/Composables/useAuth';

const { user, isSimulation, region } = useAuth();
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#F4F6FA] text-slate-800">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-[#142D4E] text-white shadow-sm">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8">
                <Link href="/" class="flex items-center gap-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white rounded-lg">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#2563EB] text-white shadow-inner">
                        <Landmark class="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold tracking-tight">GURINDAM-KEU</span>
                            <span v-if="isSimulation" class="rounded bg-[#D99A22] px-1.5 py-0.5 text-[10px] font-bold uppercase text-slate-950">
                                SIMULASI
                            </span>
                        </div>
                        <p class="text-xs text-slate-300">
                            {{ region?.name || 'Portal Transparansi Keuangan Pemerintah Daerah' }}
                        </p>
                    </div>
                </Link>

                <div class="flex items-center gap-3">
                    <Link
                        v-if="user"
                        href="/admin/dashboard"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#2563EB] px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-500 transition"
                    >
                        <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                        <span>Dashboard Internal</span>
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="inline-flex items-center gap-2 rounded-lg border border-white/25 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white hover:bg-white/20 transition"
                    >
                        <LogIn class="h-4 w-4" aria-hidden="true" />
                        <span>Masuk Internal</span>
                    </Link>
                </div>
            </div>
        </header>

        <main class="flex-1 mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-6">
            <SimulationBanner v-if="isSimulation" />
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white py-6 text-xs text-slate-500">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p>
                    <strong class="text-[#142D4E]">GURINDAM-KEU</strong> — Gerbang Utama Ringkasan &amp; Informasi Data Anggaran Mandiri Keuangan.
                </p>
                <p>Portal ini hanya menampilkan snapshot data berstatus <strong>PUBLISHED</strong>. Bukan pengganti SIPD RI.</p>
            </div>
        </footer>

        <ToastContainer />
    </div>
</template>
