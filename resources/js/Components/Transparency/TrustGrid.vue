<template>
    <section class="relative overflow-hidden">
        <div
            class="pointer-events-none absolute inset-x-0 top-0 h-96 bg-[radial-gradient(40rem_18rem_at_50%_0%,rgb(99_102_241/0.06),transparent_70%)] dark:bg-[radial-gradient(40rem_18rem_at_50%_0%,rgb(99_102_241/0.14),transparent_70%)]"
            aria-hidden="true"
        />
        <div class="relative mx-auto max-w-6xl px-4 py-20 sm:px-6">
            <SectionHeader
                :eyebrow="t('transparency.trust.eyebrow')"
                :title="t('transparency.trust.title')"
                :body="t('transparency.trust.body')"
            />

            <div
                ref="el"
                class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4"
            >
                <div
                    v-for="(item, index) in items"
                    :key="item.key"
                    class="group rounded-3xl border border-neutral-150 bg-white p-6 shadow-card transition-all duration-500 ease-expo hover:-translate-y-1.5 hover:shadow-raised dark:border-white/10 dark:bg-white/[0.03] dark:shadow-none dark:hover:border-white/25"
                    :class="[
                        inView ? 'translate-y-0 opacity-100' : 'translate-y-8 opacity-0',
                        STAGGER[index],
                    ]"
                >
                    <span
                        class="inline-flex h-11 w-11 items-center justify-center rounded-2xl transition-transform duration-300 ease-expo group-hover:scale-110"
                        :class="item.chip"
                    >
                        <svg
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path
                                :d="item.icon"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </span>
                    <h3 class="mt-5 text-base font-semibold text-neutral-900 dark:text-white">
                        {{ t(`transparency.trust.items.${item.key}.title`) }}
                    </h3>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-600 dark:text-white/55">
                        {{ t(`transparency.trust.items.${item.key}.body`) }}
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import { useInView } from '@/composables/useInView';
import SectionHeader from '@/Components/Transparency/SectionHeader.vue';

const { t } = useI18n();
const { el, inView } = useInView();

const STAGGER = ['delay-0', 'delay-100', 'delay-200', 'delay-300'];

const items = [
    {
        key: 'maker_checker',
        icon: 'M4 13l4 4L14 9m2 8l4-4M9 7l4-4',
        chip: 'bg-orange-100 text-orange-600 dark:bg-orange-500/20 dark:text-orange-300',
    },
    {
        key: 'reconciled',
        icon: 'M4 21h16M6 21V10m4 11V10m4 11V10m4 11V10M3 7l9-4 9 4v3H3V7z',
        chip: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300',
    },
    {
        key: 'receipted',
        icon: 'M7 3h10v18l-2.5-1.5L12 21l-2.5-1.5L7 21V3zm3 5h4m-4 4h4',
        chip: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-300',
    },
    {
        key: 'recognition',
        icon: 'M12 11a4 4 0 100-8 4 4 0 000 8zm-7 10a7 7 0 0114 0',
        chip: 'bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-300',
    },
];
</script>
