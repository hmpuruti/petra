<script setup>
defineProps({
    type: { type: String, default: 'button' },
    loading: { type: Boolean, default: false },
});
</script>

<template>
    <button
        :type="type"
        :disabled="loading || $attrs.disabled"
        class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#A82014] bg-btn-danger px-4 py-2 text-sm font-semibold text-white shadow-btn-pri transition hover:bg-btn-danger-hover active:translate-y-px disabled:cursor-not-allowed disabled:border-transparent disabled:bg-none disabled:bg-neutral-100 disabled:text-neutral-300 disabled:shadow-none"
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
