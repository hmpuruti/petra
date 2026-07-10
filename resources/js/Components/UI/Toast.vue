<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from '@/Components/UI/Icon.vue';

/**
 * Flash toasts. Listens to the shared flash props (success/error/warning) and
 * shows a dismissible toast for ~4.5s. Motion is a simple 150ms fade/slide.
 */
const page = usePage();

const toasts = ref([]);
let id = 0;

const push = (kind, message) => {
    const toast = { id: ++id, kind, message };
    toasts.value.push(toast);
    setTimeout(() => dismiss(toast.id), 4500);
};

const dismiss = (toastId) => {
    toasts.value = toasts.value.filter((t) => t.id !== toastId);
};

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) push('success', flash.success);
        if (flash?.error) push('error', flash.error);
        if (flash?.warning) push('warning', flash.warning);
    },
    { deep: true, immediate: true },
);

const styles = {
    success: { wrap: 'border-success-500/30 bg-white', icon: 'check-circle', iconCls: 'text-success-600' },
    error: { wrap: 'border-danger-500/30 bg-white', icon: 'exclamation-triangle', iconCls: 'text-danger-600' },
    warning: { wrap: 'border-warning-500/30 bg-white', icon: 'exclamation-triangle', iconCls: 'text-warning-600' },
};
</script>

<template>
    <div
        aria-live="polite"
        class="pointer-events-none fixed inset-x-0 top-4 z-50 flex flex-col items-center gap-2 px-4 sm:items-end sm:pr-6"
    >
        <TransitionGroup
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 -translate-y-1"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg border p-3.5 shadow-overlay"
                :class="styles[toast.kind].wrap"
                role="status"
            >
                <Icon :name="styles[toast.kind].icon" size="md" :class="styles[toast.kind].iconCls" class="mt-0.5 shrink-0" />
                <p class="flex-1 text-sm text-neutral-800">{{ toast.message }}</p>
                <button
                    type="button"
                    class="shrink-0 rounded p-0.5 text-neutral-400 hover:text-neutral-600"
                    :aria-label="'Dismiss'"
                    @click="dismiss(toast.id)"
                >
                    <Icon name="x-mark" size="sm" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
