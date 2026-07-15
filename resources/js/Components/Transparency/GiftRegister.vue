<template>
    <section
        id="ledger"
        class="scroll-mt-20"
    >
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.register.eyebrow')"
                :title="t('transparency.register.title')"
                :body="t('transparency.register.body')"
            />

            <div
                v-if="gifts.length"
                class="mt-8 flex flex-wrap items-center gap-2 text-xs font-medium text-neutral-500 dark:text-white/45"
            >
                <span class="inline-flex items-center gap-1.5 rounded-full border border-neutral-200 bg-neutral-50 px-3 py-1.5 dark:border-white/10 dark:bg-white/5">
                    <svg class="h-3.5 w-3.5 text-orange-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M7 3v3m10-3v3M4 9h16M5 5h14a1 1 0 011 1v14H4V6a1 1 0 011-1z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    {{ t('transparency.register.period') }}
                </span>
                <span>{{ t('transparency.register.count', { count: gifts.length }) }}</span>
            </div>

            <div
                v-if="gifts.length"
                ref="el"
                class="mt-4 overflow-hidden rounded-3xl border border-neutral-150 bg-white shadow-card dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none"
            >
                <div class="max-h-[38rem] overflow-auto">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 z-10 bg-white dark:bg-night-950">
                            <tr class="border-b border-neutral-200 text-left text-[11px] font-semibold uppercase tracking-[0.16em] text-neutral-400 dark:border-white/10 dark:text-white/40">
                                <th class="px-6 py-4 font-semibold">{{ t('transparency.register.columns.date') }}</th>
                                <th class="px-6 py-4 font-semibold">{{ t('transparency.register.columns.donor') }}</th>
                                <th class="hidden px-6 py-4 font-semibold sm:table-cell">{{ t('transparency.register.columns.channel') }}</th>
                                <th class="hidden px-6 py-4 font-semibold md:table-cell">{{ t('transparency.register.columns.allocation') }}</th>
                                <th class="px-6 py-4 text-right font-semibold">{{ t('transparency.register.columns.amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(gift, index) in gifts"
                                :key="index"
                                class="border-b border-neutral-100 transition-all duration-500 ease-expo last:border-0 hover:bg-neutral-25 dark:border-white/5 dark:hover:bg-white/[0.04]"
                                :class="[
                                    inView ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0',
                                    STAGGER[Math.min(index, STAGGER.length - 1)],
                                ]"
                            >
                                <td class="whitespace-nowrap px-6 py-4 text-xs tabular-nums text-neutral-400 dark:text-white/45">
                                    {{ formatDate(gift.date) }}
                                </td>
                                <td class="px-6 py-4 font-medium text-neutral-800 dark:text-white/90">
                                    {{ gift.donor }}
                                </td>
                                <td class="hidden px-6 py-4 sm:table-cell">
                                    <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-50 px-2.5 py-1 text-xs font-medium text-neutral-600 dark:border-white/10 dark:bg-white/5 dark:text-white/70">
                                        {{ gift.channel }}
                                    </span>
                                </td>
                                <td class="hidden px-6 py-4 text-neutral-600 dark:text-white/55 md:table-cell">
                                    {{ gift.allocation || '-' }}
                                </td>
                                <td class="cell-money px-6 py-4 font-semibold text-orange-600 dark:text-orange-300">
                                    {{ formatNumber(gift.amount) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <p
                v-else
                class="mt-12 rounded-3xl border border-dashed border-neutral-200 px-6 py-12 text-center text-sm text-neutral-500 dark:border-white/15 dark:text-white/50"
            >
                {{ t('transparency.register.empty') }}
            </p>

            <p class="mt-6 flex max-w-3xl items-start gap-2.5 text-xs leading-relaxed text-neutral-500 dark:text-white/45">
                <svg
                    class="mt-0.5 h-4 w-4 shrink-0 text-orange-500 dark:text-orange-400"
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
