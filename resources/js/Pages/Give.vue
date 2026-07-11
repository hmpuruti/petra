<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    context: { type: Object, default: () => ({ title: null, suggested_amount: null }) },
    enabled: { type: Boolean, default: false },
    pushUrl: { type: String, required: true },
});

const { t } = useI18n();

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

    <div class="min-h-screen w-full bg-neutral-25 px-4 py-10 sm:py-16">
        <div class="mx-auto w-full max-w-md">
            <div class="flex flex-col items-center text-center">
                <ApplicationMark class="h-16" />
                <h1 class="mt-4 text-xl font-semibold text-neutral-900">{{ heading }}</h1>
                <p v-if="context.title" class="mt-1 text-sm text-neutral-500">{{ t('give.title') }}</p>
            </div>

            <div class="mt-6 rounded-2xl border border-neutral-150 bg-white p-6 shadow-card sm:p-7">
                <!-- Sandbox notice — persistent whenever the gateway is off. -->
                <div
                    v-if="!enabled"
                    class="mb-5 rounded-lg border border-warning-100 bg-warning-50 px-4 py-3 text-sm text-warning-700"
                >
                    {{ t('give.sandbox') }}
                </div>

                <!-- Form -->
                <form v-if="view === 'form'" novalidate @submit.prevent="submit">
                    <p class="text-sm text-neutral-600">{{ t('give.intro') }}</p>

                    <div class="mt-5">
                        <InputLabel :value="t('give.fields.amount')" />
                        <TextInput
                            v-model="amount"
                            type="number"
                            inputmode="numeric"
                            min="1000"
                            class="mt-1 block w-full"
                            :error="!!errors.amount"
                        />
                        <InputError :message="errors.amount ? errors.amount[0] : ''" class="mt-1" />

                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="sr-only">{{ t('give.quick_pick') }}</span>
                            <button
                                v-for="value in QUICK_PICKS"
                                :key="value"
                                type="button"
                                class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition"
                                :class="Number(amount) === value
                                    ? 'border-brand-600 bg-brand-50 text-brand-700'
                                    : 'border-neutral-200 text-neutral-600 hover:border-neutral-300'"
                                @click="pickAmount(value)"
                            >
                                {{ money(value) }}
                            </button>
                        </div>
                    </div>

                    <div class="mt-5">
                        <InputLabel :value="t('give.fields.phone')" />
                        <TextInput
                            v-model="phone"
                            type="tel"
                            inputmode="tel"
                            :placeholder="t('give.phone_placeholder')"
                            class="mt-1 block w-full"
                            :error="!!errors.phone"
                        />
                        <InputError :message="errors.phone ? errors.phone[0] : ''" class="mt-1" />
                    </div>

                    <div class="mt-5">
                        <InputLabel :value="t('give.fields.name')" />
                        <TextInput
                            v-model="name"
                            type="text"
                            maxlength="120"
                            :placeholder="t('give.name_placeholder')"
                            class="mt-1 block w-full"
                            :error="!!errors.name"
                        />
                        <InputError :message="errors.name ? errors.name[0] : ''" class="mt-1" />
                    </div>

                    <div class="mt-5">
                        <InputLabel :value="t('give.fields.reference')" />
                        <TextInput
                            v-model="formReference"
                            type="text"
                            maxlength="40"
                            :placeholder="t('give.reference_placeholder')"
                            class="mt-1 block w-full font-mono"
                            :error="!!errors.reference"
                        />
                        <InputError :message="errors.reference ? errors.reference[0] : ''" class="mt-1" />
                        <p class="mt-1 text-xs text-neutral-500">{{ t('give.reference_help') }}</p>
                    </div>

                    <PrimaryButton type="submit" :loading="sending" class="mt-6 w-full justify-center py-2.5">
                        {{ t('give.actions.send') }}
                    </PrimaryButton>
                </form>

                <!-- Waiting -->
                <div v-else-if="view === 'waiting'" class="py-4 text-center">
                    <svg
                        class="mx-auto h-10 w-10 animate-spin text-brand-600"
                        viewBox="0 0 24 24"
                        fill="none"
                        aria-hidden="true"
                    >
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z" />
                    </svg>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900">{{ t('give.waiting.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500">{{ t('give.waiting.hint') }}</p>
                </div>

                <!-- Success -->
                <div v-else-if="view === 'success'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-success-50">
                        <svg class="h-7 w-7 text-success-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900">{{ t('give.success.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500">{{ t('give.success.body') }}</p>
                    <p v-if="reference" class="mt-3 font-mono text-xs text-neutral-400">
                        {{ t('give.success.reference', { reference }) }}
                    </p>
                </div>

                <!-- Failed -->
                <div v-else-if="view === 'failed'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-danger-50">
                        <svg class="h-7 w-7 text-danger-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900">{{ t('give.failed.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500">{{ failureMessage || t('give.failed.body') }}</p>
                    <PrimaryButton type="button" class="mt-5 w-full justify-center py-2.5" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </PrimaryButton>
                </div>

                <!-- Sandbox: recorded, no prompt sent (gateway disabled) -->
                <div v-else-if="view === 'sandbox'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-warning-50">
                        <svg class="h-7 w-7 text-warning-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 8v5m0 3.5v.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900">{{ t('give.sandbox_recorded.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500">{{ t('give.sandbox_recorded.body') }}</p>
                    <p v-if="reference" class="mt-3 font-mono text-xs text-neutral-400">
                        {{ t('give.success.reference', { reference }) }}
                    </p>
                    <PrimaryButton type="button" class="mt-5 w-full justify-center py-2.5" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </PrimaryButton>
                </div>

                <!-- Expired -->
                <div v-else-if="view === 'expired'" class="py-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-danger-50">
                        <svg class="h-7 w-7 text-danger-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                        </svg>
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900">{{ t('give.expired.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500">{{ t('give.expired.body') }}</p>
                    <PrimaryButton type="button" class="mt-5 w-full justify-center py-2.5" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </PrimaryButton>
                </div>

                <!-- Timeout -->
                <div v-else class="py-4 text-center">
                    <h2 class="text-base font-semibold text-neutral-900">{{ t('give.timeout.title') }}</h2>
                    <p class="mt-1 text-sm text-neutral-500">{{ t('give.timeout.body') }}</p>
                    <PrimaryButton type="button" class="mt-5 w-full justify-center py-2.5" @click="reset">
                        {{ t('give.actions.try_again') }}
                    </PrimaryButton>
                </div>
            </div>

            <p class="mt-6 text-center text-xs tracking-wide text-neutral-400">{{ t('give.footer') }}</p>
        </div>
    </div>
</template>
