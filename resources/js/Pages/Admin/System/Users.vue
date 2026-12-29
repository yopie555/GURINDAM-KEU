<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Power, Pencil, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    users: Object,
    roles: Array,
    opds: Array,
});

const { user: currentUser } = useAuth();
const toast = useToast();
const dialogRef = ref(null);
const editingId = ref(null);
const formError = ref('');
const opdSearch = ref('');

const searchQuery = ref(props.filters?.search || '');
const roleFilter = ref(props.filters?.role || '');

const form = ref({
    name: '',
    email: '',
    password: '',
    role_ids: [],
    opd_ids: [],
});

const filteredOpds = computed(() => {
    const q = opdSearch.value.trim().toLowerCase();
    if (!q) return props.opds;
    return props.opds.filter((o) => o.code.toLowerCase().includes(q) || o.name.toLowerCase().includes(q));
});

function applyFilters() {
    router.get('/admin/users', {
        search: searchQuery.value || undefined,
        role: roleFilter.value || undefined,
    }, { preserveState: true });
}

function openCreate() {
    editingId.value = null;
    formError.value = '';
    opdSearch.value = '';
    form.value = { name: '', email: '', password: '', role_ids: [], opd_ids: [] };
    dialogRef.value?.showModal();
}

function openEdit(u) {
    editingId.value = u.id;
    formError.value = '';
    opdSearch.value = '';
    form.value = {
        name: u.name,
        email: u.email,
        password: '',
        role_ids: (u.roles || []).map((r) => r.id),
        opd_ids: (u.opds || []).map((o) => o.id),
    };
    dialogRef.value?.showModal();
}

async function saveUser() {
    formError.value = '';
    if (!form.value.name.trim() || !form.value.email.trim() || form.value.role_ids.length === 0) {
        formError.value = 'Nama, email, dan minimal 1 peran wajib diisi.';
        return;
    }
    if (!editingId.value && (!form.value.password || form.value.password.length < 8)) {
        formError.value = 'Kata sandi baru wajib diisi (minimal 8 karakter).';
        return;
    }

    try {
        const payload = {
            name: form.value.name.trim(),
            email: form.value.email.trim(),
            role_ids: form.value.role_ids,
            opd_ids: form.value.opd_ids,
        };
        if (form.value.password) {
            payload.password = form.value.password;
        }

        if (editingId.value) {
            await axios.put(`/api/v1/users/${editingId.value}`, payload);
            toast.success('Data pengguna berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/users', payload);
            toast.success('Pengguna baru berhasil dibuat.');
        }
        dialogRef.value?.close();
        router.reload();
    } catch (e) {
        formError.value = e.response?.data?.message || 'Gagal menyimpan pengguna.';
        toast.error(formError.value);
    }
}

async function toggleActive(u) {
    if (u.id === currentUser.value?.id) {
        toast.warning('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        return;
    }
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
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Manajemen Pengguna &amp; Cakupan OPD</h1>
                <p class="text-[13px] text-slate-600">Kelola akun internal, peran RBAC, reset kata sandi, dan pembatasan cakupan OPD.</p>
            </div>
            <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Tambah Pengguna
            </button>
        </div>

        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari nama atau email pengguna" placeholder="Cari nama atau email pengguna..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="roleFilter" aria-label="Filter peran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua Peran</option>
                    <option v-for="r in roles" :key="r.id" :value="r.name">{{ r.display_name }}</option>
                </select>
                <button type="submit" class="min-h-10 rounded-lg bg-[#0B1F3A] px-4 py-1.5 text-sm font-semibold text-white">Cari</button>
            </form>
        </search>

        <div v-if="users.data?.length" class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div role="region" aria-label="Daftar pengguna" class="table-scroll">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-[13px] text-[#0B1F3A]">
                        <tr>
                            <th class="px-4 py-3 text-left font-bold">Nama &amp; Email</th>
                            <th class="px-4 py-3 text-left font-bold">Peran</th>
                            <th class="px-4 py-3 text-left font-bold">Cakupan OPD</th>
                            <th class="px-4 py-3 text-center font-bold">Status</th>
                            <th class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="u in users.data" :key="u.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 sticky-col">
                                <p class="font-semibold text-[#0B1F3A]">
                                    {{ u.name }}
                                    <span v-if="u.id === currentUser?.id" class="ml-1 rounded bg-[#F7F1DE] border border-[#D4A72C] px-1.5 py-0.5 text-[11px] font-bold text-[#0B1F3A]">Anda</span>
                                </p>
                                <p class="text-[13px] text-slate-600">{{ u.email }}</p>
                            </td>
                            <td class="px-4 py-3 text-[13px] font-semibold text-[#0B1F3A]">
                                {{ u.roles?.map(r => r.display_name).join(', ') || '-' }}
                            </td>
                            <td class="px-4 py-3 text-[13px] text-slate-600">
                                {{ u.opds?.length ? u.opds.map(o => o.code).join(', ') : 'Global Pemda' }}
                            </td>
                            <td class="px-4 py-3 text-center"><StatusBadge :status="u.is_active ? 'ACTIVE' : 'INACTIVE'" /></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex gap-1.5">
                                    <button type="button" :aria-label="`Ubah ${u.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold hover:bg-slate-100" @click="openEdit(u)">
                                        <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ubah
                                    </button>
                                    <button
                                        v-if="u.id !== currentUser?.id"
                                        type="button"
                                        :aria-label="`${u.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${u.name}`"
                                        class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-semibold hover:bg-slate-100"
                                        @click="toggleActive(u)"
                                    >
                                        <Power class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />{{ u.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="users.links?.length > 3" class="flex justify-end gap-1 border-t border-slate-200 px-4 py-3 text-[13px]">
                <Link v-for="link in users.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
            </div>
        </div>

        <EmptyState v-else pose="netral" title="Pengguna tidak ditemukan" description="Ubah kata kunci pencarian atau filter peran." />

        <dialog ref="dialogRef" aria-labelledby="usr-dlg" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="usr-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingId ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru' }}</h1>
            <form novalidate class="mt-4 space-y-4" @submit.prevent="saveUser">
                <div v-if="formError" role="alert" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[13px] font-medium text-red-800">{{ formError }}</div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nama Lengkap <span class="text-red-600">*</span></label>
                    <input v-model="form.name" type="text" required placeholder="Nama lengkap pengguna" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Email <span class="text-red-600">*</span></label>
                    <input v-model="form.email" type="email" required placeholder="nama@tanjungpinangkota.go.id" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">
                        {{ editingId ? 'Kata Sandi Baru (kosongkan jika tidak diganti)' : 'Kata Sandi (min. 8 karakter)' }}
                        <span v-if="!editingId" class="text-red-600">*</span>
                    </label>
                    <input v-model="form.password" type="password" :required="!editingId" minlength="8" autocomplete="new-password" class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <fieldset>
                    <legend class="text-[13px] font-semibold text-[#0B1F3A]">Peran Pengguna (pilih satu atau lebih) <span class="text-red-600">*</span></legend>
                    <div class="mt-2 grid grid-cols-2 gap-2 rounded-lg border border-slate-200 p-3">
                        <label v-for="r in roles" :key="r.id" class="flex items-center gap-2 text-[13px] text-slate-800 cursor-pointer">
                            <input v-model="form.role_ids" type="checkbox" :value="r.id" class="h-4 w-4 rounded border-slate-300 accent-[#0E9A6B]" />
                            <span>{{ r.display_name }}</span>
                        </label>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="text-[13px] font-semibold text-[#0B1F3A]">Cakupan OPD (kosongkan untuk akses seluruh OPD sesuai peran)</legend>
                    <input v-model="opdSearch" type="search" placeholder="Filter daftar OPD..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs" />
                    <div class="mt-1.5 max-h-36 overflow-y-auto space-y-1.5 rounded-lg border border-slate-200 p-3">
                        <label v-for="o in filteredOpds" :key="o.id" class="flex items-center gap-2 text-[13px] text-slate-800 cursor-pointer">
                            <input v-model="form.opd_ids" type="checkbox" :value="o.id" class="h-4 w-4 rounded border-slate-300 accent-[#0E9A6B]" />
                            <span>{{ o.code }} — {{ o.name }}</span>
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
