<template>
    <section class="relative overflow-hidden bg-charcoal-50 dark:bg-white/[0.02]">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.monthly.eyebrow')"
                :title="t('transparency.monthly.title')"
                :body="t('transparency.monthly.body')"
            />

            <div
                ref="el"
                class="relative mt-12"
            >
                <span
                    class="absolute -bottom-2.5 left-10 h-5 w-1/2 -skew-x-12 bg-gold-500"
                    aria-hidden="true"
                />
                <div class="relative rounded-2xl border-2 border-charcoal-950 bg-white p-6 dark:border-white/15 dark:bg-night-900 sm:p-8">
                    <div
                        class="flex h-56 items-end gap-2 border-b-2 border-charcoal-950 pb-px dark:border-white/20 sm:gap-3"
                        role="img"
                        :aria-label="t('transparency.monthly.title')"
                    >
                        <div
                            v-for="(month, index) in monthly"
                            :key="`${month.year}-${month.label}`"
                            class="group relative flex h-full flex-1 flex-col justify-end"
                        >
                            <span
                                class="pointer-events-none absolute -top-1 left-1/2 z-10 -translate-x-1/2 -translate-y-full whitespace-nowrap bg-charcoal-950 px-2.5 py-1.5 text-xs font-bold tabular-nums text-gold-400 opacity-0 shadow-overlay transition duration-200 group-hover:opacity-100"
                            >
                                {{ formatCurrency(month.total, currency) }}
                            </span>
                            <div
                                class="w-full origin-bottom rounded-t-sm transition-all duration-1000 ease-expo"
                                :class="[
                                    month.total > 0
                                        ? 'bg-gold-500 group-hover:bg-charcoal-950 dark:group-hover:bg-white'
                                        : 'bg-charcoal-100 dark:bg-white/10',
                                    inView ? 'scale-y-100' : 'scale-y-0',
                                    STAGGER[index],
                                ]"
                                :style="{ height: barHeight(month.total) }"
                            />
                        </div>
                    </div>
                    <div class="mt-3 flex gap-0.5 sm:gap-3">
                        <span
                            v-for="month in monthly"
                            :key="`label-${month.year}-${month.label}`"
                            class="min-w-0 flex-1 text-center text-[9px] font-bold uppercase tracking-normal text-charcoal-400 dark:text-white/40 sm:text-[11px] sm:tracking-wider"
                        >
                            {{ month.label }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';

const props = defineProps({
    monthly: { type: Array, default: () => [] },
    currency: { type: String, default: 'TZS' },
});

const { t } = useI18n();
const { formatCurrency } = useCurrencyFormatter();
const { el, inView } = useInView(0.3);

const STAGGER = [
    'delay-0', 'delay-[60ms]', 'delay-[120ms]', 'delay-[180ms]',
    'delay-[240ms]', 'delay-[300ms]', 'delay-[360ms]', 'delay-[420ms]',
    'delay-[480ms]', 'delay-[540ms]', 'delay-[600ms]', 'delay-[660ms]',
];

const max = computed(() => Math.max(...props.monthly.map((m) => m.total), 1));

const barHeight = (total) => {
    if (total <= 0) return '4px';
    return `${Math.max(5, Math.round((total / max.value) * 100))}%`;
};
</script>
