<template>
    <article
        ref="el"
        class="group flex flex-col rounded-3xl border border-neutral-150 bg-white p-6 shadow-card transition-all duration-500 ease-expo hover:-translate-y-1.5 hover:border-orange-300 hover:shadow-raised dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none dark:hover:border-orange-500/30 dark:hover:shadow-glow-sm"
        :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
    >
        <div class="flex items-start justify-between gap-3">
            <h3 class="text-lg font-semibold tracking-tight text-neutral-900 dark:text-white">
                {{ campaign.title }}
            </h3>
            <span
                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium"
                :class="campaign.is_active
                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-300'
                    : 'border-neutral-200 bg-neutral-50 text-neutral-600 dark:border-white/10 dark:bg-white/5 dark:text-white/60'"
            >
                <span
                    v-if="campaign.is_active"
                    class="h-1.5 w-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400"
                />
                {{ campaign.status }}
            </span>
        </div>

        <p
            v-if="campaign.description"
            class="mt-3 line-clamp-3 text-sm leading-relaxed text-neutral-600 dark:text-white/55"
        >
            {{ campaign.description }}
        </p>

        <div class="mt-auto pt-7">
            <div class="flex items-baseline justify-between text-xs text-neutral-500 dark:text-white/45">
                <span class="font-semibold text-orange-600 dark:text-orange-300">
                    {{ t('transparency.campaigns.funded', { percent: campaign.percent }) }}
                </span>
                <span class="tabular-nums">{{ targetLabel }}</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-neutral-100 dark:bg-white/10">
                <div
                    class="h-full rounded-full bg-gradient-to-r from-orange-600 to-amber-400 transition-[width] duration-[1200ms] ease-expo"
                    :style="{ width: inView ? `${campaign.percent}%` : '0%' }"
                />
            </div>
            <p class="mt-2.5 text-sm font-semibold tabular-nums text-neutral-900 dark:text-white">
                {{ t('transparency.campaigns.raised', { amount: formatCurrency(campaign.total_received, currency) }) }}
            </p>
        </div>
    </article>
</template>

<script setup>
import { computed } from 'vue';
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';

const props = defineProps({
    campaign: { type: Object, required: true },
    currency: { type: String, default: 'TZS' },
});

const { t } = useI18n();
const { el, inView } = useInView();
const { formatCurrency } = useCurrencyFormatter();

const targetLabel = computed(() => (props.campaign.target_amount > 0
    ? t('transparency.campaigns.target', { amount: formatCurrency(props.campaign.target_amount, props.currency) })
    : t('transparency.campaigns.no_target')));
</script>
