<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';

defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    opds: Array,
    programs: Object,
});

function changeYear(e) {
    router.get('/admin/programs', { fiscal_year: e.target.value });
}
</script>

<template>
    <Head title="Program, Kegiatan &amp; Subkegiatan" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Program, Kegiatan &amp; Subkegiatan</h1>
                <p class="text-sm text-slate-600">Hierarki nomenklatur program perencanaan &amp; penganggaran OPD.</p>
            </div>
            <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
            </select>
        </div>

        <div class="space-y-4">
            <div v-for="p in programs.data" :key="p.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-mono text-xs font-semibold text-[#2563EB]">{{ p.code }}</span>
                        <h2 class="text-base font-semibold text-[#142D4E]">{{ p.name }}</h2>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ p.opd?.name }}</span>
                </div>
                <div v-if="p.activities?.length" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                    <div v-for="act in p.activities" :key="act.id" class="pl-3 border-l-2 border-slate-200">
                        <p class="text-xs font-semibold text-slate-800">{{ act.code }} — {{ act.name }}</p>
                        <ul class="mt-1 space-y-0.5 pl-4 text-xs text-slate-600">
                            <li v-for="sub in act.sub_activities" :key="sub.id">
                                <span class="font-mono text-[11px]">{{ sub.code }}</span> — {{ sub.name }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="programs.links?.length > 3" class="flex justify-end gap-1 text-xs">
            <Link v-for="link in programs.links" :key="link.label" :href="link.url || '#'" :class="['rounded border px-2.5 py-1', link.active ? 'bg-[#142D4E] text-white' : 'bg-white', !link.url ? 'opacity-40 pointer-events-none' : '']"><span v-html="link.label" /></Link>
        </div>
    </AdminLayout>
</template>
