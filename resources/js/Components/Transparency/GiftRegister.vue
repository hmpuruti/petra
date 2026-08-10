<template>
    <section
        id="ledger"
        class="scroll-mt-28"
    >
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.register.eyebrow')"
                :title="t('transparency.register.title')"
                :body="t('transparency.register.body')"
            />

            <div
                v-if="gifts.length"
                class="mt-8 flex flex-wrap items-center gap-2 text-xs font-semibold text-charcoal-500 dark:text-white/45"
            >
                <span class="inline-flex items-center gap-1.5 bg-charcoal-950 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-[0.14em] text-white dark:bg-white/10">
                    <svg
                        class="h-3.5 w-3.5 text-gold-400"
                        viewBox="0 0 24 24"
                        fill="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    {{ t('transparency.register.period') }}
                </span>
                <span>{{ t('transparency.register.count', { count: gifts.length }) }}</span>
            </div>

            <div
                v-if="gifts.length"
                ref="el"
                class="mt-4"
            >
                <div class="max-h-[38rem] overflow-auto rounded-t-2xl bg-white shadow-overlay dark:bg-night-900">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-charcoal-950 dark:bg-charcoal-950">
                            <tr class="text-left text-[10px] font-extrabold uppercase tracking-[0.18em] text-white">
                                <th class="px-6 py-4 font-extrabold">{{ t('transparency.register.columns.date') }}</th>
                                <th class="px-6 py-4 font-extrabold">{{ t('transparency.register.columns.donor') }}</th>
                                <th class="hidden px-6 py-4 font-extrabold sm:table-cell">{{ t('transparency.register.columns.channel') }}</th>
                                <th class="hidden px-6 py-4 font-extrabold md:table-cell">{{ t('transparency.register.columns.allocation') }}</th>
                                <th class="px-6 py-4 text-right font-extrabold">
                                    <span class="inline-block bg-gold-500 px-2 py-0.5 text-charcoal-950">{{ t('transparency.register.columns.amount') }}</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(gift, index) in gifts"
                                :key="index"
                                class="border-b border-charcoal-100 transition-all duration-500 ease-expo last:border-0 hover:bg-gold-50 dark:border-white/5 dark:hover:bg-white/[0.04]"
                                :class="[
                                    inView ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0',
                                    STAGGER[Math.min(index, STAGGER.length - 1)],
                                ]"
                            >
                                <td class="whitespace-nowrap px-6 py-4 text-xs font-semibold tabular-nums text-charcoal-500 dark:text-white/45">
                                    {{ formatDate(gift.date) }}
                                </td>
                                <td class="px-6 py-4 font-bold text-charcoal-900 dark:text-white/90">
                                    {{ gift.donor }}
                                </td>
                                <td class="hidden px-6 py-4 sm:table-cell">
                                    <span class="inline-flex bg-charcoal-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-charcoal-700 dark:bg-white/10 dark:text-white/70">
                                        {{ gift.channel }}
                                    </span>
                                </td>
                                <td class="hidden px-6 py-4 text-charcoal-600 dark:text-white/55 md:table-cell">
                                    {{ gift.allocation || '-' }}
                                </td>
                                <td class="cell-money px-6 py-4 font-extrabold tabular-nums text-charcoal-950 dark:text-gold-400">
                                    {{ formatNumber(gift.amount) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <ReceiptEdge class="block h-2.5 w-full text-white dark:text-night-900" />
            </div>
            <p
                v-else
                class="mt-12 rounded-2xl border-2 border-dashed border-charcoal-200 px-6 py-12 text-center text-sm text-charcoal-500 dark:border-white/15 dark:text-white/50"
            >
                {{ t('transparency.register.empty') }}
            </p>

            <p class="mt-6 flex max-w-3xl items-start gap-2.5 text-xs leading-relaxed text-charcoal-500 dark:text-white/45">
                <svg
                    class="mt-0.5 h-4 w-4 shrink-0 text-gold-600 dark:text-gold-400"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <rect
                        x="5"
                        y="10"
                        width="14"
                        height="10"
                        rx="2"
                        stroke="currentColor"
                        stroke-width="1.8"
                    />
                    <path
                        d="M8 10V7a4 4 0 018 0v3"
                        stroke="currentColor"
                        stroke-width="1.8"
                    />
                </svg>
                <span>{{ t('transparency.register.privacy') }}</span>
            </p>
        </div>
    </section>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import useDateFormatter from '@/composables/useDateFormatter';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';
import ReceiptEdge from '@/Components/Transparency/ReceiptEdge.vue';

defineProps({
    gifts: { type: Array, default: () => [] },
});

const { t } = useI18n();
const { el, inView } = useInView(0.1);
const { formatDate } = useDateFormatter();

const STAGGER = [
    'delay-0', 'delay-[50ms]', 'delay-[100ms]', 'delay-[150ms]',
    'delay-[200ms]', 'delay-[250ms]', 'delay-[300ms]', 'delay-[350ms]',
    'delay-[400ms]', 'delay-[450ms]', 'delay-[500ms]', 'delay-[550ms]',
];

const formatNumber = (value) => Number(value ?? 0).toLocaleString('en-US');
</script>
