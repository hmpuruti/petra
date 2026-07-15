<template>
    <header class="fixed inset-x-0 top-0 z-40 border-b border-neutral-150 bg-white/90 backdrop-blur-xl transition-colors duration-300 dark:border-white/5 dark:bg-night-950/85">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a
                href="#top"
                class="flex items-center gap-3"
            >
                <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-150 bg-white p-1 dark:border-transparent dark:shadow-glow-sm">
                    <img
                        src="/images/logo-mark.png"
                        alt=""
                        class="h-full w-full object-contain"
                    />
                </span>
                <span class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-white">
                    Petra Elderly<span class="hidden min-[360px]:inline"> Centre</span>
                </span>
            </a>

            <div class="hidden items-center gap-7 text-sm font-medium text-neutral-600 dark:text-white/60 md:flex">
                <a
                    href="#ledger"
                    class="transition hover:text-neutral-900 dark:hover:text-white"
                >
                    {{ t('transparency.nav.ledger') }}
                </a>
                <a
                    href="#campaigns"
                    class="transition hover:text-neutral-900 dark:hover:text-white"
                >
                    {{ t('transparency.nav.campaigns') }}
                </a>
                <a
                    href="#give"
                    class="transition hover:text-neutral-900 dark:hover:text-white"
                >
                    {{ t('transparency.nav.give') }}
                </a>
            </div>

            <div class="flex items-center gap-2.5">
                <button
                    type="button"
                    class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-neutral-200 text-neutral-600 transition duration-200 hover:border-neutral-300 hover:text-neutral-900 dark:border-white/10 dark:bg-white/5 dark:text-white/70 dark:hover:border-white/25 dark:hover:text-white"
                    :aria-label="isDark ? t('transparency.nav.theme_light') : t('transparency.nav.theme_dark')"
                    @click="toggle"
                >
                    <svg
                        v-if="isDark"
                        class="h-[18px] w-[18px]"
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
                        class="h-[18px] w-[18px]"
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
                    class="rounded-full border border-neutral-200 px-3 py-2 text-xs font-medium text-neutral-700 transition duration-200 hover:border-neutral-300 hover:text-neutral-900 dark:border-white/10 dark:bg-white/5 dark:text-white/80 dark:hover:border-white/25 dark:hover:bg-white/10 dark:hover:text-white sm:px-4 sm:text-sm"
                >
                    {{ user ? t('transparency.nav.dashboard') : t('transparency.nav.sign_in') }}
                </a>
            </div>
        </nav>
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
