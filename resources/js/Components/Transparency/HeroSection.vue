<template>
    <section
        id="top"
        class="relative overflow-hidden bg-charcoal-50 pt-[6.25rem] dark:bg-night-950"
    >
        <div
            class="pointer-events-none absolute -right-28 -top-20 h-96 w-96 rounded-full border-[26px] border-gold-500/15 dark:border-gold-500/10"
            aria-hidden="true"
        />
        <div
            class="pointer-events-none absolute -bottom-32 -left-32 h-72 w-72 rounded-full bg-gold-500/10"
            aria-hidden="true"
        />

        <div class="relative mx-auto grid max-w-6xl gap-14 px-4 pb-20 pt-14 sm:px-6 sm:pt-20 lg:grid-cols-[1.15fr,1fr] lg:items-center lg:pb-28">
            <div
                class="transition-all duration-1000 ease-expo"
                :class="mounted ? 'translate-y-0 opacity-100' : 'translate-y-10 opacity-0'"
            >
                <PetalMark class="h-8 w-12 text-gold-500" />

                <p class="mt-5 inline-flex items-center gap-2 rounded-full border-2 border-charcoal-950 bg-white px-3.5 py-1.5 text-[10px] font-extrabold uppercase tracking-[0.2em] text-charcoal-900 dark:border-white/20 dark:bg-white/5 dark:text-white/80">
                    <span
                        class="h-2 w-2 rounded-full bg-gold-500"
                        aria-hidden="true"
                    />
                    {{ t('transparency.hero.badge') }}
                </p>

                <h1 class="mt-6 text-5xl font-black leading-[1.04] tracking-tight text-charcoal-950 dark:text-white sm:text-6xl lg:text-7xl">
                    {{ t('transparency.hero.title_pre') }}<span class="text-gold-500">.</span>
                    <span class="mt-3 block">
                        <span class="inline-block -skew-x-6 bg-gold-500 px-4 py-1">
                            <span class="inline-block skew-x-6 text-charcoal-950">{{ t('transparency.hero.title_highlight') }}</span>
                        </span>
                    </span>
                </h1>

                <p class="mt-7 max-w-xl text-lg leading-relaxed text-charcoal-600 dark:text-white/60">
                    {{ t('transparency.hero.body') }}
                </p>

                <div class="mt-9 flex flex-wrap items-center gap-4">
                    <a
                        :href="giveUrl"
                        class="group inline-flex items-center gap-2 rounded-full bg-charcoal-950 px-7 py-3.5 text-sm font-extrabold uppercase tracking-wide text-white transition duration-300 ease-expo hover:scale-[1.03] hover:bg-gold-500 hover:text-charcoal-950 active:scale-[0.98] dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                    >
                        {{ t('transparency.hero.give') }}
                        <span
                            class="inline-block transition-transform duration-300 ease-expo group-hover:translate-x-1"
                            aria-hidden="true"
                        >&rarr;</span>
                    </a>
                    <a
                        href="#ledger"
                        class="rounded-full border-2 border-charcoal-950 px-7 py-3 text-sm font-extrabold uppercase tracking-wide text-charcoal-950 transition duration-200 hover:bg-charcoal-950 hover:text-white dark:border-white/25 dark:text-white/85 dark:hover:border-white dark:hover:bg-white dark:hover:text-charcoal-950"
                    >
                        {{ t('transparency.hero.read_ledger') }}
                    </a>
                </div>
            </div>

            <div
                class="relative transition-all delay-200 duration-1000 ease-expo"
                :class="mounted ? 'translate-y-0 opacity-100' : 'translate-y-10 opacity-0'"
            >
                <div class="overflow-hidden rounded-t-2xl bg-white shadow-overlay dark:bg-night-900">
                    <div class="relative overflow-hidden bg-charcoal-950 px-6 py-6 sm:px-7">
                        <PetalMark class="absolute -right-2 -top-2 h-12 w-20 rotate-12 text-gold-500/25" />
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-gold-400">
                            {{ t('transparency.stats.year_total') }}
                        </p>
                        <p class="mt-2.5 text-4xl font-black tabular-nums tracking-tight text-white sm:text-[2.75rem]">
                            {{ formatCurrency(animatedTotal, currency) }}
                        </p>
                    </div>

                    <div class="px-6 pb-5 pt-6 sm:px-7">
                        <div class="flex items-center justify-between">
                            <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-charcoal-400 dark:text-white/50">
                                {{ t('transparency.hero.ticker_title') }}
                            </p>
                            <span
                                class="h-1 w-10 -skew-x-12 bg-gold-500"
                                aria-hidden="true"
                            />
                        </div>

                        <div
                            v-if="entries.length"
                            class="relative mt-3 h-56 overflow-hidden [mask-image:linear-gradient(to_bottom,transparent,black_12%,black_88%,transparent)]"
                        >
                            <ul class="motion-safe:animate-ticker hover:[animation-play-state:paused]">
                                <li
                                    v-for="(gift, index) in looped"
                                    :key="index"
                                    class="flex items-center gap-3 border-b border-charcoal-100 py-3 dark:border-white/5"
                                >
                                    <span class="flex w-10 shrink-0 flex-col overflow-hidden rounded-lg text-center">
                                        <span class="bg-gold-500 py-1 text-sm font-extrabold leading-none text-charcoal-950">
                                            {{ giftDay(gift.date) }}
                                        </span>
                                        <span class="bg-charcoal-950 py-0.5 text-[9px] font-bold uppercase tracking-wider text-white dark:bg-charcoal-800">
                                            {{ giftMonth(gift.date) }}
                                        </span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-charcoal-800 dark:text-white/90">{{ gift.donor }}</span>
                                        <span class="block text-xs text-charcoal-400 dark:text-white/45">{{ gift.channel }}</span>
                                    </span>
                                    <span class="shrink-0 text-sm font-extrabold tabular-nums text-charcoal-950 dark:text-gold-400">
                                        <span class="text-gold-600 dark:text-gold-400">+</span>{{ formatNumber(gift.amount) }}
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <p class="mt-4 flex items-start gap-2 border-t border-dashed border-charcoal-200 pt-4 text-xs leading-relaxed text-charcoal-400 dark:border-white/15 dark:text-white/40">
                            <svg
                                class="mt-0.5 h-3.5 w-3.5 shrink-0 text-gold-600 dark:text-gold-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                aria-hidden="true"
                            >
                                <path
                                    d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>
                            <span>{{ updatedLabel }}</span>
                        </p>
                    </div>
                </div>
                <ReceiptEdge class="block h-2.5 w-full text-white dark:text-night-900" />
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from '@/composables/useI18n';
import { useCountUp } from '@/composables/useCountUp';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';
import PetalMark from '@/Components/Transparency/PetalMark.vue';
import ReceiptEdge from '@/Components/Transparency/ReceiptEdge.vue';

const props = defineProps({
    yearTotal: { type: Number, default: 0 },
    gifts: { type: Array, default: () => [] },
    currency: { type: String, default: 'TZS' },
    giveUrl: { type: String, required: true },
    generatedAt: { type: String, default: '' },
});

const { t } = useI18n();
const { formatCurrency } = useCurrencyFormatter();

const mounted = ref(false);
onMounted(() => requestAnimationFrame(() => {
    mounted.value = true;
}));

const animatedTotal = useCountUp(props.yearTotal, mounted, 2000);

const entries = computed(() => props.gifts.slice(0, 6));
// The ticker loops by translating -50%, so the list renders twice.
const looped = computed(() => [...entries.value, ...entries.value]);

const updatedLabel = computed(() => {
    if (!props.generatedAt) return t('transparency.hero.updated');

    const date = new Date(props.generatedAt);
    if (Number.isNaN(date.getTime())) return t('transparency.hero.updated');

    return t('transparency.hero.updated_at', {
        date: date.toLocaleString('en-TZ', {
            day: 'numeric',
            month: 'short',
            hour: 'numeric',
            minute: '2-digit',
        }),
    });
});

const formatNumber = (value) => Number(value ?? 0).toLocaleString('en-US');

const giftDay = (date) => {
    if (!date) return '';
    return new Date(date).toLocaleDateString('en-US', { day: '2-digit' });
};

const giftMonth = (date) => {
    if (!date) return '';
    return new Date(date).toLocaleDateString('en-US', { month: 'short' });
};
</script>
