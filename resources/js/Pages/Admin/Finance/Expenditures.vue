<script setup>
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatIdr, formatPct } from '@/Utils/format';

defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    byAccount: Array,
    byOpd: Array,
});

function changeYear(e) {
    router.get('/admin/expenditures', { fiscal_year: e.target.value });
}
</script>

<template>
    <Head title="Belanja Daerah" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Ringkasan Belanja Daerah</h1>
                <p class="text-sm text-slate-600">Perbandingan anggaran dan realisasi belanja per rekening dan OPD.</p>
            </div>
            <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
            </select>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <h2 class="px-5 pt-4 text-base font-semibold text-[#142D4E]">Belanja per Kode Rekening</h2>
            <div tabindex="0" role="region" aria-label="Tabel belanja per rekening" class="table-wrapper mt-3">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold">Nama Rekening</th>
                            <th class="px-4 py-3 text-right font-semibold">Anggaran</th>
                            <th class="px-4 py-3 text-right font-semibold">Realisasi</th>
                            <th class="px-4 py-3 text-right font-semibold">Sisa</th>
                            <th class="px-4 py-3 text-right font-semibold">Serapan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in byAccount" :key="row.account_code_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-xs">{{ row.code }}</td>
                            <td class="px-4 py-2">{{ row.name }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ formatIdr(row.budget_amount) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ formatIdr(row.realization_amount) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ formatIdr(row.remaining_amount) }}</td>
                            <td class="px-4 py-2 text-right font-semibold text-[#2563EB]">{{ formatPct(row.percentage) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
