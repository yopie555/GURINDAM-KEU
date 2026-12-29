<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Pencil, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';
import { formatDateId, translateCategory } from '@/Utils/format';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    accountCodes: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();

const searchQuery = ref(props.filters?.search || '');
const categoryFilter = ref(props.filters?.category || '');
const dialogRef = ref(null);
const editingId = ref(null);
const form = ref({
    code: '',
    name: '',
    level: 5,
    category: 'EXPENDITURE',
    valid_from: '2026-01-01',
    valid_until: '',
    is_active: true,
});

function applyFilters() {
    router.get('/admin/account-codes', {
        search: searchQuery.value || undefined,
        category: categoryFilter.value || undefined,
    }, { preserveState: true });
}

function openCreate() {
    editingId.value = null;
    form.value = { code: '', name: '', level: 5, category: 'EXPENDITURE', valid_from: '2026-01-01', valid_until: '', is_active: true };
    dialogRef.value?.showModal();
}

function openEdit(ac) {
    editingId.value = ac.id;
    form.value = {
        code: ac.code,
        name: ac.name,
        level: ac.level,
        category: ac.category,
        valid_from: String(ac.valid_from || '').slice(0, 10),
        valid_until: ac.valid_until ? String(ac.valid_until).slice(0, 10) : '',
        is_active: ac.is_active,
    };
    dialogRef.value?.showModal();
}

async function saveAccountCode() {
    try {
        if (editingId.value) {
            await axios.put(`/api/v1/account-codes/${editingId.value}`, {
                ...form.value,
                valid_until: form.value.valid_until || null,
            });
            toast.success('Kode rekening berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/account-codes', {
                ...form.value,
                valid_until: form.value.valid_until || null,
            });
            toast.success('Kode rekening berhasil ditambahkan.');
        }
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan kode rekening.');
    }
}
</script>

<template>
    <Head title="Kode Rekening" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Master Kode Rekening</h1>
                <p class="text-[13px] text-slate-600">Klasifikasi rekening pendapatan, belanja, dan pembiayaan beserta masa berlaku.</p>
            </div>
            <button v-if="hasPermission('master.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Tambah Rekening
            </button>
        </div>

        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari kode atau uraian rekening" placeholder="Cari kode atau uraian rekening..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="categoryFilter" aria-label="Filter kategori rekening" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua Kategori</option>
                    <option value="REVENUE">Pendapatan</option>
                    <option value="EXPENDITURE">Belanja</option>
                    <option value="FINANCING_RECEIPT">Penerimaan Pembiayaan</option>
                    <option value="FINANCING_EXPENDITURE">Pengeluaran Pembiayaan</option>
                </select>
                <button type="submit" class="min-h-10 rounded-lg bg-[#0B1F3A] px-4 py-1.5 text-sm font-semibold text-white">Cari</button>
            </form>
        </search>

        <div v-if="accountCodes.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Daftar kode rekening" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Kode</th>
                            <th class="px-4 py-3 text-left font-bold">Uraian Rekening</th>
                            <th class="px-4 py-3 text-left font-bold">Kategori</th>
                            <th class="px-4 py-3 text-center font-bold">Berlaku Mulai</th>
                            <th class="px-4 py-3 text-center font-bold">Status</th>
                            <th v-if="hasPermission('master.manage')" class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ac in accountCodes.data" :key="ac.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs sticky-col">{{ ac.code }}</td>
                            <td class="px-4 py-2.5">{{ ac.name }}</td>
                            <td class="px-4 py-2.5 text-[13px] font-medium text-[#0B1F3A]">{{ translateCategory(ac.category) }}</td>
                            <td class="px-4 py-2.5 text-center text-[13px] text-slate-600">{{ formatDateId(ac.valid_from) }}</td>
                            <td class="px-4 py-2.5 text-center"><StatusBadge :status="ac.is_active ? 'ACTIVE' : 'INACTIVE'" /></td>
                            <td v-if="hasPermission('master.manage')" class="px-4 py-2.5 text-right">
                                <button type="button" :aria-label="`Ubah rekening ${ac.code}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openEdit(ac)">
                                    <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ubah
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="accountCodes.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-[13px]">
                <Link v-for="link in accountCodes.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <EmptyState v-else pose="berhitung" title="Kode rekening tidak ditemukan" description="Sesuaikan pencarian atau kategori rekening." />

        <dialog ref="dialogRef" aria-labelledby="ac-dlg" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="ac-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingId ? 'Ubah Kode Rekening' : 'Tambah Kode Rekening' }}</h1>
            <form novalidate class="mt-4 space-y-3" @submit.prevent="saveAccountCode">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Kode Rekening</label>
                    <input v-model="form.code" type="text" :disabled="Boolean(editingId)" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-100" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nama Rekening</label>
                    <input v-model="form.name" type="text" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0B1F3A]">Kategori</label>
                        <select v-model="form.category" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="REVENUE">Pendapatan</option>
                            <option value="EXPENDITURE">Belanja</option>
                            <option value="FINANCING_RECEIPT">Penerimaan Pembiayaan</option>
                            <option value="FINANCING_EXPENDITURE">Pengeluaran Pembiayaan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[13px] font-semibold text-[#0B1F3A]">Level</label>
                        <input v-model="form.level" type="number" min="1" max="6" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                    </div>
                </div>
                <div v-if="!editingId">
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Berlaku Mulai</label>
                    <input v-model="form.valid_from" type="date" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
