<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    id: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    placeholder: { type: String, default: '0' },
    required: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const displayText = ref('');

function formatForDisplay(val) {
    if (val === null || val === undefined || val === '') return '';
    const str = String(val).replace(/[^\d.,]/g, '');
    if (!str) return '';
    const parts = str.split('.');
    const intPart = parts[0].replace(/\D/g, '');
    if (!intPart) return '';
    const grouped = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return parts.length > 1 && parts[1] !== '' ? `${grouped},${parts[1].slice(0, 2)}` : grouped;
}

watch(
    () => props.modelValue,
    (v) => {
        if (v === '' || v === null || v === undefined) {
            displayText.value = '';
        } else if (!displayText.value) {
            displayText.value = formatForDisplay(v);
        }
    },
    { immediate: true }
);

function onInput(e) {
    const raw = e.target.value;
    // Allow digits and single comma for cents
    const cleaned = raw.replace(/[^\d,]/g, '');
    const [intRaw, decRaw] = cleaned.split(',');
    const intDigits = (intRaw || '').replace(/^0+(?=\d)/, '');
    const grouped = intDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const decDigits = decRaw !== undefined ? decRaw.slice(0, 2) : null;

    displayText.value = decDigits !== null ? `${grouped || '0'},${decDigits}` : grouped;

    if (!intDigits && !decDigits) {
        emit('update:modelValue', '');
        return;
    }

    const numeric = `${intDigits || '0'}.${(decDigits || '').padEnd(2, '0')}`;
    emit('update:modelValue', numeric);
}

const previewIdr = computed(() => {
    if (!props.modelValue) return '';
    const n = Number(props.modelValue);
    if (Number.isNaN(n)) return '';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(n);
});
</script>

<template>
    <div>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-semibold text-slate-500">
                Rp
            </span>
            <input
                :id="id || undefined"
                :value="displayText"
                type="text"
                inputmode="decimal"
                :required="required"
                :placeholder="placeholder"
                :aria-invalid="Boolean(error)"
                class="block min-h-11 w-full rounded-lg border bg-white py-2 pl-10 pr-3 text-sm font-medium text-slate-900 tabular-nums"
                :class="error ? 'border-red-500' : 'border-slate-300 focus:border-[#0E9A6B]'"
                @input="onInput"
            />
        </div>
        <p v-if="previewIdr" class="mt-1 text-[13px] text-slate-600">Terbaca: {{ previewIdr }}</p>
        <p v-if="error" class="mt-1 text-[13px] font-medium text-red-600">{{ error }}</p>
    </div>
</template>
