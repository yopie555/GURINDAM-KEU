<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Lanjutkan' },
    cancelLabel: { type: String, default: 'Batal' },
    variant: { type: String, default: 'primary' }, // primary | danger
});

const emit = defineEmits(['confirm', 'cancel', 'update:open']);
const dialogRef = ref(null);

watch(
    () => props.open,
    (isOpen) => {
        const el = dialogRef.value;
        if (!el) return;
        if (isOpen && !el.open) {
            el.showModal();
        } else if (!isOpen && el.open) {
            el.close();
        }
    }
);

function onClose() {
    const el = dialogRef.value;
    const ret = el?.returnValue || '';
    if (el) el.returnValue = '';
    emit('update:open', false);
    if (ret === 'confirm') {
        emit('confirm');
    } else {
        emit('cancel');
    }
}
</script>

<template>
    <dialog
        ref="dialogRef"
        aria-labelledby="confirm-dialog-title"
        class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-0 shadow-2xl"
        @close="onClose"
    >
        <div class="p-6">
            <h1 id="confirm-dialog-title" class="text-lg font-semibold text-[#142D4E]">
                {{ title }}
            </h1>
            <p v-if="message" class="mt-2 text-sm leading-relaxed text-slate-600">
                {{ message }}
            </p>
            <div class="mt-4">
                <slot />
            </div>
            <form method="dialog" class="mt-6 flex items-center justify-end gap-3">
                <button
                    value="cancel"
                    autofocus
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]"
                >
                    {{ cancelLabel }}
                </button>
                <button
                    value="confirm"
                    :class="[
                        'rounded-lg px-4 py-2 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2',
                        variant === 'danger'
                            ? 'bg-red-600 hover:bg-red-700 focus-visible:outline-red-600'
                            : 'bg-[#2563EB] hover:bg-blue-700 focus-visible:outline-[#2563EB]',
                    ]"
                >
                    {{ confirmLabel }}
                </button>
            </form>
        </div>
    </dialog>
</template>
