<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: { type: Array, default: () => [] },
    meta: { type: Object, default: null },
});
</script>

<template>
    <div v-if="links.length > 3" class="mt-4 flex flex-wrap items-center justify-between gap-2">
        <p v-if="meta" class="text-xs tabular-nums text-neutral-500">
            {{ meta.from ?? 0 }}–{{ meta.to ?? 0 }} / {{ meta.total }}
        </p>
        <nav class="flex flex-wrap gap-1" aria-label="Pagination">
            <template v-for="(link, i) in links" :key="i">
                <span
                    v-if="!link.url"
                    class="select-none rounded-lg px-3 py-1.5 text-[13px] text-neutral-300"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    class="rounded-lg px-3 py-1.5 text-[13px] tabular-nums transition"
                    :class="link.active
                        ? 'bg-charcoal-950 font-semibold text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.15)]'
                        : 'text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900'"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
