<script setup>
import { computed } from 'vue';

const props = defineProps({
    percent: { type: Number, default: 0 },
    color: { type: String, default: 'brand' },
});

const width = computed(() => `${Math.max(0, Math.min(100, props.percent))}%`);

const barClass = computed(() => ({
    brand: 'bg-brand-600',
    emerald: 'bg-success-500',
    amber: 'bg-warning-500',
    red: 'bg-danger-500',
    blue: 'bg-info-500',
    clay: 'bg-clay-500',
}[props.color] || 'bg-brand-600'));
</script>

<template>
    <div
        class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-200"
        role="progressbar"
        :aria-valuenow="Math.round(percent)"
        aria-valuemin="0"
        aria-valuemax="100"
    >
        <div class="h-full rounded-full transition-all" :class="barClass" :style="{ width }" />
    </div>
</template>
