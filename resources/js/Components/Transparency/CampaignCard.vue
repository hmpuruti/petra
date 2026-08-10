<template>
    <article
        ref="el"
        class="group relative flex flex-col rounded-2xl border-2 border-charcoal-100 bg-white p-6 transition-all duration-500 ease-expo hover:-translate-y-1.5 hover:border-charcoal-950 dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-gold-500/60"
        :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
    >
        <span
            class="absolute -bottom-2 left-5 h-3.5 w-2/5 origin-left -skew-x-12 scale-x-0 bg-gold-500 transition-transform duration-300 ease-expo group-hover:scale-x-100"
            aria-hidden="true"
        />
        <div class="flex items-start justify-between gap-3">
            <span
                class="inline-flex shrink-0 items-center gap-1.5 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.14em]"
                :class="campaign.is_active
                    ? 'bg-gold-500 text-charcoal-950'
                    : 'bg-charcoal-100 text-charcoal-600 dark:bg-white/10 dark:text-white/60'"
            >
                <span
                    v-if="campaign.is_active"
                    class="h-1.5 w-1.5 rounded-full bg-charcoal-950"
                />
                {{ campaign.status }}
            </span>
        </div>

        <h3 class="mt-4 text-lg font-extrabold leading-snug tracking-tight text-charcoal-950 dark:text-white">
            {{ campaign.title }}
        </h3>

        <p
            v-if="campaign.description"
            class="mt-3 line-clamp-3 text-sm leading-relaxed text-charcoal-600 dark:text-white/55"
        >
            {{ campaign.description }}
        </p>

        <div class="mt-auto pt-7">
            <div class="flex items-baseline justify-between text-xs">
                <span class="font-extrabold text-charcoal-950 dark:text-gold-400">
                    {{ t('transparency.campaigns.funded', { percent: campaign.percent }) }}
                </span>
                <span class="tabular-nums text-charcoal-500 dark:text-white/45">{{ targetLabel }}</span>
            </div>
            <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-charcoal-100 dark:bg-white/10">
                <div
                    class="h-full rounded-full bg-gold-500 transition-[width] duration-[1200ms] ease-expo"
                    :style="{ width: inView ? `${campaign.percent}%` : '0%' }"
                />
            </div>
            <p class="mt-2.5 text-sm font-extrabold tabular-nums text-charcoal-950 dark:text-white">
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
