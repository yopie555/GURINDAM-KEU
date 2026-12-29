<script setup>
defineProps({
    title: { type: String, required: true },
    value: { type: String, required: true },
    subtitle: { type: String, default: '' },
    accent: { type: String, default: 'emerald' }, // navy | emerald | gold
});

const accentClasses = {
    navy: 'border-t-[#0B1F3A]',
    emerald: 'border-t-[#0E9A6B]',
    gold: 'border-t-[#D4A72C]',
};
</script>

<template>
    <div :class="['rounded-xl border border-slate-200 border-t-4 bg-white p-5 shadow-xs', accentClasses[accent] || accentClasses.emerald]">
        <div class="flex items-start justify-between gap-2">
            <p class="text-[13px] font-semibold text-slate-600">{{ title }}</p>
            <slot name="icon" />
        </div>
        <p class="mt-2 text-2xl font-bold tracking-tight text-[#0B1F3A] tabular-nums">{{ value }}</p>
        <p v-if="subtitle" class="mt-1.5 text-[13px] font-medium text-slate-600 tabular-nums">{{ subtitle }}</p>
    </div>
</template>
