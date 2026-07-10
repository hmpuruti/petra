<script setup>
defineProps({
    value: String,
});
</script>

<template>
    <label class="block text-[13px] font-semibold text-neutral-700">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
