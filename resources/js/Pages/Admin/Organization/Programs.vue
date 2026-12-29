<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { Plus, Pencil, ChevronDown, ChevronRight, Search } from 'lucide-vue-next';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import SearchCombobox from '@/Components/Forms/SearchCombobox.vue';
import { useAuth } from '@/Composables/useAuth';
import { useToast } from '@/Composables/useToast';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    fiscalYears: Array,
    selectedYear: Number,
    opds: Array,
    programs: Object,
});

const { hasPermission } = useAuth();
const toast = useToast();

const yearFilter = ref(props.selectedYear);
const opdFilter = ref(props.filters?.opd_id || '');
const searchQuery = ref(props.filters?.search || '');
const collapsed = ref({});

const programDialog = ref(null);
const editingId = ref(null);
const form = ref({
    fiscal_year_id: props.fiscalYears?.find((f) => f.year === props.selectedYear)?.id || '',
    opd_id: '',
    code: '',
    name: '',
});

const opdOptions = computed(() => props.opds.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` })));

function toggleCollapse(id) {
    collapsed.value[id] = !collapsed.value[id];
}

function applyFilters() {
    router.get('/admin/programs', {
        fiscal_year: yearFilter.value,
        opd_id: opdFilter.value || undefined,
        search: searchQuery.value || undefined,
    }, { preserveState: true });
}

function openCreate() {
    editingId.value = null;
    form.value = {
        fiscal_year_id: props.fiscalYears?.find((f) => f.year === yearFilter.value)?.id || '',
        opd_id: '',
        code: '',
        name: '',
    };
    programDialog.value?.showModal();
}

function openEdit(p) {
    editingId.value = p.id;
    form.value = {
        fiscal_year_id: p.fiscal_year_id,
        opd_id: p.opd_id || '',
        code: p.code,
        name: p.name,
    };
    programDialog.value?.showModal();
}

async function saveProgram() {
    if (!form.value.code.trim() || !form.value.name.trim()) {
        toast.error('Kode dan nama program wajib diisi.');
        return;
    }
    try {
        if (editingId.value) {
            await axios.put(`/api/v1/programs/${editingId.value}`, form.value);
            toast.success('Program berhasil diperbarui.');
        } else {
            await axios.post('/api/v1/programs', form.value);
            toast.success('Program baru berhasil ditambahkan.');
        }
        programDialog.value?.close();
        router.reload();
    } catch (e) {
        toast.error(e.response?.data?.message || 'Gagal menyimpan program.');
    }
}
</script>

<template>
    <Head title="Program, Kegiatan &amp; Subkegiatan" />
    <AdminLayout>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0B1F3A]">Program, Kegiatan &amp; Subkegiatan</h1>
                <p class="text-[13px] text-slate-600">Hierarki nomenklatur program perencanaan &amp; penganggaran OPD.</p>
            </div>
            <button v-if="hasPermission('master.manage')" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0b825a]" @click="openCreate">
                <Plus class="h-4 w-4" aria-hidden="true" />Tambah Program
            </button>
        </div>

        <search>
            <form class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs" @submit.prevent="applyFilters">
                <div class="relative flex-1 min-w-48">
                    <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" aria-hidden="true" />
                    <input v-model="searchQuery" type="search" aria-label="Cari kode atau nama program" placeholder="Cari kode atau nama program..." class="min-h-10 w-full rounded-lg border border-slate-300 pl-9 pr-3 py-1.5 text-sm" />
                </div>
                <select v-model="yearFilter" aria-label="Tahun anggaran" class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
                </select>
                <select v-model="opdFilter" aria-label="Filter OPD" class="min-h-10 max-w-60 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm" @change="applyFilters">
                    <option value="">Semua OPD</option>
                    <option v-for="o in opds" :key="o.id" :value="o.id">{{ o.code }} — {{ o.name }}</option>
                </select>
                <button type="submit" class="min-h-10 rounded-lg bg-[#0B1F3A] px-4 py-1.5 text-sm font-semibold text-white">Cari</button>
            </form>
        </search>

        <div v-if="programs.data?.length" class="space-y-3">
            <div v-for="p in programs.data" :key="p.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <button type="button" class="flex items-center gap-2 text-left" :aria-expanded="!collapsed[p.id]" @click="toggleCollapse(p.id)">
                        <component :is="collapsed[p.id] ? ChevronRight : ChevronDown" class="h-4 w-4 text-[#0E9A6B]" aria-hidden="true" />
                        <div>
                            <span class="font-mono text-xs font-bold text-[#0E9A6B]">{{ p.code }}</span>
                            <h2 class="text-base font-bold text-[#0B1F3A]">{{ p.name }}</h2>
                        </div>
                    </button>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-[#F7F1DE] border border-[#D4A72C]/60 px-3 py-1 text-xs font-semibold text-[#0B1F3A]">
                            {{ p.opd?.name || 'Lintas OPD' }}
                        </span>
                        <button v-if="hasPermission('master.manage')" type="button" :aria-label="`Ubah program ${p.name}`" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-semibold" @click="openEdit(p)">
                            <Pencil class="inline h-3.5 w-3.5 mr-1" aria-hidden="true" />Ubah
                        </button>
                    </div>
                </div>

                <div v-if="!collapsed[p.id] && p.activities?.length" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                    <div v-for="act in p.activities" :key="act.id" class="pl-3 border-l-2 border-[#0E9A6B]/40">
                        <p class="text-[13px] font-semibold text-[#0B1F3A]">{{ act.code }} — {{ act.name }}</p>
                        <ul class="mt-1 space-y-0.5 pl-4 text-[13px] text-slate-600">
                            <li v-for="sub in act.sub_activities" :key="sub.id">
                                <span class="font-mono text-xs">{{ sub.code }}</span> — {{ sub.name }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <EmptyState v-else pose="berhitung" title="Program belum tersedia" description="Tambahkan program baru atau ubah filter tahun anggaran/OPD." />

        <div v-if="programs.links?.length > 3" class="flex justify-end gap-1 text-[13px]">
            <Link v-for="link in programs.links" :key="link.label" :href="link.url || '#'" :class="['rounded-lg border px-2.5 py-1', link.active ? 'bg-[#0B1F3A] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
        </div>

        <dialog ref="programDialog" aria-labelledby="prog-dlg" class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl">
            <h1 id="prog-dlg" class="text-lg font-bold text-[#0B1F3A]">{{ editingId ? 'Ubah Program' : 'Tambah Program Baru' }}</h1>
            <form novalidate class="mt-4 space-y-3.5" @submit.prevent="saveProgram">
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">OPD Penanggung Jawab</label>
                    <SearchCombobox v-model="form.opd_id" :options="opdOptions" placeholder="Cari OPD..." class="mt-1" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Kode Program <span class="text-red-600">*</span></label>
                    <input v-model="form.code" type="text" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-[13px] font-semibold text-[#0B1F3A]">Nama Program <span class="text-red-600">*</span></label>
                    <input v-model="form.name" type="text" required class="mt-1 min-h-11 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="rounded-lg border border-slate-300 px-4 py-2 text-sm" @click="programDialog?.close()">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0E9A6B] px-4 py-2 text-sm font-semibold text-white">Simpan</button>
                </div>
            </form>
        </dialog>
    </AdminLayout>
</template>
