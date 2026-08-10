<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    volunteer: { type: Object, required: true },
    events: { type: Array, default: () => [] },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const showAddAssignment = ref(false);
const assignmentForm = useForm({
    event_id: null,
    role_label: '',
    assigned_date: new Date().toISOString().slice(0, 10),
    hours: 0,
    notes: '',
});
const submitAssignment = () => {
    assignmentForm.post(route('volunteers.assignments.store', props.volunteer.id), {
        preserveScroll: true,
        onSuccess: () => { assignmentForm.reset(); showAddAssignment.value = false; },
    });
};

const convert = () => router.post(route('volunteers.convert', props.volunteer.id), {}, { preserveScroll: true });
</script>

<template>
    <AppLayout :title="volunteer.name">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ volunteer.name }}</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="volunteer.name" :subtitle="volunteer.code">
                <template #actions>
                    <Link :href="route('volunteers.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <Link v-if="can('manage_tasks')" :href="route('volunteers.edit', volunteer.id)">
                        <PrimaryButton>{{ t('common.actions.edit') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="volunteer.status.color" :label="volunteer.status.label" />
                <Badge v-if="volunteer.background_checked" color="blue" :label="t('volunteers.fields.background_checked')" />
            </div>

            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('volunteers.fields.total_hours') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-neutral-900">{{ Number(volunteer.total_hours).toLocaleString() }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('volunteers.fields.skills') }}</div>
                    <div class="mt-1 text-sm font-medium text-neutral-900">{{ volunteer.skills ?? '—' }}</div>
                    <div class="mt-1 text-xs text-neutral-500">{{ volunteer.availability ?? '' }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('volunteers.fields.linked_donor') }}</div>
                    <div class="mt-1">
                        <Link
                            v-if="volunteer.donor_id"
                            :href="route('donors.show', volunteer.donor_id)"
                            class="text-sm font-medium text-brand-700 underline"
                        >
                            {{ volunteer.donor }} ({{ volunteer.donor_code }})
                        </Link>
                        <template v-else>
                            <span class="text-sm text-neutral-400">—</span>
                            <div v-if="can('manage_donors')" class="mt-2">
                                <SecondaryButton @click="convert">{{ t('volunteers.convert.action') }}</SecondaryButton>
                                <p class="mt-1 text-xs text-neutral-500">{{ t('volunteers.convert.help') }}</p>
                            </div>
                        </template>
                    </div>
                </Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2">
                    <Card :title="t('volunteers.assignments.title')">
                        <template #headerActions>
                            <button
                                v-if="can('manage_tasks')"
                                class="text-sm font-medium text-brand-700 hover:text-brand-800"
                                @click="showAddAssignment = !showAddAssignment"
                            >
                                + {{ t('volunteers.assignments.add') }}
                            </button>
                        </template>

                        <div v-if="showAddAssignment" class="mb-4 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <InputLabel :value="t('volunteers.assignments.event')" />
                                    <Select
                                        v-model="assignmentForm.event_id"
                                        class="mt-1"
                                        option-value="id"
                                        option-label="name"
                                        :options="[{ id: null, name: '—' }, ...events]"
                                    />
                                </div>
                                <div>
                                    <InputLabel :value="t('volunteers.assignments.role')" />
                                    <TextInput v-model="assignmentForm.role_label" type="text" class="mt-1 block w-full" />
                                    <InputError :message="assignmentForm.errors.role_label" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel :value="t('volunteers.assignments.date')" />
                                    <TextInput v-model="assignmentForm.assigned_date" type="date" class="mt-1 block w-full" />
                                </div>
                                <div>
                                    <InputLabel :value="t('volunteers.assignments.hours')" />
                                    <TextInput v-model.number="assignmentForm.hours" type="number" step="0.5" min="0" class="mt-1 block w-full" />
                                </div>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <PrimaryButton :disabled="assignmentForm.processing" @click="submitAssignment">
                                    {{ t('common.actions.add') }}
                                </PrimaryButton>
                                <SecondaryButton @click="showAddAssignment = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                            </div>
                        </div>

                        <EmptyState v-if="volunteer.assignments.length === 0" :title="t('volunteers.assignments.empty')" />
                        <table v-else class="min-w-full divide-y divide-neutral-150 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                                    <th class="py-2 pr-4">{{ t('volunteers.assignments.date') }}</th>
                                    <th class="py-2 pr-4">{{ t('volunteers.assignments.event') }}</th>
                                    <th class="py-2 pr-4">{{ t('volunteers.assignments.role') }}</th>
                                    <th class="py-2 text-right tabular-nums whitespace-nowrap">{{ t('volunteers.assignments.hours') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-100">
                                <tr v-for="a in volunteer.assignments" :key="a.id">
                                    <td class="py-2 pr-4 text-neutral-600">{{ $fd(a.assigned_date) }}</td>
                                    <td class="py-2 pr-4">
                                        <Link v-if="a.event_id" :href="route('events.show', a.event_id)" class="text-brand-700 underline">
                                            {{ a.event }}
                                        </Link>
                                        <span v-else class="text-neutral-400">—</span>
                                    </td>
                                    <td class="py-2 pr-4 text-neutral-900">{{ a.role_label }}</td>
                                    <td class="py-2 text-right tabular-nums whitespace-nowrap text-neutral-900">{{ Number(a.hours).toLocaleString() }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>
                </div>

                <div class="space-y-6">
                    <Card :title="t('common.labels.details')">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('volunteers.fields.phone') }}</dt>
                                <dd class="text-neutral-900">{{ volunteer.phone ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('volunteers.fields.email') }}</dt>
                                <dd class="text-neutral-900">{{ volunteer.email ?? '—' }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-neutral-500">{{ t('volunteers.fields.emergency_contact') }}</dt>
                                <dd class="text-neutral-900">{{ volunteer.emergency_contact ?? '—' }}</dd>
                            </div>
                        </dl>
                        <div v-if="volunteer.notes" class="mt-4 border-t border-neutral-100 pt-3 text-sm text-neutral-700 whitespace-pre-line">
                            {{ volunteer.notes }}
                        </div>
                    </Card>
                </div>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
