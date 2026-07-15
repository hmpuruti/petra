<template>
    <section
        id="give"
        class="relative scroll-mt-20 overflow-hidden"
    >
        <div
            class="pointer-events-none absolute inset-x-0 bottom-0 h-[26rem] bg-[radial-gradient(46rem_22rem_at_50%_100%,rgb(249_115_22/0.07),transparent_70%)] dark:bg-[radial-gradient(46rem_22rem_at_50%_100%,rgb(249_115_22/0.13),transparent_70%)]"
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
                    class="rounded-3xl border border-neutral-150 bg-white p-7 shadow-card transition-all duration-500 ease-expo hover:shadow-raised dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none dark:hover:border-white/25"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <h3 class="text-xs font-semibold uppercase tracking-[0.22em] text-neutral-400 dark:text-white/50">
                        {{ t('transparency.give.mpesa_title') }}
                    </h3>
                    <div class="mt-4 flex items-center gap-3">
                        <p class="mr-auto shrink-0 whitespace-nowrap text-xl font-semibold leading-none tabular-nums tracking-tight text-neutral-900 dark:text-white sm:text-2xl lg:text-xl xl:text-2xl">
                            {{ giving.mpesa_number }}
                        </p>
                        <CopyButton :value="giving.mpesa_number" />
                    </div>
                    <p class="mt-3.5 text-sm leading-relaxed text-neutral-600 dark:text-white/60">
                        {{ giving.mpesa_name }}
                    </p>
                    <p class="mt-5 border-t border-neutral-100 pt-4 text-xs leading-relaxed text-neutral-500 dark:border-white/10 dark:text-white/45">
                        {{ t('transparency.give.mpesa_hint') }}
                    </p>
                </div>

                <div
                    class="rounded-3xl border border-neutral-150 bg-white p-7 shadow-card transition-all delay-100 duration-500 ease-expo hover:shadow-raised dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none dark:hover:border-white/25"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <h3 class="text-xs font-semibold uppercase tracking-[0.22em] text-neutral-400 dark:text-white/50">
                        {{ t('transparency.give.bank_title') }} ({{ giving.bank_name }})
                    </h3>
                    <div class="mt-4 flex items-center gap-3">
                        <p class="mr-auto shrink-0 whitespace-nowrap text-xl font-semibold leading-none tabular-nums tracking-tight text-neutral-900 dark:text-white sm:text-2xl lg:text-xl xl:text-2xl">
                            {{ giving.bank_account }}
                        </p>
                        <CopyButton :value="giving.bank_account" />
                    </div>
                    <p class="mt-3.5 text-sm leading-relaxed text-neutral-600 dark:text-white/60">
                        {{ t('transparency.give.account_name') }}: {{ giving.bank_account_name }}
                    </p>
                    <p class="mt-5 border-t border-neutral-100 pt-4 text-xs leading-relaxed text-neutral-500 dark:border-white/10 dark:text-white/45">
                        {{ t('transparency.give.bank_hint') }}
                    </p>
                </div>

                <div
                    class="flex flex-col rounded-3xl border border-orange-200 bg-gradient-to-b from-orange-50 to-transparent p-7 transition-all delay-200 duration-500 ease-expo dark:border-orange-500/25 dark:from-orange-500/15"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <h3 class="text-xs font-semibold uppercase tracking-[0.22em] text-orange-700 dark:text-orange-300/90">
                        {{ t('transparency.give.phone_title') }}
                    </h3>
                    <p class="mt-4 flex-1 text-sm leading-relaxed text-neutral-700 dark:text-white/70">
                        {{ t('transparency.give.phone_hint') }}
                    </p>
                    <a
                        :href="giving.give_url"
                        class="mt-6 rounded-full bg-orange-500 px-6 py-3 text-center text-sm font-semibold text-white shadow-glow transition duration-300 ease-expo hover:scale-[1.03] hover:bg-orange-400 active:scale-[0.98]"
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

defineProps({
    giving: { type: Object, required: true },
});

const { t } = useI18n();
const { el, inView } = useInView();
</script>
