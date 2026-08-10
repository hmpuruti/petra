<template>
    <Head :title="t('transparency.meta_title')" />

    <div :class="{ dark: isDark }">
        <div class="min-h-screen scroll-smooth bg-white text-charcoal-900 antialiased transition-colors duration-300 dark:bg-night-950 dark:text-white dark:[color-scheme:dark]">
            <PublicNav />

            <main>
                <HeroSection
                    :year-total="stats.year_total"
                    :gifts="gifts"
                    :currency="currency"
                    :give-url="giving.give_url"
                    :generated-at="generated_at"
                />

                <StatBand
                    :stats="stats"
                    :currency="currency"
                />

                <LifeGallery />

                <MonthlyChart
                    :monthly="monthly"
                    :currency="currency"
                />

                <section class="mx-auto grid max-w-6xl gap-5 px-4 py-20 sm:px-6 lg:grid-cols-2 [&>*:nth-child(2)]:lg:translate-y-4">
                    <BreakdownBars
                        :title="t('transparency.funds.title')"
                        :body="t('transparency.funds.body')"
                        :items="funds"
                        :currency="currency"
                    />
                    <BreakdownBars
                        :title="t('transparency.channels.title')"
                        :items="channels"
                        :currency="currency"
                    />
                </section>

                <section
                    id="campaigns"
                    class="scroll-mt-28 bg-charcoal-50 dark:bg-white/[0.02]"
                >
                    <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                        <div class="flex items-end justify-between gap-10">
                            <SectionHeader
                                :eyebrow="t('transparency.campaigns.eyebrow')"
                                :title="t('transparency.campaigns.title')"
                                :body="t('transparency.campaigns.body')"
                            />
                            <figure class="hidden shrink-0 lg:block">
                                <span class="relative block">
                                    <span
                                        class="absolute -bottom-2 left-4 h-4 w-2/3 -skew-x-12 bg-gold-500"
                                        aria-hidden="true"
                                    />
                                    <img
                                        src="/images/landing/masterplan-aerial.jpg"
                                        :alt="t('transparency.campaigns.aside_caption')"
                                        width="916"
                                        height="1100"
                                        loading="lazy"
                                        class="relative h-44 w-56 rounded-2xl border-2 border-charcoal-950 object-cover dark:border-white/15"
                                    />
                                </span>
                                <figcaption class="mt-4 w-56 text-xs leading-snug text-charcoal-500 dark:text-white/40">
                                    {{ t('transparency.campaigns.aside_caption') }}
                                </figcaption>
                            </figure>
                        </div>
                        <div
                            v-if="campaigns.length"
                            class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <CampaignCard
                                v-for="campaign in campaigns"
                                :key="campaign.title"
                                :campaign="campaign"
                                :currency="currency"
                            />
                        </div>
                        <p
                            v-else
                            class="mt-12 rounded-2xl border-2 border-dashed border-charcoal-200 px-6 py-12 text-center text-sm text-charcoal-500 dark:border-white/15 dark:text-white/50"
                        >
                            {{ t('transparency.campaigns.empty') }}
                        </p>
                    </div>
                </section>

                <GiftRegister :gifts="gifts" />

                <!-- <TrustGrid /> -->

                <GivePanel :giving="giving" />
            </main>

            <PublicFooter :org="org" />
        </div>
    </div>
</template>

<script setup>
import { Head } from '@inertiajs/vue3';
import { useI18n } from '@/composables/useI18n';
import { useTheme } from '@/composables/useTheme';
import PublicNav from '@/Components/Transparency/PublicNav.vue';
import HeroSection from '@/Components/Transparency/HeroSection.vue';
import StatBand from '@/Components/Transparency/StatBand.vue';
import LifeGallery from '@/Components/Transparency/LifeGallery.vue';
import MonthlyChart from '@/Components/Transparency/MonthlyChart.vue';
import BreakdownBars from '@/Components/Transparency/BreakdownBars.vue';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';
import CampaignCard from '@/Components/Transparency/CampaignCard.vue';
import GiftRegister from '@/Components/Transparency/GiftRegister.vue';
import TrustGrid from '@/Components/Transparency/TrustGrid.vue';
import GivePanel from '@/Components/Transparency/GivePanel.vue';
import PublicFooter from '@/Components/Transparency/PublicFooter.vue';

defineProps({
    stats: { type: Object, required: true },
    monthly: { type: Array, default: () => [] },
    funds: { type: Array, default: () => [] },
    channels: { type: Array, default: () => [] },
    campaigns: { type: Array, default: () => [] },
    gifts: { type: Array, default: () => [] },
    generated_at: { type: String, default: '' },
    currency: { type: String, default: 'TZS' },
    org: { type: Object, required: true },
    giving: { type: Object, required: true },
});

const { t } = useI18n();
const { isDark } = useTheme();
</script>
