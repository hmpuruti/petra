<template>
    <div
        ref="el"
        class="max-w-2xl transition-all duration-700 ease-expo"
        :class="[
            inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0',
            center ? 'mx-auto text-center' : '',
        ]"
    >
        <p
            v-if="eyebrow"
            class="inline-block -skew-x-12 bg-charcoal-950 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.2em] text-gold-400 dark:bg-gold-500 dark:text-charcoal-950"
        >
            <span class="inline-block skew-x-12">{{ eyebrow }}</span>
        </p>
        <h2 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-charcoal-900 dark:text-white sm:text-4xl">
            {{ title }}
        </h2>
        <span
            class="mt-4 block h-1.5 w-14 -skew-x-12 bg-gold-500"
            :class="center ? 'mx-auto' : ''"
            aria-hidden="true"
        />
        <p
            v-if="body"
            class="mt-4 text-base leading-relaxed text-charcoal-600 dark:text-white/60"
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
    center: { type: Boolean, default: false },
});

const { el, inView } = useInView();
</script>
