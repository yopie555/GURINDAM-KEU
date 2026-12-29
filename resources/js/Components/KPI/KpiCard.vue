<script setup>
defineProps({
    title: { type: String, required: true },
    value: { type: String, required: true },
    subtitle: { type: String, default: '' },
    accent: { type: String, default: 'navy' }, // navy | blue | green | gold
});

const accentClasses = {
    navy: 'border-t-[#142D4E]',
    blue: 'border-t-[#2563EB]',
    green: 'border-t-[#16A34A]',
    gold: 'border-t-[#D99A22]',
};
</script>

<template>
    <div :class="['rounded-xl border border-slate-200 border-t-4 bg-white p-5 shadow-xs', accentClasses[accent] || accentClasses.navy]">
        <div class="flex items-start justify-between gap-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ title }}</p>
            <slot name="icon" />
        </div>
        <p class="mt-2 text-2xl font-bold tracking-tight text-[#142D4E]">{{ value }}</p>
        <p v-if="subtitle" class="mt-1.5 text-xs font-medium text-slate-600">{{ subtitle }}</p>
    </div>
</template>
