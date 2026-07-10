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
        class="rounded-md text-sm shadow-card placeholder:text-neutral-400 transition disabled:cursor-not-allowed disabled:bg-neutral-50 disabled:text-neutral-400"
        :class="error
            ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500'
            : 'border-neutral-300 focus:border-brand-500 focus:ring-brand-500'"
        :value="modelValue"
        :aria-invalid="error || undefined"
        @input="$emit('update:modelValue', $event.target.value)"
    >
</template>
