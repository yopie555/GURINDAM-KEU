<script setup>
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { formatIdr, formatPct } from '@/Utils/format';

defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    breakdown: Array,
});

function changeYear(e) {
    router.get('/admin/revenues', { fiscal_year: e.target.value });
}
</script>

<template>
    <Head title="Pendapatan Daerah" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Target &amp; Realisasi Pendapatan Daerah</h1>
                <p class="text-sm text-slate-600">Ringkasan pendapatan berdasarkan klasifikasi kode rekening.</p>
            </div>
            <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
            </select>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Tabel pendapatan" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode Rekening</th>
                            <th class="px-4 py-3 text-left font-semibold">Uraian Pendapatan</th>
                            <th class="px-4 py-3 text-right font-semibold">Target</th>
                            <th class="px-4 py-3 text-right font-semibold">Realisasi</th>
                            <th class="px-4 py-3 text-right font-semibold">Capaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="row in breakdown" :key="row.account_code_id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ row.code }}</td>
                            <td class="px-4 py-2.5">{{ row.name }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ formatIdr(row.target_amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums font-medium">{{ formatIdr(row.realization_amount) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-[#16A34A]">{{ formatPct(row.percentage) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
