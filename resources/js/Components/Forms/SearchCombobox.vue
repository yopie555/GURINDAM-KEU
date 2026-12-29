<script setup>
import { computed, ref, watch } from 'vue';
import { ChevronDown, Search, X } from 'lucide-vue-next';

const props = defineProps({
    id: { type: String, default: '' },
    modelValue: { type: [String, Number], default: '' },
    options: { type: Array, default: () => [] }, // [{ value, label }]
    placeholder: { type: String, default: 'Cari dan pilih...' },
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const open = ref(false);
const query = ref('');

const selectedOption = computed(() => props.options.find((o) => String(o.value) === String(props.modelValue)) || null);

const filteredOptions = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.options.slice(0, 60);
    return props.options.filter((o) => o.label.toLowerCase().includes(q)).slice(0, 60);
});

watch(
    () => props.modelValue,
    () => {
        if (!open.value) query.value = '';
    }
);

function selectOption(opt) {
    emit('update:modelValue', opt.value);
    open.value = false;
    query.value = '';
}

function clearSelection() {
    emit('update:modelValue', '');
    query.value = '';
}
</script>

<template>
    <div class="relative">
        <div class="flex items-center">
            <button
                :id="id || undefined"
                type="button"
                :disabled="disabled"
                :aria-expanded="open"
                class="flex min-h-11 w-full items-center justify-between gap-2 rounded-lg border bg-white px-3 py-2 text-left text-sm transition disabled:bg-slate-100"
                :class="error ? 'border-red-500' : 'border-slate-300 hover:border-[#0E9A6B]'"
                @click="open = !open"
            >
                <span :class="selectedOption ? 'text-slate-900 font-medium truncate' : 'text-slate-500 truncate'">
                    {{ selectedOption ? selectedOption.label : placeholder }}
                </span>
                <span class="flex items-center gap-1 shrink-0">
                    <X
                        v-if="selectedOption && !required && !disabled"
                        class="h-4 w-4 text-slate-400 hover:text-slate-700"
                        aria-label="Hapus pilihan"
                        @click.stop="clearSelection"
                    />
                    <ChevronDown class="h-4 w-4 text-slate-500" aria-hidden="true" />
                </span>
            </button>
        </div>

        <div
            v-if="open"
            class="absolute z-50 mt-1 w-full rounded-xl border border-slate-200 bg-white shadow-xl"
        >
            <div class="flex items-center gap-2 border-b border-slate-100 px-3 py-2">
                <Search class="h-4 w-4 text-slate-400 shrink-0" aria-hidden="true" />
                <input
                    v-model="query"
                    type="search"
                    autofocus
                    placeholder="Ketik kode atau nama..."
                    class="w-full text-sm text-slate-900 focus:outline-none"
                />
            </div>
            <ul role="listbox" class="max-h-56 overflow-y-auto py-1 text-sm">
                <li
                    v-for="opt in filteredOptions"
                    :key="opt.value"
                    role="option"
                    :aria-selected="String(opt.value) === String(modelValue)"
                    class="cursor-pointer px-3 py-2 hover:bg-[#F7F1DE]"
                    :class="String(opt.value) === String(modelValue) ? 'bg-emerald-50 font-semibold text-[#0B1F3A]' : 'text-slate-700'"
                    @click="selectOption(opt)"
                >
                    {{ opt.label }}
                </li>
                <li v-if="!filteredOptions.length" class="px-3 py-3 text-center text-[13px] text-slate-500">
                    Tidak ada hasil cocok.
                </li>
            </ul>
        </div>
    </div>
</template>
