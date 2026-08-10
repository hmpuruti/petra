<template>
    <section class="relative overflow-hidden">
        <div class="relative mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.life.eyebrow')"
                :title="t('transparency.life.title')"
                :body="t('transparency.life.body')"
            />

            <div
                ref="el"
                class="mt-12 grid grid-cols-1 gap-5 sm:grid-cols-3"
            >
                <figure
                    class="group relative overflow-hidden rounded-2xl transition-all duration-700 ease-expo sm:col-span-2 sm:row-span-2"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <img
                        src="/images/landing/launch-event.jpg"
                        :alt="t('transparency.life.captions.launch')"
                        width="1400"
                        height="932"
                        loading="lazy"
                        class="h-full w-full object-cover transition-transform duration-700 ease-expo group-hover:scale-[1.04]"
                    />
                    <figcaption class="absolute bottom-0 left-0 max-w-[85%] bg-charcoal-950/85 px-4 py-2.5 text-xs font-semibold text-white">
                        <span
                            class="mr-2 inline-block h-2 w-2 bg-gold-500"
                            aria-hidden="true"
                        />
                        {{ t('transparency.life.captions.launch') }}
                    </figcaption>
                </figure>

                <figure
                    class="group relative overflow-hidden rounded-2xl transition-all delay-100 duration-700 ease-expo"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <img
                        src="/images/landing/gardens.jpg"
                        :alt="t('transparency.life.captions.gardens')"
                        width="1200"
                        height="675"
                        loading="lazy"
                        class="h-full min-h-44 w-full object-cover transition-transform duration-700 ease-expo group-hover:scale-[1.04]"
                    />
                </figure>

                <figure
                    class="group relative overflow-hidden rounded-2xl transition-all delay-200 duration-700 ease-expo"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <img
                        src="/images/landing/recreation-pool.jpg"
                        :alt="t('transparency.life.captions.recreation')"
                        width="1200"
                        height="675"
                        loading="lazy"
                        class="h-full min-h-44 w-full object-cover transition-transform duration-700 ease-expo group-hover:scale-[1.04]"
                    />
                </figure>

                <div
                    class="relative flex flex-col justify-center overflow-hidden rounded-2xl bg-gold-500 p-7 transition-all delay-100 duration-700 ease-expo"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <PetalMark class="absolute -right-4 -top-3 h-16 w-28 rotate-12 text-charcoal-950/15" />
                    <p class="text-2xl font-black uppercase italic leading-tight tracking-tight text-charcoal-950">
                        {{ t('transparency.life.tagline') }}
                    </p>
                    <p class="mt-2.5 text-sm font-medium leading-relaxed text-charcoal-800">
                        {{ t('transparency.life.tagline_sub') }}
                    </p>
                </div>

                <figure
                    class="group relative overflow-hidden rounded-2xl transition-all delay-200 duration-700 ease-expo sm:col-span-2"
                    :class="inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0'"
                >
                    <img
                        src="/images/landing/campus-walkway.jpg"
                        :alt="t('transparency.life.captions.campus')"
                        width="1600"
                        height="450"
                        loading="lazy"
                        class="h-40 w-full object-cover transition-transform duration-700 ease-expo group-hover:scale-[1.04] sm:h-full sm:min-h-44"
                    />
                    <figcaption class="absolute bottom-0 left-0 max-w-[85%] bg-charcoal-950/85 px-4 py-2.5 text-xs font-semibold text-white">
                        <span
                            class="mr-2 inline-block h-2 w-2 bg-gold-500"
                            aria-hidden="true"
                        />
                        {{ t('transparency.life.captions.campus') }}
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';
import PetalMark from '@/Components/Transparency/PetalMark.vue';

const { t } = useI18n();
const { el, inView } = useInView(0.1);
</script>
