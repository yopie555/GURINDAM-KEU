<script setup>
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import StatusBadge from '@/Components/UI/StatusBadge.vue';
import { formatIdr } from '@/Utils/format';

defineProps({
    fiscalYears: Array,
    selectedYear: Number,
    items: Array,
});

function changeYear(e) {
    router.get('/admin/financing', { fiscal_year: e.target.value });
}
</script>

<template>
    <Head title="Pembiayaan Daerah" />
    <AdminLayout>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#142D4E]">Ringkasan Pembiayaan Daerah</h1>
                <p class="text-sm text-slate-600">Penerimaan dan pengeluaran pembiayaan daerah.</p>
            </div>
            <select :value="selectedYear" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm" @change="changeYear">
                <option v-for="fy in fiscalYears" :key="fy.id" :value="fy.year">TA {{ fy.year }}</option>
            </select>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div tabindex="0" role="region" aria-label="Tabel pembiayaan" class="table-wrapper">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Kode Rekening</th>
                            <th class="px-4 py-3 text-left font-semibold">Uraian</th>
                            <th class="px-4 py-3 text-center font-semibold">Arah</th>
                            <th class="px-4 py-3 text-right font-semibold">Anggaran</th>
                            <th class="px-4 py-3 text-right font-semibold">Realisasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ item.account_code?.code }}</td>
                            <td class="px-4 py-2.5">{{ item.account_code?.name }}</td>
                            <td class="px-4 py-2.5 text-center"><StatusBadge :status="item.direction" /></td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ formatIdr(item.budget_amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums font-medium">{{ formatIdr(item.realization_amount) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AdminLayout>
</template>
