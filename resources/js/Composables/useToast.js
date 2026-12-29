import { reactive } from 'vue';

const state = reactive({
    items: [],
    announcement: '',
});

let nextId = 1;

export function useToast() {
    function push(message, type = 'success', timeout = 5000) {
        const id = nextId++;
        state.items.push({ id, message, type });
        state.announcement = message;

        if (typeof document !== 'undefined' && typeof document.ariaNotify === 'function') {
            document.ariaNotify(message);
        }

        if (timeout > 0) {
            setTimeout(() => remove(id), timeout);
        }
    }

    function remove(id) {
        const idx = state.items.findIndex((t) => t.id === id);
        if (idx !== -1) state.items.splice(idx, 1);
    }

    return {
        toasts: state.items,
        state,
        push,
        remove,
        success: (msg) => push(msg, 'success'),
        error: (msg) => push(msg, 'error', 7000),
        warning: (msg) => push(msg, 'warning', 6000),
    };
}
