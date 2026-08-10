<template>
    <footer class="relative overflow-hidden bg-charcoal-950 text-white">
        <div
            class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full border-[22px] border-gold-500/10"
            aria-hidden="true"
        />
        <div class="relative mx-auto flex max-w-6xl flex-col gap-8 px-4 py-14 sm:flex-row sm:items-start sm:justify-between sm:px-6">
            <div>
                <div class="flex items-center gap-3">
                    <PetalMark class="h-6 w-10 text-gold-500" />
                    <p class="text-lg font-extrabold tracking-tight">
                        {{ org.name }}<span class="text-gold-500">.</span>
                    </p>
                </div>
                <p class="mt-4 text-sm text-white/60">
                    {{ org.address }}
                </p>
                <p class="mt-1 text-sm text-white/60">
                    {{ org.phone }}
                </p>
                <p class="mt-1 text-sm text-white/60">
                    {{ org.contact }}
                </p>
                <p
                    v-if="org.hours"
                    class="mt-3 text-xs text-white/40"
                >
                    {{ t('transparency.footer.hours') }}: {{ org.hours }}
                </p>
            </div>
            <div class="sm:text-right">
                <p class="inline-block -skew-x-12 bg-gold-500 px-3 py-1 text-xs font-extrabold uppercase italic tracking-[0.18em] text-charcoal-950">
                    <span class="inline-block skew-x-12">{{ t('transparency.footer.tagline') }}</span>
                </p>
                <p class="mt-4 max-w-sm text-xs leading-relaxed text-white/45 sm:ml-auto">
                    {{ t('transparency.footer.transparency') }}
                </p>
            </div>
        </div>
        <div class="relative border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-[11px] text-white/40 sm:px-6">
                <p>&copy; {{ year }} {{ org.name }}</p>
                <p class="font-bold uppercase tracking-[0.2em] text-gold-500/80">
                    {{ t('transparency.life.tagline') }}
                </p>
            </div>
        </div>
    </footer>
</template>

<script setup>
import { useI18n } from '@/composables/useI18n';
import PetalMark from '@/Components/Transparency/PetalMark.vue';

defineProps({
    org: { type: Object, required: true },
});

const { t } = useI18n();

const year = new Date().getFullYear();
</script>
