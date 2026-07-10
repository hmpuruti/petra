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
            class="h-4 rounded-md bg-neutral-100"
            :class="i === lines ? 'w-2/3' : 'w-full'"
        />
    </div>
</template>
