<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Save } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useToast } from '@/Composables/useToast';
import { formatDateTime } from '@/Utils/format';

const props = defineProps({ settings: Array });

const toast = useToast();

function getSetting(key, fallback) {
    return props.settings.find((s) => s.key === key)?.value ?? fallback;
}

const bannerEnabled = ref(Boolean(getSetting('simulation_banner', { enabled: true }).enabled));
const bannerLabel = ref(String(getSetting('simulation_banner', { label: 'DATA SIMULASI' }).label || 'DATA SIMULASI'));
const defaultYear = ref(Number(getSetting('default_fiscal_year', { year: 2026 }).year || 2026));

const lastRefreshed = getSetting('analytics_last_refreshed_at', { timestamp: null })?.timestamp;

async function saveSetting(key, value, description) {
    try {
        await axios.post('/api/v1/settings', { key, value, description });
        toast.success('Pengaturan berhasil disimpan.');
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan pengaturan.');
    }
}
</script>

<template>
    <Head title="Pengaturan Sistem" />
    <AdminLayout>
        <div>
            <h1 class="text-2xl font-bold text-[#0B1F3A]">Pengaturan Sistem</h1>
            <p class="text-[13px] text-slate-600">Konfigurasi inti GURINDAM-KEU Kota Tanjungpinang dan status pembaruan analitik.</p>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <!-- Banner Simulasi -->
            <form class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4" @submit.prevent="saveSetting('simulation_banner', { enabled: bannerEnabled, label: bannerLabel }, 'Penanda DATA SIMULASI pada UI dan ekspor')">
                <div>
                    <h2 class="text-base font-bold text-[#0B1F3A]">Penanda Data Simulasi</h2>
                    <p class="text-[13px] text-slate-600">Atur label peringatan ketika aplikasi berjalan menggunakan data simulasi.</p>
                </div>
                <label class="flex items-center gap-2.5 text-sm font-medium text-[#0B1F3A] cursor-pointer">
                    <input v-model="bannerEnabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-[#0E9A6B]" />
                    <span>Tampilkan banner &amp; lencana simulasi</span>
                </label>
                <div>
                    <label for="banner-lbl" class="block text-[13px] font-semibold text-[#0B1F3A]">Teks Lencana</label>
                    <input id="banner-lbl" v-model="bannerLabel" type="text" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]">
                    <Save class="h-4 w-4" aria-hidden="true" />Simpan Pengaturan
                </button>
            </form>

            <!-- Tahun Anggaran Default -->
            <form class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-4" @submit.prevent="saveSetting('default_fiscal_year', { year: Number(defaultYear) }, 'Tahun anggaran default dashboard')">
                <div>
                    <h2 class="text-base font-bold text-[#0B1F3A]">Tahun Anggaran Utama</h2>
                    <p class="text-[13px] text-slate-600">Tahun anggaran yang dipilih secara otomatis saat membuka dashboard.</p>
                </div>
                <div>
                    <label for="def-year" class="block text-[13px] font-semibold text-[#0B1F3A]">Tahun Anggaran</label>
                    <input id="def-year" v-model="defaultYear" type="number" min="2020" max="2035" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]">
                    <Save class="h-4 w-4" aria-hidden="true" />Simpan Tahun Utama
                </button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-bold text-[#0B1F3A]">Informasi Pembaruan Analitik</h2>
            <p class="mt-1 text-[13px] text-slate-600">
                Terakhir disegarkan (Materialized Views PostgreSQL):
                <strong class="text-[#0B1F3A]">{{ formatDateTime(lastRefreshed) }}</strong>
            </p>
        </div>
    </AdminLayout>
</template>
