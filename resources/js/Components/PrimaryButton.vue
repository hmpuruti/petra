<script setup>
defineProps({
    type: { type: String, default: 'submit' },
    loading: { type: Boolean, default: false },
});
</script>

<template>
    <button
        :type="type"
        :disabled="loading || $attrs.disabled"
        class="inline-flex items-center justify-center gap-2 rounded-md bg-brand-700 px-3.5 py-2 text-sm font-medium text-white shadow-card transition hover:bg-brand-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 active:bg-brand-900 disabled:cursor-not-allowed disabled:opacity-50"
    >
        <svg
            v-if="loading"
            class="h-4 w-4 animate-spin"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
        </svg>
        <slot />
    </button>
</template>
