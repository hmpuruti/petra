<script setup>
import { computed } from 'vue';

const props = defineProps({
    percent: { type: Number, default: 0 },
    color: { type: String, default: 'brand' },
});

const width = computed(() => `${Math.max(0, Math.min(100, props.percent))}%`);

const barClass = computed(() => ({
    brand: 'bg-brand-600',
    emerald: 'bg-emerald-600',
    amber: 'bg-amber-500',
    red: 'bg-red-600',
    blue: 'bg-blue-600',
}[props.color] || 'bg-brand-600'));
</script>

<template>
    <div class="w-full bg-gray-100 rounded-full h-2 overflow-hidden">
        <div class="h-2 rounded-full transition-all" :class="barClass" :style="{ width }" />
    </div>
</template>
