<script setup>
import { onMounted, ref } from 'vue';

defineProps({
    modelValue: [String, Number],
    error: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        ref="input"
        class="rounded-lg text-sm text-neutral-900 shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] placeholder:text-neutral-400 transition focus:outline-none focus:ring-0 disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400 disabled:shadow-none"
        :class="error
            ? 'border-danger-500 focus:border-danger-500 focus:shadow-ring-danger'
            : 'border-neutral-200 hover:border-neutral-300 focus:border-brand-600 focus:shadow-ring'"
        :value="modelValue"
        :aria-invalid="error || undefined"
        @input="$emit('update:modelValue', $event.target.value)"
    >
</template>
