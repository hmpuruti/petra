<template>
    <div
        ref="el"
        class="rounded-2xl border-2 border-charcoal-100 bg-white p-6 transition-all duration-700 ease-expo dark:border-white/10 dark:bg-white/[0.03] sm:p-8"
        :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
    >
        <h3 class="text-xl font-extrabold tracking-tight text-charcoal-900 dark:text-white">
            {{ title }}
        </h3>
        <span
            class="mt-3 block h-1 w-10 -skew-x-12 bg-gold-500"
            aria-hidden="true"
        />
        <p
            v-if="body"
            class="mt-3 text-sm leading-relaxed text-charcoal-600 dark:text-white/55"
        >
            {{ body }}
        </p>
        <ul class="mt-7 space-y-6">
            <li
                v-for="(item, index) in items"
                :key="item.name"
            >
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="min-w-0 truncate font-bold text-charcoal-800 dark:text-white/85">{{ item.name }}</span>
                    <span class="shrink-0 text-xs font-semibold tabular-nums text-charcoal-500 dark:text-white/45">
                        {{ formatCurrency(item.total, currency) }}
                        <span class="ml-1 inline-block bg-charcoal-950 px-1.5 py-0.5 font-bold text-gold-400 dark:bg-gold-500 dark:text-charcoal-950">{{ item.percent }}%</span>
                    </span>
                </div>
                <div class="mt-2.5 h-2.5 overflow-hidden rounded-full bg-charcoal-100 dark:bg-white/10">
                    <div
                        class="h-full rounded-full transition-[width] duration-[1200ms] ease-expo"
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
    'bg-gold-500',
    'bg-charcoal-800 dark:bg-white/70',
    'bg-gold-300',
    'bg-charcoal-500 dark:bg-white/40',
    'bg-gold-600',
    'bg-charcoal-300 dark:bg-white/25',
];

const barColor = (index) => PALETTE[index % PALETTE.length];
</script>
