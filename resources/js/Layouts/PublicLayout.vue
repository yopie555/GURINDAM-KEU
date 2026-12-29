<script setup>
import { Link } from '@inertiajs/vue3';
import { LogIn, ShieldCheck } from 'lucide-vue-next';
import SimulationBanner from '@/Components/UI/SimulationBanner.vue';
import ToastContainer from '@/Components/UI/ToastContainer.vue';
import { useAuth } from '@/Composables/useAuth';

const { user, isSimulation, region } = useAuth();
</script>

<template>
    <div class="min-h-screen flex flex-col bg-[#F7F1DE]/45 text-slate-800">
        <a href="#main-content" class="skip-link">Langsung ke konten utama</a>

        <header class="sticky top-0 z-30 border-b border-[#D4A72C]/35 bg-[#0B1F3A] text-white shadow-sm no-print">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <Link href="/" class="flex items-center gap-3 rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#D4A72C]">
                    <img
                        src="/images/brand/icon-64.png"
                        alt="Ikon GURINDAM-KEU"
                        width="40"
                        height="40"
                        class="h-10 w-10 rounded-lg object-contain shadow-xs"
                    />
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold tracking-tight text-white">GURINDAM-KEU</span>
                            <span v-if="isSimulation" class="rounded bg-[#D4A72C] px-2 py-0.5 text-[11px] font-bold uppercase text-[#0B1F3A]">
                                DATA SIMULASI
                            </span>
                        </div>
                        <p class="text-[13px] text-slate-200 truncate">
                            {{ region?.name || 'Pemerintah Kota Tanjungpinang' }}
                        </p>
                    </div>
                </Link>

                <div class="flex items-center gap-3 shrink-0">
                    <Link
                        v-if="user"
                        href="/admin/dashboard"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#0E9A6B] px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-[#0b825a] transition"
                    >
                        <ShieldCheck class="h-4 w-4" aria-hidden="true" />
                        <span>Dashboard Internal</span>
                    </Link>
                    <Link
                        v-else
                        href="/login"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#0E9A6B] px-3.5 py-2 text-[13px] font-semibold text-white hover:bg-[#0b825a] transition"
                    >
                        <LogIn class="h-4 w-4" aria-hidden="true" />
                        <span>Masuk Internal</span>
                    </Link>
                </div>
            </div>
        </header>

        <main id="main-content" class="flex-1 mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-6">
            <SimulationBanner v-if="isSimulation" />
            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white py-6 text-[13px] text-slate-600 no-print">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <div>
                    <p class="font-bold text-[#0B1F3A]">GURINDAM-KEU — Pemerintah Kota Tanjungpinang</p>
                    <p class="text-[#0E9A6B] font-medium">Bijak Mengelola, Amanah Membangun Tanjungpinang.</p>
                </div>
                <p class="text-slate-600">
                    Portal ini hanya menyajikan snapshot data resmi berstatus <strong>Diterbitkan</strong>. Bukan pengganti SIPD RI.
                </p>
            </div>
        </footer>

        <ToastContainer />
    </div>
</template>
