<template>
    <section
        id="give"
        class="relative scroll-mt-28 overflow-hidden"
    >
        <div
            class="pointer-events-none absolute -right-24 top-10 h-64 w-64 rounded-full border-[20px] border-gold-500/10"
            aria-hidden="true"
        />
        <div class="relative mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.give.eyebrow')"
                :title="t('transparency.give.title')"
                :body="t('transparency.give.body')"
            />

            <div
                ref="el"
                class="mt-12 grid gap-5 lg:grid-cols-3"
            >
                <div
                    class="rounded-2xl border-2 border-charcoal-100 bg-white p-7 transition-all duration-500 ease-expo hover:border-charcoal-950 dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-white/30"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <h3 class="inline-block bg-charcoal-950 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.2em] text-gold-400 dark:bg-white/10">
                        {{ t('transparency.give.mpesa_title') }}
                    </h3>
                    <div class="mt-5 flex items-center gap-3">
                        <p class="mr-auto shrink-0 whitespace-nowrap text-xl font-extrabold leading-none tabular-nums tracking-tight text-charcoal-950 dark:text-white sm:text-2xl lg:text-xl xl:text-2xl">
                            {{ giving.mpesa_number }}
                        </p>
                        <CopyButton :value="giving.mpesa_number" />
                    </div>
                    <p class="mt-3.5 text-sm font-semibold leading-relaxed text-charcoal-700 dark:text-white/60">
                        {{ giving.mpesa_name }}
                    </p>
                    <p class="mt-5 border-t-2 border-charcoal-100 pt-4 text-xs leading-relaxed text-charcoal-500 dark:border-white/10 dark:text-white/45">
                        {{ t('transparency.give.mpesa_hint') }}
                    </p>
                </div>

                <div
                    class="rounded-2xl border-2 border-charcoal-100 bg-white p-7 transition-all delay-100 duration-500 ease-expo hover:border-charcoal-950 dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-white/30"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <h3 class="inline-block bg-charcoal-950 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.2em] text-gold-400 dark:bg-white/10">
                        {{ t('transparency.give.bank_title') }} ({{ giving.bank_name }})
                    </h3>
                    <div class="mt-5 flex items-center gap-3">
                        <p class="mr-auto shrink-0 whitespace-nowrap text-xl font-extrabold leading-none tabular-nums tracking-tight text-charcoal-950 dark:text-white sm:text-2xl lg:text-xl xl:text-2xl">
                            {{ giving.bank_account }}
                        </p>
                        <CopyButton :value="giving.bank_account" />
                    </div>
                    <p class="mt-3.5 text-sm font-semibold leading-relaxed text-charcoal-700 dark:text-white/60">
                        {{ t('transparency.give.account_name') }}: {{ giving.bank_account_name }}
                    </p>
                    <p class="mt-5 border-t-2 border-charcoal-100 pt-4 text-xs leading-relaxed text-charcoal-500 dark:border-white/10 dark:text-white/45">
                        {{ t('transparency.give.bank_hint') }}
                    </p>
                </div>

                <div
                    class="relative flex flex-col overflow-hidden rounded-2xl bg-gold-500 p-7 transition-all delay-200 duration-500 ease-expo"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <PetalMark class="absolute -right-3 -top-2 h-14 w-24 rotate-12 text-charcoal-950/15" />
                    <h3 class="inline-block self-start bg-charcoal-950 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-[0.2em] text-gold-400">
                        {{ t('transparency.give.phone_title') }}
                    </h3>
                    <p class="mt-4 flex-1 text-sm font-medium leading-relaxed text-charcoal-800">
                        {{ t('transparency.give.phone_hint') }}
                    </p>
                    <a
                        :href="giving.give_url"
                        class="mt-6 rounded-full bg-charcoal-950 px-6 py-3.5 text-center text-sm font-extrabold uppercase tracking-wide text-white transition duration-300 ease-expo hover:scale-[1.03] hover:bg-white hover:text-charcoal-950 active:scale-[0.98]"
                    >
                        {{ t('transparency.give.phone_cta') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';
import CopyButton from '@/Components/Transparency/CopyButton.vue';
import PetalMark from '@/Components/Transparency/PetalMark.vue';

defineProps({
    giving: { type: Object, required: true },
});

const { t } = useI18n();
const { el, inView } = useInView();
</script>
