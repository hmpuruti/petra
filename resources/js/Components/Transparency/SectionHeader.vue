<template>
    <div
        ref="el"
        class="max-w-2xl transition-all duration-700 ease-expo"
        :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
    >
        <p
            v-if="eyebrow"
            class="text-xs font-semibold uppercase tracking-[0.22em] text-orange-600 dark:text-orange-400"
        >
            {{ eyebrow }}
        </p>
        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-neutral-900 dark:text-white sm:text-4xl">
            {{ title }}
        </h2>
        <p
            v-if="body"
            class="mt-4 text-base leading-relaxed text-neutral-600 dark:text-white/60"
        >
            {{ body }}
        </p>
    </div>
</template>

<script setup>
import { useInView } from '@/composables/useInView';

defineProps({
    eyebrow: { type: String, default: '' },
    title: { type: String, required: true },
    body: { type: String, default: '' },
});

const { el, inView } = useInView();
</script>
