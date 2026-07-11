<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import GiveCard from '@/Components/UI/GiveCard.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import ProgressBar from '@/Components/UI/ProgressBar.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    campaign: { type: Object, required: true },
    giveUrl: { type: String, default: '' },
    giveQrUrl: { type: String, default: '' },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => `${props.campaign.currency} ` + Number(v ?? 0).toLocaleString();
</script>

<template>
    <AppLayout :title="campaign.title">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ campaign.title }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="campaign.title" :subtitle="campaign.code">
                <template #actions>
                    <Link :href="route('campaigns.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <Link v-if="can('manage_projects')" :href="route('projects.create', { campaign: campaign.id })">
                        <SecondaryButton>{{ t('projects.create_title') }}</SecondaryButton>
                    </Link>
                    <Link v-if="can('manage_campaigns')" :href="route('campaigns.edit', campaign.id)">
                        <PrimaryButton>{{ t('common.actions.edit') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="campaign.type.color" :label="campaign.type.label" />
                <Badge :color="campaign.status.color" :label="campaign.status.label" />
                <Badge v-if="campaign.is_restricted" color="red" :label="t('campaigns.fields.is_restricted')" />
                <Badge v-if="campaign.fund" color="indigo" :label="campaign.fund" />
            </div>

            <!-- Progress -->
            <div class="mt-6 rounded-[10px] border border-neutral-150 bg-white shadow-card p-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                    <div>
                        <div class="text-xs text-neutral-500">{{ t('campaigns.fields.total_received') }}</div>
                        <div class="mt-1 text-2xl font-semibold text-success-700">{{ money(campaign.total_received) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-neutral-500">{{ t('campaigns.fields.total_pledged') }}</div>
                        <div class="mt-1 text-2xl font-semibold text-warning-700">{{ money(campaign.total_pledged) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-neutral-500">{{ t('campaigns.fields.target_amount') }}</div>
                        <div class="mt-1 text-2xl font-semibold text-neutral-900">{{ money(campaign.target_amount) }}</div>
                    </div>
                </div>
                <ProgressBar :percent="campaign.progress" />
                <div class="mt-1 text-right text-sm font-medium text-neutral-600">{{ campaign.progress }}%</div>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <!-- Projects -->
                    <Card :title="t('campaigns.sections.projects')">
                        <EmptyState v-if="campaign.projects.length === 0" :title="t('projects.empty')" />
                        <ul class="divide-y divide-neutral-100">
                            <li
                                v-for="p in campaign.projects"
                                :key="p.id"
                                class="py-3 hover:bg-neutral-50 cursor-pointer -mx-2 px-2 rounded"
                                @click="router.visit(route('projects.show', p.id))"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <div class="text-sm font-medium text-neutral-900">{{ p.name }}</div>
                                    <Badge :color="p.milestone.color" :label="p.milestone.label" />
                                </div>
                                <div class="mt-2 flex items-center gap-3">
                                    <div class="flex-1"><ProgressBar :percent="p.milestone_progress" color="blue" /></div>
                                    <div class="text-xs text-neutral-500 whitespace-nowrap">
                                        {{ money(p.funded) }} / {{ money(p.budget) }}
                                    </div>
                                </div>
                            </li>
                        </ul>
                    </Card>

                    <!-- Recent donations -->
                    <Card :title="t('campaigns.sections.recent_donations')">
                        <EmptyState v-if="campaign.donations.length === 0" :title="t('donations.ledger.empty')" />
                        <table v-else class="min-w-full divide-y divide-neutral-150">
                            <tbody class="divide-y divide-neutral-100">
                                <tr
                                    v-for="d in campaign.donations"
                                    :key="d.id"
                                    class="text-sm hover:bg-neutral-50 cursor-pointer"
                                    @click="router.visit(route('donations.show', d.id))"
                                >
                                    <td class="py-2 pr-4 font-mono text-neutral-500">{{ d.donation_code }}</td>
                                    <td class="py-2 pr-4 text-neutral-900">{{ d.donor ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap text-neutral-900">{{ money(d.amount) }}</td>
                                    <td class="py-2 pr-4"><Badge :color="d.status.color" :label="d.status.label" /></td>
                                    <td class="py-2 text-neutral-500">{{ $fd(d.paid_at) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>
                </div>

                <div class="space-y-6">
                    <Card :title="t('common.labels.details')">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('campaigns.fields.manager') }}</dt>
                                <dd class="text-neutral-900">{{ campaign.manager ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('campaigns.fields.start_date') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(campaign.start_date) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('campaigns.fields.end_date') }}</dt>
                                <dd class="text-neutral-900">{{ $fd(campaign.end_date) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('campaigns.fields.is_public') }}</dt>
                                <dd><Badge :color="campaign.is_public ? 'emerald' : 'gray'" :label="campaign.is_public ? t('common.labels.yes') : t('common.labels.no')" /></dd>
                            </div>
                        </dl>
                        <div v-if="campaign.description" class="mt-4 border-t border-neutral-100 pt-3 text-sm text-neutral-700 whitespace-pre-line">
                            {{ campaign.description }}
                        </div>
                    </Card>

                    <GiveCard :give-url="giveUrl" :qr-url="giveQrUrl" />
                </div>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
