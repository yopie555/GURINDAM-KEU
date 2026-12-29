<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';

defineProps({ accountCodes: Object });
</script>

<template>
    <Head title="Kode Rekening" />
    <AdminLayout>
        <div>
            <h1 class="text-2xl font-bold text-[#142D4E]">Master Kode Rekening</h1>
            <p class="text-sm text-slate-600">Klasifikasi rekening pendapatan, belanja, dan pembiayaan beserta masa berlaku.</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Daftar kode rekening" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold">Uraian Rekening</th>
                            <th class="px-4 py-3 text-center font-semibold">Kategori</th>
                            <th class="px-4 py-3 text-center font-semibold">Level</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ac in accountCodes.data" :key="ac.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-xs">{{ ac.code }}</td>
                            <td class="px-4 py-2">{{ ac.name }}</td>
                            <td class="px-4 py-2 text-center text-xs font-medium">{{ ac.category }}</td>
                            <td class="px-4 py-2 text-center text-xs">{{ ac.level }}</td>
                            <td class="px-4 py-2 text-center"><StatusBadge :status="ac.is_active ? 'ACTIVE' : 'INACTIVE'" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="accountCodes.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-xs">
                <Link v-for="link in accountCodes.links" :key="link.label" :href="link.url || '#'" :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>
    </AdminLayout>
</template>
