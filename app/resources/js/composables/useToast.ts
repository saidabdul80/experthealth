import { ref } from 'vue';

export type Toast = { id: number; kind: 'success' | 'error'; message: string };

export const toasts = ref<Toast[]>([]);
let nextId = 1;

export function dismissToast(id: number): void {
    toasts.value = toasts.value.filter((item) => item.id !== id);
}

function push(kind: Toast['kind'], message: string): void {
    const id = nextId++;
    toasts.value = [...toasts.value.slice(-2), { id, kind, message }];
    window.setTimeout(() => dismissToast(id), kind === 'error' ? 8000 : 4000);
}

export const toast = {
    success: (message: string) => push('success', message),
    error: (message: string) => push('error', message),
};
