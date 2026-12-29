<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Pencil, Power, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    opds: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();
const dialogRef = ref(null);
const editingId = ref(null);
const formError = ref('');

const searchQuery = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');
const form = ref({ code: '', name: '', short_name: '' });

function applyFilters() {
    router.get('/admin/opds', {
        search: searchQuery.value || undefined,
        status: statusFilter.value || undefined,
    }, { preserveState: true });
}

function openCreate() {
    editingId.value = null;
    formError.value = '';
    form.value = { code: '', name: '', short_name: '' };
    dialogRef.value?.showModal();
}

function openEdit(o) {
    editingId.value = o.id;
    formError.value = '';
    form.value = { code: o.code, name: o.name, short_name: o.short_name || '' };
    dialogRef.value?.showModal();
}

async function saveOpd() {
    formError.value = '';
    if (!form.value.code.trim() || !form.value.name.trim()) {
        formError.value = 'Kode dan nama OPD wajib diisi.';
        return;
    }
    try {
        if (editingId.value) {
            await axios.put(`/api/v1/opd/${editingId.value}`, form.value);
            toast.success('Data OPD berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/opd', form.value);
            toast.success('OPD baru berhasil ditambahkan.');
        }
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        formError.value = e.response?.data?.message || 'Gagal menyimpan OPD.';
        toast.error(formError.value);
    }
}

async function toggleActive(o) {
    try {
        await axios.put(`/api/v1/opd/${o.id}`, { is_active: !o.is_active });
        toast.success(`OPD ${o.name} ${!o.is_active ? 'diaktifkan' : 'dinonaktifkan'}.`);
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal mengubah status OPD.');
    }
}
</script>

<template>
    <Head title="Organisasi Perangkat Daerah (OPD)" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Master OPD</h1>
                <p class="text-[13px] text-slate-600">Daftar Organisasi Perangkat Daerah di lingkungan Pemerintah Kota Tanjungpinang.</p>
            </div>
            <button v-if="hasPermission('master.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Tambah OPD
            </button>
        </div>

        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari kode atau nama OPD" placeholder="Cari kode atau nama OPD..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="statusFilter" aria-label="Filter status OPD" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua Status</option>
                    <option value="ACTIVE">Aktif</option>
                    <option value="INACTIVE">Nonaktif</option>
                </select>
                <button type="submit" class="min-h-10 rounded-lg bg-[#0B1F3A] px-4 py-1.5 text-sm font-semibold text-white">Cari</button>
            </form>
        </search>

        <div v-if="opds.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Daftar OPD" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Kode</th>
                            <th class="px-4 py-3 text-left font-bold">Nama OPD</th>
                            <th class="px-4 py-3 text-left font-bold">Singkatan</th>
                            <th class="px-4 py-3 text-center font-bold">Status</th>
                            <th v-if="hasPermission('master.manage')" class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="o in opds.data" :key="o.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs sticky-col">{{ o.code }}</td>
                            <td class="px-4 py-2.5 font-semibold text-[#0B1F3A]" :title="o.name">{{ o.name }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ o.short_name || '-' }}</td>
                            <td class="px-4 py-2.5 text-center"><StatusBadge :status="o.is_active ? 'ACTIVE' : 'INACTIVE'" /></td>
                            <td v-if="hasPermission('master.manage')" class="px-4 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex gap-1.5">
                                    <button type="button" :aria-label="`Ubah ${o.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openEdit(o)">
                                        <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ubah
                                    </button>
                                    <button type="button" :aria-label="`${o.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${o.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="toggleActive(o)">
                                        <Power class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />{{ o.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="opds.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-[13px]">
                <Link v-for="link in opds.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <EmptyState v-else pose="berhitung" title="OPD tidak ditemukan" description="Sesuaikan kata kunci pencarian atau status OPD." />

        <dialog ref="dialogRef" aria-labelledby="opd-dlg" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="opd-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingId ? 'Ubah Data OPD' : 'Tambah OPD Baru' }}</h1>
            <form novalidate class="mt-4 space-y-3.5" @submit.prevent="saveOpd">
                <div v-if="formError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-800">{{ formError }}</div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Kode OPD <span class="text-red-600">*</span></label>
                    <input v-model="form.code" type="text" required placeholder="Contoh: 1.01.02" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nama OPD <span class="text-red-600">*</span></label>
                    <input v-model="form.name" type="text" required placeholder="Nama lengkap dinas/badan" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Singkatan</label>
                    <input v-model="form.short_name" type="text" placeholder="Contoh: Disdik" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
