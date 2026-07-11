<script setup>
import { ref, onUnmounted } from 'vue';
import Card from '@/Components/UI/Card.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    // Signed public give URL, encoded in the QR and shown as a copyable link.
    giveUrl: { type: String, default: '' },
    // Authenticated endpoint that returns the QR as an SVG image.
    qrUrl: { type: String, default: '' },
});

const { t } = useI18n();

const copied = ref(false);
let flash = null;

const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.giveUrl);
        copied.value = true;
        if (flash) {
            window.clearTimeout(flash);
        }
        flash = window.setTimeout(() => { copied.value = false; }, 1600);
    } catch (e) {
        // Clipboard unavailable (e.g. insecure context) — leave state untouched.
    }
};

// Clear a pending "copied" flash timer if the card unmounts mid-flash.
onUnmounted(() => clearTimeout(flash));
</script>

<template>
    <Card v-if="giveUrl && qrUrl" :title="t('give.card.title')">
        <div class="flex flex-col items-center">
            <img
                :src="qrUrl"
                :alt="t('give.card.caption')"
                class="h-[180px] w-[180px] rounded-lg border border-neutral-100 bg-white p-2"
            >
            <p class="mt-3 text-xs text-neutral-500">{{ t('give.card.caption') }}</p>

            <div class="mt-4 w-full">
                <label class="sr-only">{{ t('give.card.link_label') }}</label>
                <div class="flex items-stretch gap-2">
                    <input
                        :value="giveUrl"
                        readonly
                        class="min-w-0 flex-1 rounded-lg border border-neutral-200 bg-neutral-25 px-3 py-1.5 text-xs text-neutral-600 focus:outline-none"
                        @focus="$event.target.select()"
                    >
                    <button
                        type="button"
                        class="shrink-0 rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                        :class="copied
                            ? 'border-success-500 bg-success-50 text-success-700'
                            : 'border-neutral-200 text-neutral-600 hover:border-neutral-300'"
                        @click="copy"
                    >
                        {{ copied ? t('give.card.copied') : t('give.card.copy') }}
                    </button>
                </div>
            </div>
        </div>
    </Card>
</template>
