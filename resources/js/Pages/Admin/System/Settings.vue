<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatDateTime } from '@/Utils/format';

defineProps({ settings: Array });
</script>

<template>
    <Head title="Pengaturan Sistem" />
    <AdminLayout>
        <div>
            <h1 class="text-2xl font-bold text-[#142D4E]">Pengaturan Sistem</h1>
            <p class="text-sm text-slate-600">Konfigurasi global GURINDAM-KEU dan metadata pembaruan analitik.</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white divide-y divide-slate-100 shadow-xs">
            <div v-for="s in settings" :key="s.id" class="flex flex-wrap items-center justify-between gap-4 p-4">
                <div>
                    <p class="font-mono text-sm font-semibold text-[#142D4E]">{{ s.key }}</p>
                    <p class="text-xs text-slate-500">{{ s.description }}</p>
                </div>
                <div class="text-right">
                    <code class="rounded bg-slate-100 px-2.5 py-1 text-xs text-slate-800">{{ JSON.stringify(s.value) }}</code>
                    <p class="mt-1 text-[11px] text-slate-400">Diperbarui: {{ formatDateTime(s.updated_at) }}</p>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
