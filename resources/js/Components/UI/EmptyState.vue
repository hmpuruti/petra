<script setup>
import Icon from '@/Components/UI/Icon.vue';

defineProps({
    icon: { type: String, default: 'inbox' },
    title: { type: String, required: true },
    body: { type: String, default: '' },
});
</script>

<template>
    <div class="flex flex-col items-center px-6 py-12 text-center">
        <span class="box-content flex h-11 w-11 items-center justify-center rounded-full border-[6px] border-brand-25 bg-brand-50">
            <Icon :name="icon" size="md" class="text-brand-600" />
        </span>
        <h3 class="mt-3 text-sm font-semibold text-neutral-800">{{ title }}</h3>
        <p v-if="body" class="mt-1 max-w-sm text-sm text-neutral-500">{{ body }}</p>
        <div v-if="$slots.action" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
