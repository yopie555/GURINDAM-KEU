<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';

defineProps({ fiscalYears: Array });

const { hasPermission } = useAuth();
const toast = useToast();
const dialogRef = ref(null);
const form = ref({
    year: 2027,
    name: 'Tahun Anggaran 2027',
    start_date: '2027-01-01',
    end_date: '2027-12-31',
    status: 'PLANNING',
});

async function createFiscalYear() {
    try {
        await axios.post('/api/v1/fiscal-years', form.value);
        toast.success('Tahun anggaran berhasil ditambahkan.');
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan tahun anggaran.');
    }
}
</script>

<template>
    <Head title="Tahun Anggaran" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Master Tahun Anggaran</h1>
                <p class="text-sm text-slate-600">Pengaturan periode tahun anggaran aktif dan arsip.</p>
            </div>
            <button v-if="hasPermission('master.manage')" type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white" @click="dialogRef?.showModal()">
                <Plus class="h-4 w-4" />Tambah Tahun
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div v-for="fy in fiscalYears" :key="fy.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-2xl font-bold text-[#142D4E]">{{ fy.year }}</span>
                    <StatusBadge :status="fy.status" />
                </div>
                <p class="mt-2 text-sm font-medium text-slate-700">{{ fy.name }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ fy.start_date?.slice(0, 10) }} s.d. {{ fy.end_date?.slice(0, 10) }}</p>
            </div>
        </div>

        <dialog ref="dialogRef" aria-labelledby="fy-dlg" class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="fy-dlg" class="text-lg font-bold text-[#142D4E]">Tambah Tahun Anggaran</h1>
            <form class="mt-4 space-y-3" @submit.prevent="createFiscalYear">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Tahun</label>
                    <input v-model="form.year" type="number" min="2000" max="2100" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama</label>
                    <input v-model="form.name" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Mulai</label>
                        <input v-model="form.start_date" type="date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">Selesai</label>
                        <input v-model="form.end_date" type="date" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Status</label>
                    <select v-model="form.status" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="PLANNING">PLANNING</option>
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="CLOSED">CLOSED</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
