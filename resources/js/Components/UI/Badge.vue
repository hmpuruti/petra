<script setup>
import { computed } from 'vue';

/**
 * Status pill. Enum color() names (Tailwind families) map onto the Petra
 * semantic families so every status reads consistently: greens = positive,
 * ambers = attention, reds = problem, blues = informational, neutrals = idle.
 */
const props = defineProps({
    color: { type: String, default: 'slate' },
    label: { type: String, default: '' },
});

const styles = {
    // Positive
    emerald: 'bg-success-50 text-success-600',
    green: 'bg-success-50 text-success-600',
    teal: 'bg-success-50 text-success-600',
    // Attention
    amber: 'bg-warning-50 text-warning-600',
    orange: 'bg-warning-50 text-warning-600',
    yellow: 'bg-warning-50 text-warning-600',
    // Problem
    red: 'bg-danger-50 text-danger-600',
    pink: 'bg-danger-50 text-danger-600',
    // Informational
    blue: 'bg-info-50 text-info-700',
    cyan: 'bg-info-50 text-info-700',
    sky: 'bg-info-50 text-info-700',
    indigo: 'bg-info-50 text-info-700',
    // Emphasis
    violet: 'bg-brand-50 text-brand-700',
    purple: 'bg-brand-50 text-brand-700',
    // Idle
    slate: 'bg-neutral-50 text-neutral-500',
    gray: 'bg-neutral-50 text-neutral-500',
    'blue-grey': 'bg-neutral-50 text-neutral-500',
};

const cls = computed(() => styles[props.color] || styles.slate);
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11.5px] font-semibold"
        :class="cls"
    >
        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-current" aria-hidden="true" />
        <slot>{{ label }}</slot>
    </span>
</template>
