<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    donor: { type: Object, required: true },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

const archive = () => {
    if (confirm(t('common.confirm.archive_body'))) {
        router.delete(route('donors.destroy', props.donor.id));
    }
};

const consent = [
    ['consent_sms', 'donors.consent.sms'],
    ['consent_whatsapp', 'donors.consent.whatsapp'],
    ['consent_email', 'donors.consent.email'],
    ['consent_newsletter', 'donors.consent.newsletter'],
    ['consent_public_recognition', 'donors.consent.public_recognition'],
];
</script>

<template>
    <AppLayout :title="donor.name">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ donor.name }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="donor.name" :subtitle="donor.donor_code">
                <template #actions>
                    <Link :href="route('donors.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <Link v-if="can('manage_donors')" :href="route('donation-forms.create', { donor: donor.id })">
                        <SecondaryButton>{{ t('donations.form.create_title') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('manage_donors')" :href="route('donors.edit', donor.id)">
                        <PrimaryButton>{{ t('common.actions.edit') }}</PrimaryButton>
                    </Link>
                    <DangerButton v-if="can('manage_donors')" @click="archive">{{ t('common.actions.archive') }}</DangerButton>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="donor.type.color" :label="donor.type.label" />
                <Badge :color="donor.status.color" :label="donor.status.label" />
                <Badge :color="donor.recognition_preference.color" :label="donor.recognition_preference.label" />
                <span v-for="tag in donor.tags" :key="tag.id"><Badge :color="tag.color || 'slate'" :label="tag.name" /></span>
            </div>

            <!-- Giving summary -->
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <Card><div class="text-xs text-neutral-500">{{ t('donors.fields.lifetime_value') }}</div><div class="mt-1 text-xl font-semibold text-neutral-900">{{ money(donor.lifetime_value) }}</div></Card>
                <Card><div class="text-xs text-neutral-500">{{ t('donors.fields.total_received') }}</div><div class="mt-1 text-xl font-semibold text-neutral-900">{{ money(donor.total_received) }}</div></Card>
                <Card><div class="text-xs text-neutral-500">{{ t('donors.fields.total_pledged') }}</div><div class="mt-1 text-xl font-semibold text-neutral-900">{{ money(donor.total_pledged) }}</div></Card>
                <Card><div class="text-xs text-neutral-500">{{ t('donors.fields.last_donation_at') }}</div><div class="mt-1 text-xl font-semibold text-neutral-900">{{ $fd(donor.last_donation_at) }}</div></Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Details -->
                <div class="lg:col-span-2 space-y-6">
                    <Card :title="t('donors.sections.identity')">
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                            <div v-if="donor.org_name"><dt class="text-neutral-500">{{ t('donors.fields.org_name') }}</dt><dd class="text-neutral-900">{{ donor.org_name }}</dd></div>
                            <div><dt class="text-neutral-500">{{ t('donors.fields.primary_phone') }}</dt><dd class="text-neutral-900">{{ donor.primary_phone || '—' }}</dd></div>
                            <div><dt class="text-neutral-500">{{ t('donors.fields.email') }}</dt><dd class="text-neutral-900">{{ donor.email || '—' }}</dd></div>
                            <div><dt class="text-neutral-500">{{ t('donors.fields.address') }}</dt><dd class="text-neutral-900">{{ donor.address || '—' }}</dd></div>
                            <div><dt class="text-neutral-500">{{ t('donors.fields.country') }}</dt><dd class="text-neutral-900">{{ donor.country || '—' }}</dd></div>
                            <div><dt class="text-neutral-500">{{ t('donors.fields.language') }}</dt><dd class="text-neutral-900">{{ donor.language.label }}</dd></div>
                            <div><dt class="text-neutral-500">{{ t('donors.fields.relationship_owner') }}</dt><dd class="text-neutral-900">{{ donor.owner || '—' }}</dd></div>
                        </dl>
                        <div v-if="donor.notes" class="mt-4 border-t border-neutral-100 pt-3">
                            <dt class="text-neutral-500 text-sm">{{ t('donors.fields.notes') }}</dt>
                            <dd class="text-neutral-900 text-sm whitespace-pre-line">{{ donor.notes }}</dd>
                        </div>
                    </Card>

                    <Card :title="t('donors.sections.contacts')">
                        <EmptyState v-if="donor.contacts.length === 0" :title="t('donors.contacts.empty')" />
                        <ul class="divide-y divide-neutral-100">
                            <li v-for="c in donor.contacts" :key="c.id" class="py-2 flex items-center justify-between text-sm">
                                <div>
                                    <span class="text-neutral-900">{{ c.value }}</span>
                                    <span v-if="c.label" class="text-neutral-400"> · {{ c.label }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <Badge :color="c.type.color || 'slate'" :label="c.type.label" />
                                    <Badge v-if="c.is_primary" color="emerald" :label="t('donors.contacts.is_primary')" />
                                </div>
                            </li>
                        </ul>
                    </Card>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <Card :title="t('donors.consent.title')">
                        <ul class="space-y-2 text-sm">
                            <li v-for="[field, key] in consent" :key="field" class="flex items-center justify-between">
                                <span class="text-neutral-600">{{ t(key) }}</span>
                                <Badge :color="donor[field] ? 'emerald' : 'gray'" :label="donor[field] ? t('common.labels.yes') : t('common.labels.no')" />
                            </li>
                        </ul>
                    </Card>

                    <Card :title="t('donors.sections.documents')">
                        <EmptyState v-if="donor.documents.length === 0" :title="t('common.labels.none')" />
                        <ul class="divide-y divide-neutral-100">
                            <li v-for="doc in donor.documents" :key="doc.id" class="py-2 text-sm text-neutral-700">{{ doc.name }}</li>
                        </ul>
                    </Card>
                </div>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
