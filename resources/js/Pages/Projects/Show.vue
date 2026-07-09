<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import Badge from '@/Components/UI/Badge.vue';
import ProgressBar from '@/Components/UI/ProgressBar.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    project: { type: Object, required: true },
    milestones: { type: Array, default: () => [] },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => 'TZS ' + Number(v ?? 0).toLocaleString();

const milestoneForm = useForm({ milestone: props.project.milestone_value });
const updateMilestone = () => {
    milestoneForm.post(route('projects.milestone', props.project.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="project.name">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ project.name }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="project.name" :subtitle="project.campaign ?? ''">
                <template #actions>
                    <Link :href="route('projects.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <Link v-if="can('manage_projects')" :href="route('projects.edit', project.id)">
                        <PrimaryButton>{{ t('common.actions.edit') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-3">
                <Badge :color="project.milestone.color" :label="project.milestone.label" />
            </div>

            <!-- Money summary -->
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
                <Card>
                    <div class="text-xs text-gray-500">{{ t('projects.fields.budget') }}</div>
                    <div class="mt-1 text-xl font-semibold text-gray-900">{{ money(project.budget) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-gray-500">{{ t('projects.fields.funded') }}</div>
                    <div class="mt-1 text-xl font-semibold text-emerald-700">{{ money(project.funded) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-gray-500">{{ t('projects.fields.spent') }}</div>
                    <div class="mt-1 text-xl font-semibold text-gray-900">{{ money(project.spent) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-gray-500">{{ t('projects.fields.gap') }}</div>
                    <div class="mt-1 text-xl font-semibold" :class="Number(project.gap) > 0 ? 'text-amber-700' : 'text-gray-900'">
                        {{ money(project.gap) }}
                    </div>
                </Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <!-- Milestone -->
                    <Card :title="t('projects.sections.milestone')">
                        <ProgressBar :percent="project.milestone_progress" color="blue" />
                        <div class="mt-1 text-right text-xs text-gray-500">{{ project.milestone_progress }}%</div>
                        <div v-if="can('manage_projects')" class="mt-4 flex items-end gap-2">
                            <div class="flex-1">
                                <select
                                    v-model.number="milestoneForm.milestone"
                                    class="block w-full rounded-md border-gray-300 focus:border-brand-500 focus:ring-brand-500 text-sm"
                                >
                                    <option v-for="o in milestones" :key="o.value" :value="o.value">{{ o.label }}</option>
                                </select>
                            </div>
                            <PrimaryButton :disabled="milestoneForm.processing" @click="updateMilestone">
                                {{ t('projects.actions.update_milestone') }}
                            </PrimaryButton>
                        </div>
                    </Card>

                    <!-- Donations -->
                    <Card :title="t('projects.sections.recent_donations')">
                        <p v-if="project.donations.length === 0" class="text-sm text-gray-400">{{ t('donations.ledger.empty') }}</p>
                        <table v-else class="min-w-full divide-y divide-gray-200">
                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="d in project.donations"
                                    :key="d.id"
                                    class="text-sm hover:bg-gray-50 cursor-pointer"
                                    @click="router.visit(route('donations.show', d.id))"
                                >
                                    <td class="py-2 pr-4 font-mono text-gray-500">{{ d.donation_code }}</td>
                                    <td class="py-2 pr-4 text-gray-900">{{ d.donor ?? '—' }}</td>
                                    <td class="py-2 pr-4 text-right text-gray-900">{{ money(d.amount) }}</td>
                                    <td class="py-2 pr-4"><Badge :color="d.status.color" :label="d.status.label" /></td>
                                    <td class="py-2 text-gray-500">{{ d.paid_at ?? '—' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>
                </div>

                <div class="space-y-6">
                    <Card :title="t('common.labels.details')">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-gray-500">{{ t('projects.fields.campaign') }}</dt>
                                <dd class="text-gray-900">{{ project.campaign ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">{{ t('projects.fields.manager') }}</dt>
                                <dd class="text-gray-900">{{ project.manager ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">{{ t('projects.fields.committed') }}</dt>
                                <dd class="text-gray-900">{{ money(project.committed) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">{{ t('projects.fields.start_date') }}</dt>
                                <dd class="text-gray-900">{{ project.start_date ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-gray-500">{{ t('projects.fields.end_date') }}</dt>
                                <dd class="text-gray-900">{{ project.end_date ?? '—' }}</dd>
                            </div>
                        </dl>
                        <div v-if="project.description" class="mt-4 border-t border-gray-100 pt-3 text-sm text-gray-700 whitespace-pre-line">
                            {{ project.description }}
                        </div>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
