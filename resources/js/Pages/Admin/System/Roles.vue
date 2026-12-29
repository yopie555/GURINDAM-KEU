<script setup>
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
    roles: Array,
    permissions: Array,
});
</script>

<template>
    <Head title="Role &amp; Permission" />
    <AdminLayout>
        <div>
            <h1 class="text-2xl font-bold text-[#142D4E]">Matriks Peran &amp; Hak Akses (RBAC)</h1>
            <p class="text-sm text-slate-600">Seluruh otorisasi ditegakkan di server melalui middleware dan Laravel Policy.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div v-for="role in roles" :key="role.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#142D4E]">{{ role.display_name }}</h2>
                    <span class="font-mono text-xs text-slate-500">{{ role.name }}</span>
                </div>
                <p class="mt-1 text-xs text-slate-600">{{ role.description }}</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span v-for="p in role.permissions" :key="p.id" class="rounded bg-blue-50 border border-blue-200 px-2 py-0.5 font-mono text-[11px] text-blue-800">
                        {{ p.name }}
                    </span>
                    <span v-if="!role.permissions?.length" class="text-xs text-slate-400">Hanya akses portal publik (tanpa login internal)</span>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
