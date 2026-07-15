<template>
    <section class="relative border-y border-orange-100 bg-gradient-to-r from-orange-50/70 via-white to-indigo-50/60 dark:border-white/5 dark:bg-white/[0.02] dark:bg-none">
        <dl
            ref="el"
            class="mx-auto grid max-w-6xl grid-cols-2 gap-px overflow-hidden px-4 py-10 sm:px-6 lg:grid-cols-4"
        >
            <div
                v-for="(stat, index) in items"
                :key="stat.label"
                class="px-5 py-4 transition-all duration-700 ease-expo"
                :class="[
                    inView ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0',
                    STAGGER[index],
                ]"
            >
                <dt class="flex items-center gap-2 text-xs font-medium uppercase tracking-[0.18em] text-neutral-500 dark:text-white/45">
                    <span
                        class="h-2 w-2 shrink-0 rounded-full"
                        :class="stat.dot"
                    />
                    {{ stat.label }}
                </dt>
                <dd class="mt-2 text-xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white sm:text-2xl lg:text-3xl">
                    <span class="sm:hidden">{{ stat.compactFormat(stat.value.value) }}</span>
                    <span class="hidden sm:inline">{{ stat.format(stat.value.value) }}</span>
                </dd>
            </div>
        </dl>
    </section>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import { useCountUp } from '@/composables/useCountUp';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';

const props = defineProps({
    stats: { type: Object, required: true },
    currency: { type: String, default: 'TZS' },
});

const { t } = useI18n();
const { formatCurrency, formatCompactCurrency } = useCurrencyFormatter();
const { el, inView } = useInView();

const STAGGER = ['delay-0', 'delay-100', 'delay-200', 'delay-300'];

const money = (value) => formatCurrency(value, props.currency);
const compactMoney = (value) => formatCompactCurrency(value, props.currency);
const count = (value) => Math.round(value).toLocaleString('en-US');

const items = [
    {
        label: t('transparency.stats.year_total'),
        value: useCountUp(props.stats.year_total ?? 0, inView),
        format: money,
        compactFormat: compactMoney,
        dot: 'bg-orange-500',
    },
    {
        label: t('transparency.stats.all_time_total'),
        value: useCountUp(props.stats.all_time_total ?? 0, inView),
        format: money,
        compactFormat: compactMoney,
        dot: 'bg-indigo-500',
    },
    {
        label: t('transparency.stats.gift_count'),
        value: useCountUp(props.stats.gift_count ?? 0, inView),
        format: count,
        compactFormat: count,
        dot: 'bg-emerald-500',
    },
    {
        label: t('transparency.stats.supporter_count'),
        value: useCountUp(props.stats.supporter_count ?? 0, inView),
        format: count,
        compactFormat: count,
        dot: 'bg-rose-500',
    },
];
</script>
