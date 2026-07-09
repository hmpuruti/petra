<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
</script>

<template>
    <Link href="/" class="flex flex-col items-center gap-3">
        <ApplicationMark class="h-14 w-14" />
        <span class="font-display text-3xl font-semibold text-neutral-900 tracking-tight">Petra</span>
        <span class="text-sm text-neutral-500 -mt-2">Donor &amp; Centre Management</span>
    </Link>
</template>
