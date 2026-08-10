<template>
    <section class="relative overflow-hidden border-b border-charcoal-100 bg-white dark:border-white/5 dark:bg-transparent">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.stats.eyebrow')"
                :title="t('transparency.stats.title')"
                center
            />

            <dl
                ref="el"
                class="mt-14 grid grid-cols-2 gap-x-4 gap-y-12 lg:grid-cols-4"
            >
                <div
                    v-for="(stat, index) in items"
                    :key="stat.label"
                    class="flex flex-col items-center text-center transition-all duration-700 ease-expo"
                    :class="[
                        inView ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0',
                        STAGGER[index],
                    ]"
                >
                    <span class="relative flex h-24 w-24 items-center justify-center rounded-full bg-gold-500 sm:h-28 sm:w-28">
                        <span
                            class="absolute inset-0 rounded-full border-2 border-dashed border-charcoal-950/25"
                            aria-hidden="true"
                        />
                        <svg
                            class="h-10 w-10 text-charcoal-950 sm:h-12 sm:w-12"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path
                                :d="stat.icon"
                                stroke="currentColor"
                                stroke-width="1.6"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>
                    <dd class="mt-5 text-2xl font-black tabular-nums tracking-tight text-charcoal-950 dark:text-white sm:text-3xl">
                        <span class="sm:hidden">{{ stat.compactFormat(stat.value.value) }}</span>
                        <span class="hidden sm:inline">{{ stat.format(stat.value.value) }}</span>
                    </dd>
                    <dt class="mt-2 max-w-[11rem] text-[11px] font-bold uppercase tracking-[0.16em] text-charcoal-500 dark:text-white/50">
                        {{ stat.label }}
                    </dt>
                </div>
            </dl>
        </div>
    </section>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import { useCountUp } from '@/composables/useCountUp';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';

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
        icon: 'M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 6.6 5.5 5.5 0 0121.5 12c-2.5 4.5-9.5 9-9.5 9z',
    },
    {
        label: t('transparency.stats.all_time_total'),
        value: useCountUp(props.stats.all_time_total ?? 0, inView),
        format: money,
        compactFormat: compactMoney,
        icon: 'M4 21h16M6 21V10m4 11V10m4 11V10m4 11V10M3 7l9-4 9 4v3H3V7z',
    },
    {
        label: t('transparency.stats.gift_count'),
        value: useCountUp(props.stats.gift_count ?? 0, inView),
        format: count,
        compactFormat: count,
        icon: 'M20 12v9H4v-9m-1-5h18v5H3V7zm9 0v14m0-14S10.5 3 7.5 3a2 2 0 000 4H12zm0 0s1.5-4 4.5-4a2 2 0 010 4H12z',
    },
    {
        label: t('transparency.stats.supporter_count'),
        value: useCountUp(props.stats.supporter_count ?? 0, inView),
        format: count,
        compactFormat: count,
        icon: 'M16 11a4 4 0 10-8 0m-5 10a7 7 0 0114 0m0-4.6a4 4 0 012.8 3.8M17.5 7.2a3 3 0 11-2-3',
    },
];
</script>
