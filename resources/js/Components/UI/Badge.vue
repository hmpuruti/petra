<script setup>
import { computed } from 'vue';

const props = defineProps({
    color: { type: String, default: 'slate' },
    label: { type: String, default: '' },
});

// Full literal class strings so Tailwind keeps them in the build.
const styles = {
    slate: 'bg-slate-50 text-slate-700 ring-slate-600/20',
    gray: 'bg-gray-100 text-gray-700 ring-gray-500/20',
    red: 'bg-red-50 text-red-700 ring-red-600/20',
    orange: 'bg-orange-50 text-orange-800 ring-orange-600/20',
    amber: 'bg-amber-50 text-amber-800 ring-amber-600/20',
    green: 'bg-green-50 text-green-700 ring-green-600/20',
    emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    teal: 'bg-teal-50 text-teal-700 ring-teal-600/20',
    cyan: 'bg-cyan-50 text-cyan-700 ring-cyan-600/20',
    blue: 'bg-blue-50 text-blue-700 ring-blue-600/20',
    indigo: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    violet: 'bg-violet-50 text-violet-700 ring-violet-600/20',
    purple: 'bg-purple-50 text-purple-700 ring-purple-600/20',
    pink: 'bg-pink-50 text-pink-700 ring-pink-600/20',
};

const cls = computed(() => styles[props.color] || styles.slate);
</script>

<template>
    <span
        class="inline-flex items-center gap-x-1 rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="cls"
    >
        <slot>{{ label }}</slot>
    </span>
</template>
