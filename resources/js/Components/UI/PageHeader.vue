<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="gap-4 sm:flex sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="truncate font-display text-display font-semibold text-neutral-900">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-neutral-500">{{ subtitle }}</p>
        </div>
        <div v-if="$slots.actions" class="mt-4 flex shrink-0 items-center gap-2 sm:mt-0">
            <slot name="actions" />
        </div>
    </div>
</template>
