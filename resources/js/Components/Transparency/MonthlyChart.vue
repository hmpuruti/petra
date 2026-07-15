<template>
    <section class="relative overflow-hidden">
        <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.monthly.eyebrow')"
                :title="t('transparency.monthly.title')"
                :body="t('transparency.monthly.body')"
            />

            <div
                ref="el"
                class="mt-12 rounded-3xl border border-neutral-150 bg-white p-6 shadow-card dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none sm:p-8"
            >
                <div
                    class="flex h-56 items-end gap-2 border-b border-neutral-150 pb-px dark:border-white/10 sm:gap-3"
                    role="img"
                    :aria-label="t('transparency.monthly.title')"
                >
                    <div
                        v-for="(month, index) in monthly"
                        :key="`${month.year}-${month.label}`"
                        class="group relative flex h-full flex-1 flex-col justify-end"
                    >
                        <span
                            class="pointer-events-none absolute -top-1 left-1/2 z-10 -translate-x-1/2 -translate-y-full whitespace-nowrap rounded-lg bg-neutral-900 px-2.5 py-1.5 text-xs font-medium tabular-nums text-white opacity-0 shadow-overlay transition duration-200 group-hover:opacity-100 dark:border dark:border-white/10 dark:bg-night-900"
                        >
                            {{ formatCurrency(month.total, currency) }}
                        </span>
                        <div
                            class="w-full origin-bottom rounded-t-md transition-all duration-1000 ease-expo"
                            :class="[
                                month.total > 0
                                    ? 'bg-gradient-to-t from-orange-600 to-amber-400 group-hover:shadow-glow-sm'
                                    : 'bg-neutral-100 dark:bg-white/10',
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
                        class="min-w-0 flex-1 text-center text-[9px] font-medium uppercase tracking-normal text-neutral-400 dark:text-white/40 sm:text-[11px] sm:tracking-wider"
                    >
                        {{ month.label }}
                    </span>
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
