<script setup>
defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <div class="bg-white shadow-sm ring-1 ring-gray-900/5 rounded-xl">
        <div v-if="title || $slots.header" class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-semibold text-gray-900">
                <slot name="header">{{ title }}</slot>
            </h3>
            <slot name="headerActions" />
        </div>
        <div class="p-5">
            <slot />
        </div>
    </div>
</template>
