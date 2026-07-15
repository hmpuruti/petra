<template>
    <footer class="border-t border-neutral-150 dark:border-white/5">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-12 sm:flex-row sm:items-start sm:justify-between sm:px-6">
            <div>
                <p class="text-sm font-semibold text-neutral-900 dark:text-white">
                    {{ org.name }}
                </p>
                <p class="mt-1 text-sm text-neutral-500 dark:text-white/45">
                    {{ org.address }}
                </p>
                <p class="text-sm text-neutral-500 dark:text-white/45">
                    {{ org.phone }}
                </p>
                <p class="text-sm text-neutral-500 dark:text-white/45">
                    {{ org.contact }}
                </p>
                <p v-if="org.hours" class="mt-2 text-xs text-neutral-400 dark:text-white/35">
                    {{ t('transparency.footer.hours') }}: {{ org.hours }}
                </p>
            </div>
            <div class="sm:text-right">
                <p class="text-sm font-medium text-orange-600 dark:text-orange-300/90">
                    {{ t('transparency.footer.tagline') }}
                </p>
                <p class="mt-2 max-w-sm text-xs leading-relaxed text-neutral-400 dark:text-white/35">
                    {{ t('transparency.footer.transparency') }}
                </p>
            </div>
        </div>
    </footer>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';

defineProps({
    org: { type: Object, required: true },
});

const { t } = useI18n();
</script>
