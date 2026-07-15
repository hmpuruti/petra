<template>
    <button
        type="button"
        class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition duration-200"
        :class="copied
            ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-300'
            : 'border-neutral-200 bg-white text-neutral-600 hover:border-neutral-300 hover:text-neutral-900 dark:border-white/15 dark:bg-white/5 dark:text-white/70 dark:hover:border-white/30 dark:hover:text-white'"
        @click="copy"
    >
        <svg
            class="h-3.5 w-3.5"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <path
                v-if="copied"
                d="M5 13l4 4L19 7"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
            <path
                v-else
                d="M8 8V6a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2h-2M6 8h8a2 2 0 012 2v8a2 2 0 01-2 2H6a2 2 0 01-2-2v-8a2 2 0 012-2z"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            />
        </svg>
        {{ copied ? t('transparency.give.copied') : t('transparency.give.copy') }}
    </button>
</template>

<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    value: { type: String, required: true },
});

const { t } = useI18n();

const copied = ref(false);
let timer = null;

const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.value);
        copied.value = true;
        window.clearTimeout(timer);
        timer = window.setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch (e) {
        // Clipboard unavailable (permissions or insecure context): leave silently.
    }
};

onBeforeUnmount(() => window.clearTimeout(timer));
</script>
