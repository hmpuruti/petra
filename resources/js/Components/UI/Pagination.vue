<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, default: () => [] },
    meta: { type: Object, default: null },
});
</script>

<template>
    <div v-if="links.length > 3" class="flex flex-wrap items-center justify-between gap-2 mt-4">
        <p v-if="meta" class="text-xs text-gray-500">
            {{ meta.from ?? 0 }}–{{ meta.to ?? 0 }} / {{ meta.total }}
        </p>
        <div class="flex flex-wrap gap-1">
            <template v-for="(link, i) in links" :key="i">
                <span
                    v-if="!link.url"
                    class="px-3 py-1.5 text-sm text-gray-300 select-none"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    class="px-3 py-1.5 text-sm rounded-md border transition"
                    :class="link.active
                        ? 'bg-brand-600 border-brand-600 text-white'
                        : 'bg-white border-gray-200 text-gray-600 hover:bg-gray-50'"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
