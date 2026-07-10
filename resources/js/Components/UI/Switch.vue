<script setup>
import { computed } from 'vue';

/**
 * Meridian switch (design-directions/meridian-components.html · Switches).
 * Track 36×20 rounded-full, off bg-neutral-200 / on bg-brand-600 with an inset
 * shadow, a white knob that translates 16px, focus ring via shadow-ring, plus a
 * dense `sm` variant (28×16, knob translates 12px).
 */
const props = defineProps({
    modelValue: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    size: { type: String, default: 'md' }, // 'sm' | 'md'
});

const emit = defineEmits(['update:modelValue']);

const isSmall = computed(() => props.size === 'sm');

const trackClass = computed(() => [
    isSmall.value ? 'h-4 w-7' : 'h-5 w-9',
    props.modelValue
        ? 'bg-brand-600 shadow-[inset_0_1px_1px_rgb(13_21_38/0.12)]'
        : 'bg-neutral-200',
    props.disabled ? '!bg-neutral-100 cursor-not-allowed' : 'cursor-pointer',
]);

const knobClass = computed(() => [
    isSmall.value ? 'h-3 w-3' : 'h-4 w-4',
    props.modelValue
        ? isSmall.value ? 'translate-x-3' : 'translate-x-4'
        : 'translate-x-0',
    props.disabled ? 'shadow-none' : 'shadow-[0_1px_2px_rgb(13_21_38/0.25)]',
]);

const toggle = () => {
    if (props.disabled) {
        return;
    }
    emit('update:modelValue', !props.modelValue);
};
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="modelValue"
        :disabled="disabled"
        class="relative inline-flex flex-none items-center rounded-full p-0.5 transition-colors duration-150 ease-out focus:outline-none focus-visible:shadow-ring disabled:cursor-not-allowed"
        :class="trackClass"
        @click="toggle"
    >
        <span
            class="pointer-events-none inline-block rounded-full bg-white transition-transform duration-150 ease-out"
            :class="knobClass"
        />
    </button>
</template>
