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
    emerald: 'bg-success-50 text-success-700 ring-success-500/25',
    green: 'bg-success-50 text-success-700 ring-success-500/25',
    teal: 'bg-success-50 text-success-700 ring-success-500/25',
    // Attention
    amber: 'bg-warning-50 text-warning-700 ring-warning-500/30',
    orange: 'bg-warning-50 text-warning-700 ring-warning-500/30',
    yellow: 'bg-warning-50 text-warning-700 ring-warning-500/30',
    // Problem
    red: 'bg-danger-50 text-danger-700 ring-danger-500/25',
    pink: 'bg-danger-50 text-danger-700 ring-danger-500/25',
    // Informational
    blue: 'bg-info-50 text-info-700 ring-info-500/25',
    cyan: 'bg-info-50 text-info-700 ring-info-500/25',
    sky: 'bg-info-50 text-info-700 ring-info-500/25',
    indigo: 'bg-info-50 text-info-700 ring-info-500/25',
    // Emphasis (kept quiet: clay)
    violet: 'bg-clay-50 text-clay-800 ring-clay-500/25',
    purple: 'bg-clay-50 text-clay-800 ring-clay-500/25',
    // Idle
    slate: 'bg-neutral-100 text-neutral-600 ring-neutral-400/25',
    gray: 'bg-neutral-100 text-neutral-600 ring-neutral-400/25',
    'blue-grey': 'bg-neutral-100 text-neutral-600 ring-neutral-400/25',
};

const cls = computed(() => styles[props.color] || styles.slate);
</script>

<template>
    <span
        class="inline-flex items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="cls"
    >
        <slot>{{ label }}</slot>
    </span>
</template>
