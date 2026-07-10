<script setup>
defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <div class="rounded-[10px] border border-neutral-150 bg-white shadow-card">
        <div
            v-if="title || $slots.header"
            class="flex items-center justify-between border-b border-neutral-100 px-5 py-3.5"
        >
            <h3 class="text-sm font-semibold text-neutral-900">
                <slot name="header">{{ title }}</slot>
            </h3>
            <slot name="headerActions" />
        </div>
        <div class="p-5">
            <slot />
        </div>
    </div>
</template>
