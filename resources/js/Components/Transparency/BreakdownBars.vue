<template>
    <div
        ref="el"
        class="rounded-3xl border border-neutral-150 bg-white p-6 shadow-card transition-all duration-700 ease-expo dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none sm:p-8"
        :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
    >
        <h3 class="text-xl font-semibold tracking-tight text-neutral-900 dark:text-white">
            {{ title }}
        </h3>
        <p
            v-if="body"
            class="mt-2 text-sm leading-relaxed text-neutral-600 dark:text-white/55"
        >
            {{ body }}
        </p>
        <ul class="mt-7 space-y-6">
            <li
                v-for="(item, index) in items"
                :key="item.name"
            >
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="min-w-0 truncate font-medium text-neutral-800 dark:text-white/85">{{ item.name }}</span>
                    <span class="shrink-0 text-xs tabular-nums text-neutral-500 dark:text-white/45">
                        {{ formatCurrency(item.total, currency) }} ({{ item.percent }}%)
                    </span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-neutral-100 dark:bg-white/10">
                    <div
                        class="h-full rounded-full bg-gradient-to-r transition-[width] duration-[1200ms] ease-expo"
                        :class="barColor(index)"
                        :style="{ width: inView ? `${item.percent}%` : '0%' }"
                    />
                </div>
            </li>
        </ul>
    </div>
</template>

<script setup>
import { useInView } from '@/composables/useInView';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';

defineProps({
    title: { type: String, required: true },
    body: { type: String, default: '' },
    items: { type: Array, default: () => [] },
    currency: { type: String, default: 'TZS' },
});

const { el, inView } = useInView(0.3);
const { formatCurrency } = useCurrencyFormatter();

const PALETTE = [
    'from-orange-600 to-amber-400',
    'from-indigo-600 to-violet-400',
    'from-emerald-600 to-teal-400',
    'from-rose-600 to-pink-400',
    'from-sky-600 to-cyan-400',
    'from-amber-600 to-yellow-400',
];

const barColor = (index) => PALETTE[index % PALETTE.length];
</script>
