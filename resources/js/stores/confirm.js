import { defineStore } from 'pinia';

/**
 * Promise-based confirm dialog:  if (await useConfirm().ask('Delete?')) { ... }
 */
export const useConfirm = defineStore('confirm', {
    state: () => ({ open: false, message: '', danger: true, resolver: null }),
    actions: {
        ask(message, { danger = true } = {}) {
            this.message = message;
            this.danger = danger;
            this.open = true;
            return new Promise((resolve) => { this.resolver = resolve; });
        },
        answer(value) {
            this.open = false;
            this.resolver?.(value);
            this.resolver = null;
        },
    },
});
