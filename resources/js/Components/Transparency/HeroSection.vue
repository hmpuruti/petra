<template>
    <section
        id="top"
        class="relative overflow-hidden pt-16"
    >
        <!-- Ambient glows as pure radial gradients: giant blur() layers fail to
             rasterize on weaker GPUs, so the glow is painted, not filtered. -->
        <div
            class="pointer-events-none absolute inset-0 bg-[radial-gradient(38rem_34rem_at_2%_8%,rgb(249_115_22/0.08),transparent_60%),radial-gradient(44rem_40rem_at_98%_95%,rgb(99_102_241/0.08),transparent_60%)] dark:bg-[radial-gradient(38rem_34rem_at_2%_8%,rgb(249_115_22/0.16),transparent_60%),radial-gradient(44rem_40rem_at_98%_95%,rgb(99_102_241/0.2),transparent_60%),radial-gradient(ellipse_at_top,rgb(255_255_255/0.05),transparent_55%)]"
            aria-hidden="true"
        />

        <div class="relative mx-auto grid max-w-6xl gap-14 px-4 pb-20 pt-16 sm:px-6 sm:pt-24 lg:grid-cols-[1.15fr,1fr] lg:items-center lg:pb-28">
            <div
                class="transition-all duration-1000 ease-expo"
                :class="mounted ? 'translate-y-0 opacity-100' : 'translate-y-10 opacity-0'"
            >

                <h1 class="mt-5 text-4xl font-semibold leading-[1.08] tracking-tight text-neutral-900 dark:text-white sm:text-6xl">
                    {{ t('transparency.hero.title_pre') }}
                    <br />
                    <span class="bg-gradient-to-r from-orange-600 via-amber-500 to-orange-500 bg-clip-text text-transparent dark:from-orange-400 dark:via-amber-300 dark:to-orange-400">
                        {{ t('transparency.hero.title_highlight') }}</span>.
                </h1>

                <p class="mt-6 max-w-xl text-lg leading-relaxed text-neutral-600 dark:text-white/60">
                    {{ t('transparency.hero.body') }}
                </p>

                <div class="mt-9 flex flex-wrap items-center gap-4">
                    <a
                        :href="giveUrl"
                        class="group rounded-full bg-orange-500 px-7 py-3 text-sm font-semibold text-white shadow-glow transition duration-300 ease-expo hover:scale-[1.03] hover:bg-orange-400 active:scale-[0.98]"
                    >
                        {{ t('transparency.hero.give') }}
                        <span
                            class="ml-1 inline-block transition-transform duration-300 ease-expo group-hover:translate-x-1"
                            aria-hidden="true"
                        >&rarr;</span>
                    </a>
                    <a
                        href="#ledger"
                        class="rounded-full border border-neutral-300 px-7 py-3 text-sm font-semibold text-neutral-700 transition duration-200 hover:border-neutral-400 hover:text-neutral-900 dark:border-white/15 dark:text-white/80 dark:hover:border-white/35 dark:hover:text-white"
                    >
                        {{ t('transparency.hero.read_ledger') }}
                    </a>
                </div>
            </div>

            <div
                class="relative transition-all delay-200 duration-1000 ease-expo"
                :class="mounted ? 'translate-y-0 opacity-100' : 'translate-y-10 opacity-0'"
            >
                <div class="rounded-3xl border border-neutral-150 bg-white p-6 shadow-overlay dark:border-white/10 dark:bg-night-900/70 sm:p-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.22em] text-neutral-400 dark:text-white/50">
                        {{ t('transparency.stats.year_total') }}
                    </p>
                    <p class="mt-3 text-4xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white sm:text-[2.75rem]">
                        {{ formatCurrency(animatedTotal, currency) }}
                    </p>

                    <div class="mt-7 flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-neutral-400 dark:text-white/50">
                            {{ t('transparency.hero.ticker_title') }}
                        </p>
                        <span class="h-px flex-1 translate-x-3 bg-gradient-to-r from-neutral-200 to-transparent dark:from-white/15" />
                    </div>

                    <div
                        v-if="entries.length"
                        class="relative mt-3 h-56 overflow-hidden [mask-image:linear-gradient(to_bottom,transparent,black_12%,black_88%,transparent)]"
                    >
                        <ul class="motion-safe:animate-ticker hover:[animation-play-state:paused]">
                            <li
                                v-for="(gift, index) in looped"
                                :key="index"
                                class="flex items-center gap-3 border-b border-neutral-100 py-3 dark:border-white/5"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-orange-100 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300">
                                    <svg
                                        class="h-4 w-4"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 6.6 5.5 5.5 0 0121.5 12c-2.5 4.5-9.5 9-9.5 9z"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium text-neutral-800 dark:text-white/90">{{ gift.donor }}</span>
                                    <span class="block text-xs text-neutral-400 dark:text-white/45">{{ gift.channel }}, {{ shortDate(gift.date) }}</span>
                                </span>
                                <span class="shrink-0 text-sm font-semibold tabular-nums text-orange-600 dark:text-orange-300">
                                    +{{ formatNumber(gift.amount) }}
                                </span>
                            </li>
                        </ul>
                    </div>

                    <p class="mt-4 flex items-start gap-2 text-xs leading-relaxed text-neutral-400 dark:text-white/40">
                        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M20 11a8 8 0 10-2.3 5.7M20 5v6h-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span>{{ updatedLabel }}</span>
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useI18n } from '@/composables/useI18n';
import { useCountUp } from '@/composables/useCountUp';
import useCurrencyFormatter from '@/composables/useCurrencyFormatter';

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

const shortDate = (date) => {
    if (!date) return '';
    return new Date(date).toLocaleDateString('en-US', { day: 'numeric', month: 'short' });
};
</script>
