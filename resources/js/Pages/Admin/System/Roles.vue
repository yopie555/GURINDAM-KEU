<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Pencil } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';

defineProps({
    roles: Array,
    permissions: Array,
});

const { hasPermission } = useAuth();
const toast = useToast();
const dialogRef = ref(null);
const editingRole = ref(null);

const form = ref({
    display_name: '',
    description: '',
    permission_ids: [],
});

function openCreate() {
    editingRole.value = null;
    form.value = { display_name: '', description: '', permission_ids: [] };
    dialogRef.value?.showModal();
}

function openEdit(role) {
    editingRole.value = role;
    form.value = {
        display_name: role.display_name,
        description: role.description || '',
        permission_ids: (role.permissions || []).map((p) => p.id),
    };
    dialogRef.value?.showModal();
}

async function saveRole() {
    try {
        if (editingRole.value) {
            await axios.put(`/api/v1/roles/${editingRole.value.id}/permissions`, form.value);
            toast.success('Hak akses peran berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/roles', form.value);
            toast.success('Peran baru berhasil dibuat.');
        }
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan peran.');
    }
}
</script>

<template>
    <Head title="Peran &amp; Hak Akses" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Matriks Peran &amp; Hak Akses (RBAC)</h1>
                <p class="text-[13px] text-slate-600">Seluruh otorisasi ditegakkan di sisi server melalui middleware dan Laravel Policy. Super Admin terpisah dari Admin BPKAD.</p>
            </div>
            <button v-if="hasPermission('roles.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Tambah Peran
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <div v-for="role in roles" :key="role.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#0B1F3A]">{{ role.display_name }}</h2>
                        <span class="font-mono text-xs text-slate-500">{{ role.name }}</span>
                    </div>
                    <button v-if="hasPermission('roles.manage')" type="button" :aria-label="`Atur izin ${role.display_name}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openEdit(role)">
                        <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Atur Izin
                    </button>
                </div>
                <p class="mt-1.5 text-[13px] text-slate-600">{{ role.description }}</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span v-for="p in role.permissions" :key="p.id" class="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 font-mono text-xs text-[#0B1F3A]">
                        {{ p.name }}
                    </span>
                    <span v-if="!role.permissions?.length" class="text-[13px] text-slate-500">Hanya akses portal transparansi publik</span>
                </div>
            </div>
        </div>

        <dialog ref="dialogRef" aria-labelledby="role-dlg" class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="role-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingRole ? `Atur Izin: ${editingRole.display_name}` : 'Buat Peran Baru' }}</h1>
            <form novalidate class="mt-4 space-y-4" @submit.prevent="saveRole">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nama Tampilan Peran</label>
                    <input v-model="form.display_name" type="text" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Deskripsi</label>
                    <input v-model="form.description" type="text" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <fieldset>
                    <legend class="text-[13px] font-semibold text-[#0B1F3A]">Daftar Hak Akses (Permissions)</legend>
                    <div class="mt-2 max-h-60 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-2 rounded-lg border border-slate-200 p-3">
                        <label v-for="p in permissions" :key="p.id" class="flex items-start gap-2 text-xs text-slate-800 cursor-pointer">
                            <input v-model="form.permission_ids" type="checkbox" :value="p.id" class="mt-0.5 h-4 w-4 rounded border-slate-300 accent-[#0E9A6B]" />
                            <span><strong class="font-mono text-[#0B1F3A]">{{ p.name }}</strong><br /><span class="text-slate-600">{{ p.description }}</span></span>
                        </label>
                    </div>
                </fieldset>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="dialogRef?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
