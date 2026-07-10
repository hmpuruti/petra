<script setup>
defineProps({
    lines: { type: Number, default: 3 },
});
</script>

<template>
    <div class="animate-pulse space-y-3" role="status" aria-label="Loading">
        <div
            v-for="i in lines"
            :key="i"
            class="h-4 rounded bg-neutral-200"
            :class="i === lines ? 'w-2/3' : 'w-full'"
        />
    </div>
</template>
