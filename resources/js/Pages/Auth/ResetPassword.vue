<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    token: String,
    email: String,
});

const form = useForm({
    token: props.token,
    email: props.email || '',
    password: '',
    password_confirmation: '',
});
</script>

<template>
    <Head title="Atur Ulang Kata Sandi" />
    <div class="min-h-screen flex items-center justify-center bg-[#F4F6FA] px-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm space-y-5">
            <h1 class="text-xl font-bold text-[#142D4E]">Atur Ulang Kata Sandi</h1>
            <form class="space-y-4" @submit.prevent="form.post('/reset-password')">
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" v-model="form.email" type="email" required class="mt-1 block w-full min-h-11 rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi Baru</label>
                    <input id="password" v-model="form.password" type="password" required autocomplete="new-password" class="mt-1 block w-full min-h-11 rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" required autocomplete="new-password" class="mt-1 block w-full min-h-11 rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <p v-if="form.errors.email" class="text-xs text-red-600">{{ form.errors.email }}</p>
                <button type="submit" :disabled="form.processing" class="w-full min-h-11 rounded-lg bg-[#142D4E] px-4 py-2 text-sm font-semibold text-white">
                    Simpan Kata Sandi
                </button>
            </form>
        </div>
    </div>
</template>
