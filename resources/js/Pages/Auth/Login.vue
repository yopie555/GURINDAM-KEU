<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, Landmark, Lock } from 'lucide-vue-next';
import SimulationBanner from '@/Components/UI/SimulationBanner.vue';
import { useAuth } from '@/Composables/useAuth';

const { isSimulation } = useAuth();
const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const demoAccounts = [
    { label: 'Super Admin', email: 'superadmin@gurindam.go.id' },
    { label: 'Admin BPKAD', email: 'admin.bpkad@gurindam.go.id' },
    { label: 'Operator BPKAD', email: 'operator.bpkad1@gurindam.go.id' },
    { label: 'Verifikator', email: 'verifikator1@gurindam.go.id' },
    { label: 'Pimpinan', email: 'pimpinan1@gurindam.go.id' },
    { label: 'Operator OPD 1', email: 'operator.opd1@gurindam.go.id' },
    { label: 'Auditor', email: 'auditor1@gurindam.go.id' },
];

function fillDemo(email) {
    form.email = email;
    form.password = 'Password123!';
}

function submit() {
    form.post('/login');
}
</script>

<template>
    <Head title="Masuk Sistem Internal" />

    <div class="min-h-screen flex flex-col justify-center bg-[#F4F6FA] px-4 py-10 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-md space-y-6">
            <div class="text-center">
                <Link href="/" class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-[#142D4E] text-white shadow-md">
                    <Landmark class="h-6 w-6" aria-hidden="true" />
                </Link>
                <h1 class="mt-4 text-2xl font-bold tracking-tight text-[#142D4E]">GURINDAM-KEU</h1>
                <p class="mt-1 text-sm text-slate-600">Masuk ke Manajemen Internal Keuangan Daerah</p>
            </div>

            <SimulationBanner v-if="isSimulation" />

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">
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
                            :aria-invalid="Boolean(form.errors.email)"
                            aria-describedby="email-error"
                            class="mt-1.5 block w-full min-h-11 rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                        />
                        <p v-if="form.errors.email" id="email-error" class="mt-1 text-xs font-medium text-red-600" role="alert">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-sm font-medium text-slate-700">
                                Kata Sandi <span aria-hidden="true" class="text-red-600">*</span>
                            </label>
                            <Link href="/forgot-password" class="text-xs font-medium text-[#2563EB] hover:underline">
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
                                class="block w-full min-h-11 rounded-lg border border-slate-300 px-3.5 py-2 pr-11 text-sm text-slate-900 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-[#2563EB]/20"
                            />
                            <button
                                type="button"
                                :aria-pressed="showPassword"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" aria-hidden="true" />
                                <Eye v-else class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            id="remember"
                            v-model="form.remember"
                            type="checkbox"
                            class="h-4 w-4 rounded border-slate-300 accent-[#2563EB]"
                        />
                        <label for="remember" class="text-sm text-slate-700">Ingat sesi saya</label>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex w-full min-h-11 items-center justify-center gap-2 rounded-lg bg-[#142D4E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#1e3f6b] disabled:opacity-60 transition"
                    >
                        <Lock class="h-4 w-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Memproses...' : 'Masuk' }}</span>
                    </button>
                </form>

                <div v-if="isSimulation" class="mt-6 border-t border-slate-200 pt-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Akun Simulasi Cepat (Dev Only)</p>
                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                        <button
                            v-for="acc in demoAccounts"
                            :key="acc.email"
                            type="button"
                            class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-700 hover:border-[#2563EB] hover:bg-blue-50 hover:text-[#2563EB]"
                            @click="fillDemo(acc.email)"
                        >
                            {{ acc.label }}
                        </button>
                    </div>
                </div>
            </div>

            <p class="text-center text-xs text-slate-500">
                <Link href="/" class="font-medium text-[#2563EB] hover:underline">&larr; Kembali ke Portal Transparansi Publik</Link>
            </p>
        </div>
    </div>
</template>
