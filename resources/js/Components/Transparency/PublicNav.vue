<template>
    <header class="fixed inset-x-0 top-0 z-40">
        <div class="bg-charcoal-950 text-white">
            <div class="mx-auto flex h-9 max-w-6xl items-center justify-between px-4 sm:px-6">
                <p class="-skew-x-12 bg-gold-500 px-2.5 py-0.5 text-[10px] font-extrabold uppercase italic tracking-[0.22em] text-charcoal-950">
                    <span class="inline-block skew-x-12">{{ t('transparency.life.tagline') }}</span>
                </p>
                <div class="flex items-center gap-4">
                    <button
                        type="button"
                        class="flex h-6 w-6 cursor-pointer items-center justify-center rounded-full text-white/70 transition duration-200 hover:text-gold-400"
                        :aria-label="isDark ? t('transparency.nav.theme_light') : t('transparency.nav.theme_dark')"
                        @click="toggle"
                    >
                        <svg
                            v-if="isDark"
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <circle
                                cx="12"
                                cy="12"
                                r="4.5"
                                stroke="currentColor"
                                stroke-width="1.8"
                            />
                            <path
                                d="M12 2.5v2m0 15v2m9.5-9.5h-2m-15 0h-2m16.3-6.8l-1.5 1.5M6.7 17.3l-1.5 1.5m14.1 0l-1.5-1.5M6.7 6.7L5.2 5.2"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>
                        <svg
                            v-else
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path
                                d="M20.5 14.5A8.5 8.5 0 019.5 3.5a8.5 8.5 0 1011 11z"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </button>
                    <a
                        :href="user ? route('dashboard') : route('login')"
                        class="text-[11px] font-semibold uppercase tracking-wider text-white/70 transition duration-200 hover:text-gold-400"
                    >
                        {{ user ? t('transparency.nav.dashboard') : t('transparency.nav.sign_in') }}
                    </a>
                </div>
            </div>
        </div>

        <div class="border-b border-charcoal-100 bg-white/95 backdrop-blur-xl transition-colors duration-300 dark:border-white/10 dark:bg-night-950/90">
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <a
                    href="#top"
                    class="flex items-center gap-3"
                >
                    <img
                        src="/images/logo-mark.png"
                        alt=""
                        class="h-10 w-10 object-contain dark:rounded-lg dark:bg-white dark:p-0.5"
                    />
                    <span class="leading-none">
                        <span class="block text-lg font-extrabold tracking-tight text-charcoal-900 dark:text-white">
                            Petra<span class="text-gold-500">.</span>
                        </span>
                        <span class="mt-0.5 hidden text-[9px] font-bold uppercase tracking-[0.3em] text-charcoal-400 dark:text-white/40 min-[360px]:block">
                            Elderly Centre
                        </span>
                    </span>
                </a>

                <div class="hidden items-center gap-8 text-xs font-bold uppercase tracking-[0.14em] text-charcoal-700 dark:text-white/70 md:flex">
                    <a
                        href="#ledger"
                        class="border-b-2 border-transparent pb-1 transition hover:border-gold-500 hover:text-charcoal-950 dark:hover:text-white"
                    >
                        {{ t('transparency.nav.ledger') }}
                    </a>
                    <a
                        href="#campaigns"
                        class="border-b-2 border-transparent pb-1 transition hover:border-gold-500 hover:text-charcoal-950 dark:hover:text-white"
                    >
                        {{ t('transparency.nav.campaigns') }}
                    </a>
                    <a
                        href="#give"
                        class="border-b-2 border-transparent pb-1 transition hover:border-gold-500 hover:text-charcoal-950 dark:hover:text-white"
                    >
                        {{ t('transparency.nav.give') }}
                    </a>
                </div>

                <a
                    href="#give"
                    class="group inline-flex items-center gap-2 rounded-full bg-charcoal-950 px-5 py-2.5 text-xs font-extrabold uppercase tracking-[0.12em] text-white transition duration-200 hover:bg-gold-500 hover:text-charcoal-950 dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                >
                    {{ t('transparency.nav.give') }}
                    <svg
                        class="h-3.5 w-3.5 text-gold-400 transition group-hover:text-charcoal-950 dark:text-charcoal-950"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        aria-hidden="true"
                    >
                        <path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 6.6 5.5 5.5 0 0121.5 12c-2.5 4.5-9.5 9-9.5 9z" />
                    </svg>
                </a>
            </nav>
        </div>
    </header>
</template>

<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from '@/composables/useI18n';
import { useTheme } from '@/composables/useTheme';

const { t } = useI18n();
const { isDark, toggle } = useTheme();

const user = computed(() => usePage().props.auth?.user ?? null);
</script>
