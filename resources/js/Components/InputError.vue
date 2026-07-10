<script setup>
defineProps({
    message: String,
});
</script>

<template>
    <div v-show="message">
        <p class="flex items-center gap-1.5 text-[12.5px] font-medium text-danger-600">
            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ message }}
        </p>
    </div>
</template>
