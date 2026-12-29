<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const form = useForm({ email: '' });
</script>

<template>
    <Head title="Reset Kata Sandi" />
    <div class="min-h-screen flex items-center justify-center bg-[#F4F6FA] px-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm space-y-5">
            <h1 class="text-xl font-bold text-[#142D4E]">Lupa Kata Sandi</h1>
            <p class="text-sm text-slate-600">Masukkan email terdaftar untuk memproses permintaan reset kata sandi.</p>

            <div v-if="page.props.flash?.success" class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                {{ page.props.flash.success }}
            </div>

            <form class="space-y-4" @submit.prevent="form.post('/forgot-password')">
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" v-model="form.email" type="email" required autocomplete="email" class="mt-1 block w-full min-h-11 rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <button type="submit" :disabled="form.processing" class="w-full min-h-11 rounded-lg bg-[#142D4E] px-4 py-2 text-sm font-semibold text-white">
                    Kirim Tautan Reset
                </button>
            </form>

            <Link href="/login" class="block text-center text-xs font-medium text-[#2563EB] hover:underline">Kembali ke Login</Link>
        </div>
    </div>
</template>
