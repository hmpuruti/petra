<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    pairs: { type: Array, default: () => [] },
});

const { t } = useI18n();

const merge = (primaryId, secondaryId) => {
    if (confirm(t('donors.merge.help'))) {
        router.post(route('donors.merge'), { primary_id: primaryId, secondary_id: secondaryId });
    }
};
</script>

<template>
    <AppLayout :title="t('donors.duplicates.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donors.duplicates.title') }}</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('donors.duplicates.title')" :subtitle="t('donors.duplicates.subtitle')">
                <template #actions>
                    <Link :href="route('donors.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <p v-if="pairs.length === 0" class="mt-8 text-center text-sm text-neutral-400">{{ t('donors.duplicates.none') }}</p>

            <div class="mt-6 space-y-4">
                <Card v-for="(pair, i) in pairs" :key="i">
                    <div class="flex items-center justify-between mb-3">
                        <Badge color="amber" :label="`${t('donors.duplicates.confidence')}: ${pair.confidence}%`" />
                        <span class="text-xs text-neutral-500">{{ pair.reasons.join(', ') }}</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div v-for="(side, key) in { a: pair.a, b: pair.b }" :key="key" class="rounded-lg border border-neutral-200 p-4">
                            <Link :href="route('donors.show', side.id)" class="text-sm font-medium text-neutral-900 hover:text-brand-700">
                                {{ side.name }}
                            </Link>
                            <div class="mt-1 text-xs font-mono text-neutral-400">{{ side.donor_code }}</div>
                            <div class="mt-2 text-sm text-neutral-600">{{ side.primary_phone || '—' }}</div>
                            <div class="text-sm text-neutral-600">{{ side.email || '—' }}</div>
                            <div class="mt-3">
                                <PrimaryButton
                                    @click="merge(side.id, key === 'a' ? pair.b.id : pair.a.id)"
                                >
                                    {{ t('donors.duplicates.merge_into') }}
                                </PrimaryButton>
                            </div>
                        </div>
                    </div>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
