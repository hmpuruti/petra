<script setup>
defineProps({
    type: { type: String, default: 'button' },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center gap-2 rounded-lg border border-neutral-200 bg-white px-4 py-2 text-sm font-semibold text-neutral-700 shadow-card transition hover:border-neutral-300 hover:bg-neutral-25 active:translate-y-px active:bg-neutral-50 disabled:cursor-not-allowed disabled:border-neutral-100 disabled:bg-neutral-25 disabled:text-neutral-300 disabled:shadow-none"
    >
        <slot />
    </button>
</template>
