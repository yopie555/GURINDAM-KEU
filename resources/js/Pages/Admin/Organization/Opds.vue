<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';

defineProps({ opds: Object });

const { hasPermission } = useAuth();
const toast = useToast();
const dialogRef = ref(null);
const form = ref({ code: '', name: '', short_name: '' });

async function createOpd() {
    try {
        await axios.post('/api/v1/opd', form.value);
        toast.success('OPD berhasil ditambahkan.');
        dialogRef.value?.close();
        form.value = { code: '', name: '', short_name: '' };
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menambah OPD.');
    }
}
</script>

<template>
    <Head title="Organisasi Perangkat Daerah (OPD)" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Master OPD</h1>
                <p class="text-sm text-slate-600">Daftar Organisasi Perangkat Daerah dalam lingkup Pemda.</p>
            </div>
            <button v-if="hasPermission('master.manage')" type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white" @click="dialogRef?.showModal()">
                <Plus class="h-4 w-4" />Tambah OPD
            </button>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Daftar OPD" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold">Nama OPD</th>
                            <th class="px-4 py-3 text-left font-semibold">Singkatan</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="o in opds.data" :key="o.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ o.code }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-900">{{ o.name }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ o.short_name || '-' }}</td>
                            <td class="px-4 py-2.5 text-center"><StatusBadge :status="o.is_active ? 'ACTIVE' : 'INACTIVE'" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="opds.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-xs">
                <Link v-for="link in opds.links" :key="link.label" :href="link.url || '#'" :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <dialog ref="dialogRef" aria-labelledby="opd-dlg" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="opd-dlg" class="text-lg font-bold text-[#142D4E]">Tambah OPD Baru</h1>
            <form class="mt-4 space-y-3" @submit.prevent="createOpd">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Kode OPD</label>
                    <input v-model="form.code" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama OPD</label>
                    <input v-model="form.name" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Singkatan</label>
                    <input v-model="form.short_name" type="text" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
