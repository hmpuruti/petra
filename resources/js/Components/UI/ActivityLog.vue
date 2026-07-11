<script setup>
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import Card from '@/Components/UI/Card.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import TertiaryButton from '@/Components/TertiaryButton.vue';
import { useI18n } from '@/composables/useI18n';

/**
 * A record's own audit trail, backed by the ActivityFeed presenter. Renders a
 * quiet timeline: actor chip, event/description label, any field-level
 * old→new changes, and a right-aligned timestamp. Loads the full history on
 * demand via an Inertia partial reload (?activity=all, only:['activities']).
 */
const props = defineProps({
    activities: {
        type: Object,
        default: () => ({ entries: [], total: 0 }),
    },
});

const { t } = useI18n();

const entries = computed(() => props.activities?.entries ?? []);
const total = computed(() => props.activities?.total ?? 0);
const hasMore = computed(() => total.value > entries.value.length);

const label = (entry) => {
    const key = entry.event || entry.description;
    if (!key) return '';
    const resolved = t(`audit.events.${key}`);
    // useI18n returns the raw key when a translation is missing — humanise it.
    return resolved === `audit.events.${key}` ? humanise(key) : resolved;
};

const humanise = (raw) =>
    String(raw)
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

const humaniseField = (field) => String(field).replace(/[_-]+/g, ' ');

const display = (value) => {
    if (value === null || value === undefined || value === '') return '—';
    if (typeof value === 'boolean') return value ? 'true' : 'false';
    return String(value);
};

const initial = (name) => (name ? name.trim().charAt(0).toUpperCase() : '—');

const loadingAll = ref(false);
const showAll = () => {
    loadingAll.value = true;
    router.reload({
        data: { activity: 'all' },
        only: ['activities'],
        preserveScroll: true,
        onFinish: () => (loadingAll.value = false),
    });
};
</script>

<template>
    <Card :title="t('audit.title')">
        <EmptyState v-if="entries.length === 0" icon="clock" :title="t('audit.empty')" />

        <ol v-else class="space-y-4">
            <li v-for="entry in entries" :key="entry.id" class="flex gap-3">
                <span
                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700"
                    aria-hidden="true"
                >
                    {{ initial(entry.causer) }}
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-sm text-neutral-900">
                            <span class="font-semibold">{{ entry.causer }}</span>
                            <span class="text-neutral-500"> · {{ label(entry) }}</span>
                        </p>
                        <time class="shrink-0 whitespace-nowrap text-xs text-neutral-400">
                            {{ $fd(entry.logged_at) }}
                        </time>
                    </div>

                    <ul v-if="entry.changes.length" class="mt-1.5 space-y-0.5">
                        <li
                            v-for="change in entry.changes"
                            :key="change.field"
                            class="font-mono text-xs text-neutral-500"
                        >
                            <span class="text-neutral-600">{{ humaniseField(change.field) }}:</span>
                            <span class="text-neutral-400">{{ display(change.old) }}</span>
                            <span class="text-neutral-300"> → </span>
                            <span class="text-neutral-700">{{ display(change.new) }}</span>
                        </li>
                    </ul>
                </div>
            </li>
        </ol>

        <div v-if="hasMore" class="mt-4 flex justify-center border-t border-neutral-100 pt-4">
            <TertiaryButton :disabled="loadingAll" @click="showAll">
                {{ t('audit.show_all', { total }) }}
            </TertiaryButton>
        </div>
    </Card>
</template>
