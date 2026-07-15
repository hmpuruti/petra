<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/composables/useI18n';
import { useTheme } from '@/composables/useTheme';

const props = defineProps({
    context: { type: Object, default: () => ({ title: null, suggested_amount: null }) },
    enabled: { type: Boolean, default: false },
    pushUrl: { type: String, required: true },
});

const { t } = useI18n();
const { isDark, toggle } = useTheme();

// Quick-pick chips (TZS). The suggested amount from the link (if any) seeds the field.
const QUICK_PICKS = [10000, 25000, 50000, 100000];

const amount = ref(props.context.suggested_amount ?? '');
const phone = ref('');
// Optional donor attribution: the payer's name and a quoted donation-form
// reference (e.g. PETRA-2026-000001). Both are surfaced back as 422 field errors.
const name = ref('');
const formReference = ref('');

// Screen state machine: form → waiting → success | failed | timeout | expired,
// or form → sandbox when the gateway is off (no prompt will ever arrive, so we
// never enter the waiting/polling state).
const view = ref('form');
const reference = ref('');
const failureMessage = ref('');
const sending = ref(false);
const errors = ref({});

// Polling: every 3s, giving up after 40 attempts (~2 minutes).
const POLL_MS = 3000;
const MAX_POLLS = 40;
let poll = null;
let polls = 0;
let statusUrl = '';

const money = (v) => Number(v ?? 0).toLocaleString('en-US');

const heading = computed(() => props.context.title
    ? t('give.supporting', { name: props.context.title })
    : t('give.title'));

const pickAmount = (value) => {
    amount.value = value;
};

const startPolling = () => {
    if (!poll && !document.hidden) {
        poll = window.setInterval(checkStatus, POLL_MS);
    }
};

const stopPolling = () => {
    if (poll) {
        window.clearInterval(poll);
        poll = null;
    }
};

// Pause polling while the tab is backgrounded (saves needless requests), and
// resume it on return — but only while we are still waiting for a result.
const handleVisibility = () => {
    if (view.value !== 'waiting') {
        return;
    }

    if (document.hidden) {
        stopPolling();
    } else {
        startPolling();
    }
};

const checkStatus = async () => {
    polls += 1;

    try {
        const { data } = await window.axios.get(statusUrl);

        if (data.status === 'Success') {
            teardown();
            view.value = 'success';
            return;
        }

        if (data.status === 'Failed') {
            teardown();
            failureMessage.value = data.message ?? '';
            view.value = 'failed';
            return;
        }

        // The request window has elapsed — stop polling and let the visitor
        // start over. A late settlement is still possible server-side.
        if (data.status === 'Expired') {
            teardown();
            view.value = 'expired';
            return;
        }
    } catch (e) {
        // A transient poll error is not terminal — the next tick retries.
    }

    if (polls >= MAX_POLLS) {
        teardown();
        view.value = 'timeout';
    }
};

const submit = async () => {
    if (sending.value) {
        return;
    }

    errors.value = {};
    sending.value = true;

    try {
        const { data } = await window.axios.post(props.pushUrl, {
            phone: phone.value,
            amount: Number(amount.value) || 0,
            name: name.value,
            reference: formReference.value,
        });

        reference.value = data.reference;

        if (data.enabled === false) {
            view.value = 'sandbox';
            return;
        }

        statusUrl = data.status_url;
        polls = 0;
        view.value = 'waiting';

        stopPolling();
        document.addEventListener('visibilitychange', handleVisibility);
        startPolling();
    } catch (e) {
        if (e.response && e.response.status === 422) {
            errors.value = e.response.data.errors ?? {};
        } else {
            errors.value = { phone: [t('give.failed.body')] };
        }
    } finally {
        sending.value = false;
    }
};

// Stop polling and detach the visibility listener — the terminal transition for
// every waiting → done path, plus component teardown.
const teardown = () => {
    stopPolling();
    document.removeEventListener('visibilitychange', handleVisibility);
};

const reset = () => {
    teardown();
    reference.value = '';
    name.value = '';
    formReference.value = '';
    failureMessage.value = '';
    errors.value = {};
    view.value = 'form';
};

onUnmounted(teardown);
</script>

<template>
    <Head :title="t('give.title')" />

    <div :class="{ dark: isDark }">
        <div class="min-h-screen bg-white text-neutral-900 antialiased transition-colors duration-300 dark:bg-night-950 dark:text-white dark:[color-scheme:dark]">
            <header class="sticky inset-x-0 top-0 z-40 border-b border-neutral-150 bg-white/90 backdrop-blur-xl dark:border-white/5 dark:bg-night-950/85">
                <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <a :href="route('home')" class="flex items-center gap-3">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl border border-neutral-150 bg-white p-1 dark:border-transparent dark:shadow-glow-sm">
                            <img src="/images/logo-mark.png" alt="" class="h-full w-full object-contain" />
                        </span>
                        <span class="text-sm font-semibold tracking-tight text-neutral-900 dark:text-white">
                            Petra Elderly<span class="hidden min-[360px]:inline"> Centre</span>
                        </span>
                    </a>
                    <div class="flex items-center gap-2.5">
                        <a
                            :href="route('home')"
                            class="hidden text-sm font-medium text-neutral-600 transition hover:text-neutral-900 dark:text-white/60 dark:hover:text-white sm:inline"
                        >
                            {{ t('give.back_to_ledger') }}
                        </a>
                        <button
                            type="button"
                            class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full border border-neutral-200 text-neutral-600 transition hover:border-neutral-300 hover:text-neutral-900 dark:border-white/10 dark:bg-white/5 dark:text-white/70 dark:hover:border-white/25 dark:hover:text-white"
                            :aria-label="isDark ? t('transparency.nav.theme_light') : t('transparency.nav.theme_dark')"
                            @click="toggle"
                        >
                            <svg v-if="isDark" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="4.5" stroke="currentColor" stroke-width="1.8" />
                                <path d="M12 2.5v2m0 15v2m9.5-9.5h-2m-15 0h-2m16.3-6.8l-1.5 1.5M6.7 17.3l-1.5 1.5m14.1 0l-1.5-1.5M6.7 6.7L5.2 5.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                            </svg>
                            <svg v-else class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M20.5 14.5A8.5 8.5 0 019.5 3.5a8.5 8.5 0 1011 11z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>
                </nav>
            </header>

            <main class="relative overflow-hidden">
                <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(38rem_32rem_at_4%_8%,rgb(249_115_22/0.09),transparent_62%),radial-gradient(42rem_36rem_at_96%_92%,rgb(99_102_241/0.08),transparent_62%)] dark:bg-[radial-gradient(38rem_32rem_at_4%_8%,rgb(249_115_22/0.16),transparent_62%),radial-gradient(42rem_36rem_at_96%_92%,rgb(99_102_241/0.18),transparent_62%)]" aria-hidden="true" />

                <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[0.9fr_1.1fr] lg:items-start lg:gap-16 lg:py-20">
                    <section class="lg:sticky lg:top-28 lg:py-6">
                        <div class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.18em] text-orange-700 dark:border-orange-400/20 dark:bg-orange-400/10 dark:text-orange-300">
                            <span class="h-2 w-2 rounded-full bg-orange-500" aria-hidden="true" />
                            {{ t('give.eyebrow') }}
                        </div>
                        <h1 class="mt-5 max-w-xl text-4xl font-semibold leading-[1.08] tracking-tight text-neutral-900 dark:text-white sm:text-5xl">
                            {{ heading }}
                        </h1>
                        <p class="mt-5 max-w-lg text-base leading-relaxed text-neutral-600 dark:text-white/60 sm:text-lg">
                            {{ t('give.hero_body') }}
                        </p>

                        <div class="mt-8 grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                            <div class="flex items-start gap-3 rounded-2xl border border-neutral-150 bg-white/70 p-4 dark:border-white/10 dark:bg-white/[0.04]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300">
                                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M8 11V8a4 4 0 118 0v3m-9 0h10a2 2 0 012 2v6H5v-6a2 2 0 012-2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <div><h2 class="text-sm font-semibold text-neutral-900 dark:text-white">{{ t('give.trust.secure.title') }}</h2><p class="mt-1 text-xs leading-relaxed text-neutral-500 dark:text-white/45">{{ t('give.trust.secure.body') }}</p></div>
                            </div>
                            <div class="flex items-start gap-3 rounded-2xl border border-neutral-150 bg-white/70 p-4 dark:border-white/10 dark:bg-white/[0.04]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 20h16M6 16l4-4 3 2 5-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <div><h2 class="text-sm font-semibold text-neutral-900 dark:text-white">{{ t('give.trust.transparent.title') }}</h2><p class="mt-1 text-xs leading-relaxed text-neutral-500 dark:text-white/45">{{ t('give.trust.transparent.body') }}</p></div>
                            </div>
                            <div class="flex items-start gap-3 rounded-2xl border border-neutral-150 bg-white/70 p-4 dark:border-white/10 dark:bg-white/[0.04]">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-300">
                                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 12a4 4 0 100-8 4 4 0 000 8zm-7 8a7 7 0 0114 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                </span>
                                <div><h2 class="text-sm font-semibold text-neutral-900 dark:text-white">{{ t('give.trust.private.title') }}</h2><p class="mt-1 text-xs leading-relaxed text-neutral-500 dark:text-white/45">{{ t('give.trust.private.body') }}</p></div>
                            </div>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-neutral-150 bg-white p-6 shadow-overlay dark:border-white/10 dark:bg-night-900/80 sm:p-8">
                        <div class="mb-7 flex items-start gap-3 border-b border-neutral-100 pb-6 dark:border-white/10">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-orange-100 text-orange-600 dark:bg-orange-500/15 dark:text-orange-300">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 6.6 5.5 5.5 0 0121.5 12c-2.5 4.5-9.5 9-9.5 9z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" /></svg>
                            </span>
                            <div>
                                <h2 class="text-lg font-semibold tracking-tight text-neutral-900 dark:text-white">{{ t('give.form.title') }}</h2>
                                <p class="mt-1 text-sm leading-relaxed text-neutral-500 dark:text-white/45">{{ t('give.form.body') }}</p>
                            </div>
                        </div>
                <!-- Sandbox notice — persistent whenever the gateway is off. -->
                <div
                    v-if="!enabled"
                    class="mb-6 flex items-start gap-2.5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm leading-relaxed text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200"
                >
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 8v5m0 3.5v.5M4 20h16L12 4 4 20z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <span>{{ t('give.sandbox') }}</span>
                </div>

                <!-- Form -->
                <form v-if="view === 'form'" novalidate @submit.prevent="submit">
                    <p class="text-sm leading-relaxed text-neutral-600 dark:text-white/60">{{ t('give.intro') }}</p>

                    <div class="mt-6">
                        <label for="give-amount" class="block text-sm font-semibold text-neutral-800 dark:text-white/80">{{ t('give.fields.amount') }}</label>
                        <div class="relative mt-2">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-xs font-semibold text-neutral-400 dark:text-white/35">TZS</span>
                            <CurrencyInput
                                id="give-amount"
                                v-model="amount"
                                name="amount"
                                min="1000"
                                :decimal-places="0"
                                :error="!!errors.amount"
                                unstyled
                                class="block w-full rounded-2xl border bg-white py-3.5 pl-14 pr-4 text-base font-semibold tabular-nums text-neutral-900 shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] outline-none transition placeholder:text-neutral-400 focus:ring-4 dark:bg-white/5 dark:text-white"
                                :class="errors.amount
                                    ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                    : 'border-neutral-200 hover:border-neutral-300 focus:border-orange-500 focus:ring-orange-500/10 dark:border-white/10 dark:hover:border-white/20'"
                            />
                        </div>
                        <InputError :message="errors.amount ? errors.amount[0] : ''" class="mt-2" />

                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="sr-only">{{ t('give.quick_pick') }}</span>
                            <button
                                v-for="value in QUICK_PICKS"
                                :key="value"
                                type="button"
                                class="rounded-full border px-3.5 py-2 text-sm font-medium tabular-nums transition"
                                :class="Number(amount) === value
                                    ? 'border-orange-500 bg-orange-50 text-orange-700 shadow-sm dark:border-orange-400/40 dark:bg-orange-400/10 dark:text-orange-300'
                                    : 'border-neutral-200 bg-white text-neutral-600 hover:border-orange-300 hover:text-orange-700 dark:border-white/10 dark:bg-white/5 dark:text-white/60 dark:hover:border-orange-400/30 dark:hover:text-orange-300'"
                                @click="pickAmount(value)"
                            >
                                {{ money(value) }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-6">
                        <label for="give-phone" class="block text-sm font-semibold text-neutral-800 dark:text-white/80">{{ t('give.fields.phone') }}</label>
                        <input
                            id="give-phone"
                            v-model="phone"
                            name="phone"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            :placeholder="t('give.phone_placeholder')"
                            class="mt-2 block w-full rounded-2xl border bg-white px-4 py-3.5 text-base text-neutral-900 shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] outline-none transition placeholder:text-neutral-400 focus:ring-4 dark:bg-white/5 dark:text-white dark:placeholder:text-white/25"
                            :class="errors.phone
                                ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                : 'border-neutral-200 hover:border-neutral-300 focus:border-orange-500 focus:ring-orange-500/10 dark:border-white/10 dark:hover:border-white/20'"
                            :aria-invalid="!!errors.phone || undefined"
                        />
                        <InputError :message="errors.phone ? errors.phone[0] : ''" class="mt-2" />
                    </div>

                    <div class="mt-6">
                        <label for="give-name" class="block text-sm font-semibold text-neutral-800 dark:text-white/80">{{ t('give.fields.name') }}</label>
                        <input
                            id="give-name"
                            v-model="name"
                            name="name"
                            type="text"
                            autocomplete="name"
                            maxlength="120"
                            :placeholder="t('give.name_placeholder')"
                            class="mt-2 block w-full rounded-2xl border bg-white px-4 py-3.5 text-base text-neutral-900 shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] outline-none transition placeholder:text-neutral-400 focus:ring-4 dark:bg-white/5 dark:text-white dark:placeholder:text-white/25"
                            :class="errors.name
                                ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                : 'border-neutral-200 hover:border-neutral-300 focus:border-orange-500 focus:ring-orange-500/10 dark:border-white/10 dark:hover:border-white/20'"
                            :aria-invalid="!!errors.name || undefined"
                        />
                        <InputError :message="errors.name ? errors.name[0] : ''" class="mt-2" />
                    </div>

                    <div class="mt-6">
                        <label for="give-reference" class="block text-sm font-semibold text-neutral-800 dark:text-white/80">{{ t('give.fields.reference') }}</label>
                        <input
                            id="give-reference"
                            v-model="formReference"
                            name="reference"
                            type="text"
                            autocomplete="off"
                            maxlength="40"
                            :placeholder="t('give.reference_placeholder')"
                            class="mt-2 block w-full rounded-2xl border bg-white px-4 py-3.5 font-mono text-sm text-neutral-900 shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] outline-none transition placeholder:text-neutral-400 focus:ring-4 dark:bg-white/5 dark:text-white dark:placeholder:text-white/25"
                            :class="errors.reference
                                ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                : 'border-neutral-200 hover:border-neutral-300 focus:border-orange-500 focus:ring-orange-500/10 dark:border-white/10 dark:hover:border-white/20'"
                            :aria-invalid="!!errors.reference || undefined"
                        />
                        <InputError :message="errors.reference ? errors.reference[0] : ''" class="mt-2" />
                        <p class="mt-2 text-xs leading-relaxed text-neutral-500 dark:text-white/40">{{ t('give.reference_help') }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="sending"
                        class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-full bg-orange-500 px-6 py-3.5 text-sm font-semibold text-white shadow-glow transition duration-300 ease-expo hover:scale-[1.01] hover:bg-orange-400 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg v-if="sending" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" /><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" /></svg>
                        {{ t('give.actions.send') }}
                    </button>
                </form>

                <!-- Waiting -->
                <div v-else-if="view === 'waiting'" class="py-4 text-center">
                    <svg
                        class="mx-auto h-10 w-10 animate-spin text-orange-500"
                        viewBox="0 0 24 24"
                        fill="none"
                        aria-hidden="true"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
                    </svg>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900 dark:text-white">{{ t('give.waiting.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">{{ t('give.waiting.hint') }}</p>
                </div>

                <!-- Success -->
                <div v-else-if="view === 'success'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/15">
                        <svg class="h-7 w-7 text-success-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900 dark:text-white">{{ t('give.success.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">{{ t('give.success.body') }}</p>
                    <p v-if="reference" class="mt-3 font-mono text-xs text-neutral-400 dark:text-white/35">
                        {{ t('give.success.reference', { reference }) }}
                    </p>
                </div>

                <!-- Failed -->
                <div v-else-if="view === 'failed'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-danger-50 dark:bg-danger-500/15">
                        <svg class="h-7 w-7 text-danger-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900 dark:text-white">{{ t('give.failed.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">{{ failureMessage || t('give.failed.body') }}</p>
                    <button type="button" class="mt-5 w-full rounded-full bg-orange-500 px-6 py-3 text-sm font-semibold text-white shadow-glow transition hover:bg-orange-400" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </button>
                </div>

                <!-- Sandbox: recorded, no prompt sent (gateway disabled) -->
                <div v-else-if="view === 'sandbox'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-warning-50 dark:bg-warning-500/15">
                        <svg class="h-7 w-7 text-warning-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 8v5m0 3.5v.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900 dark:text-white">{{ t('give.sandbox_recorded.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">{{ t('give.sandbox_recorded.body') }}</p>
                    <p v-if="reference" class="mt-3 font-mono text-xs text-neutral-400 dark:text-white/35">
                        {{ t('give.success.reference', { reference }) }}
                    </p>
                    <button type="button" class="mt-5 w-full rounded-full bg-orange-500 px-6 py-3 text-sm font-semibold text-white shadow-glow transition hover:bg-orange-400" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </button>
                </div>

                <!-- Expired -->
                <div v-else-if="view === 'expired'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-danger-50 dark:bg-danger-500/15">
                        <svg class="h-7 w-7 text-danger-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900 dark:text-white">{{ t('give.expired.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">{{ t('give.expired.body') }}</p>
                    <button type="button" class="mt-5 w-full rounded-full bg-orange-500 px-6 py-3 text-sm font-semibold text-white shadow-glow transition hover:bg-orange-400" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </button>
                </div>

                <!-- Timeout -->
                <div v-else class="py-4 text-center">
                    <h2 class="text-base font-semibold text-neutral-900 dark:text-white">{{ t('give.timeout.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">{{ t('give.timeout.body') }}</p>
                    <button type="button" class="mt-5 w-full rounded-full bg-orange-500 px-6 py-3 text-sm font-semibold text-white shadow-glow transition hover:bg-orange-400" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </button>
                </div>
                    </section>
                </div>
            </main>

            <footer class="border-t border-neutral-150 dark:border-white/5">
                <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-8 text-xs text-neutral-400 dark:text-white/35 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p>{{ t('give.footer') }}</p>
                    <p>{{ t('give.footer_note') }}</p>
                </div>
            </footer>
        </div>
    </div>
</template>
