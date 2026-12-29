<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock } from 'lucide-vue-next';
import SimulationBanner from '@/Components/UI/SimulationBanner.vue';
import PucukRebungMotif from '@/Components/Brand/PucukRebungMotif.vue';
import { useAuth } from '@/Composables/useAuth';

const page = usePage();
const { isSimulation } = useAuth();
const showPassword = ref(false);

// Only allow quick-login buttons in local dev environment (Sprint 0 #1)
const showDevQuickLogin = computed(() => Boolean(page.props.app?.is_local));

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const localError = ref('');

const devAccounts = [
    { label: 'Super Admin', email: 'superadmin@gurindam.go.id' },
    { label: 'Admin BPKAD', email: 'admin.bpkad@gurindam.go.id' },
    { label: 'Operator BPKAD', email: 'operator.bpkad1@gurindam.go.id' },
    { label: 'Verifikator', email: 'verifikator1@gurindam.go.id' },
    { label: 'Pimpinan', email: 'pimpinan1@gurindam.go.id' },
    { label: 'Operator OPD 1', email: 'operator.opd1@gurindam.go.id' },
    { label: 'Auditor', email: 'auditor1@gurindam.go.id' },
];

function fillDev(email) {
    form.email = email;
    form.password = 'Password123!';
}

function submit() {
    localError.value = '';
    if (!form.email || !form.password) {
        localError.value = 'Email dan kata sandi wajib diisi.';
        return;
    }
    form.post('/login');
}
</script>

<template>
    <Head title="Masuk Sistem Internal" />

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12 bg-[#F7F1DE]/45">
        <!-- Left Brand Panel -->
        <aside class="relative flex flex-col justify-between overflow-hidden bg-[#0B1F3A] px-8 py-10 text-white lg:col-span-5 lg:px-12">
            <PucukRebungMotif class="pointer-events-none absolute inset-x-0 bottom-0 h-16 w-full opacity-80" />

            <div class="relative flex items-center gap-3">
                <img src="/images/brand/icon-192.png" alt="Ikon GURINDAM-KEU" width="48" height="48" class="h-12 w-12 rounded-xl" />
                <div>
                    <p class="text-lg font-bold tracking-tight">GURINDAM-KEU</p>
                    <p class="text-[13px] text-[#D4A72C]">Pemerintah Kota Tanjungpinang</p>
                </div>
            </div>

            <div class="relative my-8 flex flex-col items-center text-center">
                <img
                    src="/images/brand/pak-gurindam-netral-400.webp"
                    alt="Pak Gurindam menyambut pengguna sistem keuangan Kota Tanjungpinang"
                    width="240"
                    height="240"
                    class="h-52 w-52 sm:h-60 sm:w-60 object-contain drop-shadow-xl"
                />
                <h1 class="mt-4 text-xl font-bold text-white">
                    Gerbang Utama Ringkasan &amp; Informasi Data Anggaran Mandiri Keuangan
                </h1>
                <p class="mt-2 text-sm font-medium text-[#F7F1DE]">
                    &ldquo;Bijak Mengelola, Amanah Membangun Tanjungpinang.&rdquo;
                </p>
            </div>

            <p class="relative text-[13px] text-slate-300">
                Terinspirasi Gurindam Dua Belas Raja Ali Haji — Pulau Penyengat.
            </p>
        </aside>

        <!-- Right Login Form -->
        <main class="flex flex-col justify-center px-6 py-12 sm:px-12 lg:col-span-7">
            <div class="mx-auto w-full max-w-md space-y-6">
                <div>
                    <h2 class="text-2xl font-bold text-[#0B1F3A]">Masuk Manajemen Internal</h2>
                    <p class="mt-1 text-sm text-slate-600">Gunakan akun resmi OPD atau BPKAD Anda untuk mengakses dasbor pengelolaan.</p>
                </div>

                <SimulationBanner v-if="isSimulation" />

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <form novalidate class="space-y-5" @submit.prevent="submit">
                        <div v-if="localError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-[13px] font-medium text-red-800">
                            {{ localError }}
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-semibold text-[#0B1F3A]">
                                Email <span aria-hidden="true" class="text-red-600">*</span>
                            </label>
                            <input
                                id="email"
                                v-model="form.email"
                                type="email"
                                name="email"
                                required
                                autocomplete="username"
                                autocorrect="off"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="nama@tanjungpinangkota.go.id"
                                :aria-invalid="Boolean(form.errors.email)"
                                aria-describedby="email-error"
                                class="mt-1.5 block w-full min-h-11 rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-[#0E9A6B] focus:outline-none"
                            />
                            <p v-if="form.errors.email" id="email-error" class="mt-1 text-[13px] font-medium text-red-600" role="alert">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="block text-sm font-semibold text-[#0B1F3A]">
                                    Kata Sandi <span aria-hidden="true" class="text-red-600">*</span>
                                </label>
                                <Link href="/forgot-password" class="text-[13px] font-medium text-[#0E9A6B] hover:underline">
                                    Lupa kata sandi?
                                </Link>
                            </div>
                            <div class="relative mt-1.5">
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    required
                                    autocomplete="current-password"
                                    :aria-invalid="Boolean(form.errors.password)"
                                    class="block w-full min-h-11 rounded-lg border border-slate-300 px-3.5 py-2 pr-11 text-sm text-slate-900 focus:border-[#0E9A6B] focus:outline-none"
                                />
                                <button
                                    type="button"
                                    :aria-pressed="showPassword"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-[#0B1F3A]"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" aria-hidden="true" />
                                    <Eye v-else class="h-4 w-4" aria-hidden="true" />
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <input id="remember" v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-[#0E9A6B]" />
                            <label for="remember" class="text-sm text-slate-700">Ingat sesi saya</label>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex w-full min-h-11 items-center justify-center gap-2 rounded-lg bg-[#0E9A6B] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0b825a] disabled:opacity-60 transition"
                        >
                            <Lock class="h-4 w-4" aria-hidden="true" />
                            <span>{{ form.processing ? 'Memproses...' : 'Masuk' }}</span>
                        </button>
                    </form>

                    <!-- Dev quick login ONLY rendered in local environment -->
                    <div v-if="showDevQuickLogin" class="mt-6 border-t border-slate-200 pt-5">
                        <p class="text-[13px] font-semibold uppercase tracking-wider text-slate-600">Akun Simulasi Lokal (Dev Only)</p>
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            <button
                                v-for="acc in devAccounts"
                                :key="acc.email"
                                type="button"
                                class="rounded-md border border-slate-300 bg-slate-50 px-2.5 py-1 text-[13px] font-medium text-[#0B1F3A] hover:border-[#0E9A6B] hover:bg-emerald-50"
                                @click="fillDev(acc.email)"
                            >
                                {{ acc.label }}
                            </button>
                        </div>
                    </div>
                </div>

                <p class="text-center text-[13px] text-slate-600">
                    <Link href="/" class="font-semibold text-[#0E9A6B] hover:underline">&larr; Kembali ke Portal Transparansi Publik</Link>
                </p>
            </div>
        </main>
    </div>
</template>
