import { defineStore } from 'pinia';

let nextId = 1;

export const useToast = defineStore('toast', {
    state: () => ({ items: [] }),
    actions: {
        push(type, message, timeout = 3500) {
            if (!message) return;
            const id = nextId++;
            this.items.push({ id, type, message });
            setTimeout(() => this.dismiss(id), timeout);
        },
        success(message) { this.push('success', message); },
        error(message) { this.push('error', message, 5000); },
        info(message) { this.push('info', message); },
        dismiss(id) { this.items = this.items.filter((t) => t.id !== id); },
    },
});
