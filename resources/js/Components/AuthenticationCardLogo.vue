<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
</script>

<template>
    <Link href="/" class="flex flex-col items-center gap-3">
        <ApplicationMark class="h-20" />
        <span class="text-sm text-neutral-500">Donor &amp; Centre Management</span>
    </Link>
</template>
