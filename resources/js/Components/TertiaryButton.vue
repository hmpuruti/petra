<script setup>
defineProps({
    type: { type: String, default: 'button' },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-100 active:translate-y-px active:bg-brand-200 disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-300"
    >
        <slot />
    </button>
</template>
