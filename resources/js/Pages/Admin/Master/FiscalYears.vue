<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Pencil, CheckCircle2, Archive } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateId } from '@/Utils/format';

defineProps({ fiscalYears: Array });

const { hasPermission } = useAuth();
const toast = useToast();
const dialogRef = ref(null);
const editingId = ref(null);
const form = ref({
    year: 2027,
    name: '',
    start_date: '2027-01-01',
    end_date: '2027-12-31',
    status: 'PLANNING',
});

function openCreate() {
    editingId.value = null;
    form.value = { year: 2027, name: '', start_date: '2027-01-01', end_date: '2027-12-31', status: 'PLANNING' };
    dialogRef.value?.showModal();
}

function openEdit(fy) {
    editingId.value = fy.id;
    form.value = {
        year: fy.year,
        name: fy.name,
        start_date: String(fy.start_date).slice(0, 10),
        end_date: String(fy.end_date).slice(0, 10),
        status: fy.status,
    };
    dialogRef.value?.showModal();
}

async function saveFiscalYear() {
    try {
        if (editingId.value) {
            await axios.put(`/api/v1/fiscal-years/${editingId.value}`, form.value);
            toast.success('Tahun anggaran berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/fiscal-years', form.value);
            toast.success('Tahun anggaran baru berhasil ditambahkan.');
        }
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan tahun anggaran.');
    }
}

async function setStatus(fy, status) {
    try {
        await axios.put(`/api/v1/fiscal-years/${fy.id}`, { status });
        toast.success(`Tahun anggaran ${fy.year} diubah menjadi ${status === 'ACTIVE' ? 'Aktif' : 'Ditutup'}.`);
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengubah status tahun anggaran.');
    }
}
</script>

<template>
    <Head title="Tahun Anggaran" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Master Tahun Anggaran</h1>
                <p class="text-[13px] text-slate-600">Pengaturan periode tahun anggaran perencanaan, aktif, dan arsip tutup buku.</p>
            </div>
            <button v-if="hasPermission('master.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Tambah Tahun
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div v-for="fy in fiscalYears" :key="fy.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-2xl font-bold text-[#0B1F3A]">{{ fy.year }}</span>
                    <StatusBadge :status="fy.status" />
                </div>
                <div>
                    <p class="text-sm font-semibold text-[#0B1F3A]">{{ fy.name }}</p>
                    <p class="mt-1 text-[13px] text-slate-600">{{ formatDateId(fy.start_date) }} s.d. {{ formatDateId(fy.end_date) }}</p>
                </div>
                <div v-if="hasPermission('master.manage')" class="flex flex-wrap gap-1.5 pt-2 border-t border-slate-100">
                    <button type="button" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openEdit(fy)">
                        <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ubah
                    </button>
                    <button v-if="fy.status !== 'ACTIVE'" type="button" class="rounded-lg bg-[#0E9A6B] px-2.5 py-1 text-xs font-semibold text-white" @click="setStatus(fy, 'ACTIVE')">
                        <CheckCircle2 class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Aktifkan
                    </button>
                    <button v-if="fy.status !== 'CLOSED'" type="button" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold text-slate-700" @click="setStatus(fy, 'CLOSED')">
                        <Archive class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Tutup
                    </button>
                </div>
            </div>
        </div>

        <dialog ref="dialogRef" aria-labelledby="fy-dlg" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="fy-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingId ? 'Ubah Tahun Anggaran' : 'Tambah Tahun Anggaran' }}</h1>
            <form novalidate class="mt-4 space-y-3" @submit.prevent="saveFiscalYear">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Tahun</label>
                    <input v-model="form.year" type="number" min="2000" max="2100" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nama</label>
                    <input v-model="form.name" type="text" required placeholder="Contoh: Tahun Anggaran 2027" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0B1F3A]">Mulai</label>
                        <input v-model="form.start_date" type="date" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0B1F3A]">Selesai</label>
                        <input v-model="form.end_date" type="date" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Status</label>
                    <select v-model="form.status" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="PLANNING">Perencanaan</option>
                        <option value="ACTIVE">Aktif</option>
                        <option value="CLOSED">Ditutup</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
