<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Power } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    users: Object,
    roles: Array,
    opds: Array,
});

const toast = useToast();
const dialogRef = ref(null);
const form = ref({
    name: '',
    email: '',
    password: 'Password123!',
    role_ids: [],
    opd_ids: [],
});

async function createUser() {
    try {
        await axios.post('/api/v1/users', form.value);
        toast.success('Pengguna berhasil dibuat.');
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menambah pengguna.');
    }
}

async function toggleActive(u) {
    try {
        await axios.put(`/api/v1/users/${u.id}`, { is_active: !u.is_active });
        toast.success(`Akun ${u.name} ${!u.is_active ? 'diaktifkan' : 'dinonaktifkan'}.`);
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal memperbarui status akun.');
    }
}
</script>

<template>
    <Head title="Manajemen Pengguna" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Manajemen Pengguna &amp; Cakupan OPD</h1>
                <p class="text-sm text-slate-600">Kelola akun internal, peran RBAC, dan pembatasan cakupan OPD.</p>
            </div>
            <button type="button" class="inline-flex items-center gap-1.5 rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white" @click="dialogRef?.showModal()">
                <Plus class="h-4 w-4" />Tambah Pengguna
            </button>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Daftar pengguna" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Nama &amp; Email</th>
                            <th class="px-4 py-3 text-left font-semibold">Peran</th>
                            <th class="px-4 py-3 text-left font-semibold">Cakupan OPD</th>
                            <th class="px-4 py-3 text-center font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ u.name }}</p>
                                <p class="text-xs text-slate-500">{{ u.email }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-medium text-[#142D4E]">
                                {{ u.roles?.map(r => r.display_name).join(', ') || '-' }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ u.opds?.length ? u.opds.map(o => o.code).join(', ') : 'Global Pemda' }}
                            </td>
                            <td class="px-4 py-3 text-center"><StatusBadge :status="u.is_active ? 'ACTIVE' : 'INACTIVE'" /></td>
                            <td class="px-4 py-3 text-right">
                                <button type="button" class="inline-flex items-center gap-1 rounded border border-slate-200 px-2.5 py-1 text-xs font-medium hover:bg-slate-100" @click="toggleActive(u)">
                                    <Power class="h-3 w-3" />{{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="users.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-xs">
                <Link v-for="link in users.links" :key="link.label" :href="link.url || '#'" :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <dialog ref="dialogRef" aria-labelledby="usr-dlg" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
            <h1 id="usr-dlg" class="text-lg font-bold text-[#142D4E]">Tambah Pengguna Baru</h1>
            <form class="mt-4 space-y-3" @submit.prevent="createUser">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                    <input v-model="form.name" type="text" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Email</label>
                    <input v-model="form.email" type="email" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                    <input v-model="form.password" type="password" required minlength="8" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Peran (Pilih satu/lebih)</label>
                    <select v-model="form.role_ids" multiple required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm h-28">
                        <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.display_name }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Cakupan OPD (Kosongkan untuk akses Pemda sesuai role)</label>
                    <select v-model="form.opd_ids" multiple class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm h-28">
                        <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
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
