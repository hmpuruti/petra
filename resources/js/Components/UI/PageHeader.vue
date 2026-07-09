<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="sm:flex sm:items-center sm:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold text-gray-900 truncate">{{ title }}</h1>
            <p v-if="subtitle" class="mt-1 text-sm text-gray-500">{{ subtitle }}</p>
        </div>
        <div v-if="$slots.actions" class="mt-4 sm:mt-0 flex items-center gap-2 shrink-0">
            <slot name="actions" />
        </div>
    </div>
</template>
