<script setup>
import { computed } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
    prefillDonorId: { type: Number, default: null },
});

const { t } = useI18n();

const form = useForm({
    donor_id: props.prefillDonorId,
    category: props.options.categories[0].value,
    item_name: '',
    description: '',
    quantity: 1,
    unit: '',
    condition: props.options.conditions[1]?.value ?? props.options.conditions[0].value,
    estimated_value: '',
    date_promised: new Date().toISOString().slice(0, 10),
    date_received: '',
    storage_location: '',
    campaign_id: null,
    fund_id: null,
    project_id: null,
    notes: '',
});

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';

const availableProjects = computed(() =>
    props.options.projects.filter((p) => !form.campaign_id || !p.campaign_id || p.campaign_id === form.campaign_id));

const donorOptions = computed(() => [
    { id: null, name: '—' },
    ...props.options.donors.map((d) => ({ id: d.id, name: `${d.name} (${d.donor_code})` })),
]);

const submit = () => {
    form.transform((data) => ({
        ...data,
        date_promised: data.date_promised || null,
        date_received: data.date_received || null,
    })).post(route('in-kind.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('inkind.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('inkind.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('inkind.create_title')" :subtitle="t('inkind.index_subtitle')">
                <template #actions>
                    <Link :href="route('in-kind.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6 space-y-6" @submit.prevent="submit">
                <Card :title="t('inkind.singular')">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <InputLabel :value="t('inkind.fields.donor')" />
                            <Select
                                v-model="form.donor_id"
                                class="mt-1"
                                option-value="id"
                                option-label="name"
                                :options="donorOptions"
                            />
                            <InputError :message="form.errors.donor_id" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.item_name')" />
                            <TextInput v-model="form.item_name" type="text" class="mt-1 block w-full" />
                            <InputError :message="form.errors.item_name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.category')" />
                            <Select v-model="form.category" class="mt-1" :options="options.categories" />
                            <InputError :message="form.errors.category" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.quantity')" />
                            <TextInput v-model="form.quantity" type="number" step="0.01" min="0.01" class="mt-1 block w-full" />
                            <InputError :message="form.errors.quantity" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.unit')" />
                            <TextInput v-model="form.unit" type="text" class="mt-1 block w-full" :placeholder="t('inkind.fields.unit_placeholder')" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.condition')" />
                            <Select v-model="form.condition" class="mt-1" :options="options.conditions" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.estimated_value')" />
                            <div class="mt-1 flex">
                                <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                                <CurrencyInput v-model="form.estimated_value" min="0" :error="!!form.errors.estimated_value" class="block w-full rounded-l-none" />
                            </div>
                            <InputError :message="form.errors.estimated_value" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.date_promised')" />
                            <TextInput v-model="form.date_promised" type="date" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.date_received')" />
                            <TextInput v-model="form.date_received" type="date" class="mt-1 block w-full" />
                            <InputError :message="form.errors.date_received" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.storage_location')" />
                            <TextInput v-model="form.storage_location" type="text" class="mt-1 block w-full" />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.campaign')" />
                            <Select
                                v-model="form.campaign_id"
                                class="mt-1"
                                option-value="id"
                                option-label="title"
                                :options="[{ id: null, title: '—' }, ...options.campaigns]"
                            />
                        </div>
                        <div>
                            <InputLabel :value="t('inkind.fields.project')" />
                            <Select
                                v-model="form.project_id"
                                class="mt-1"
                                option-value="id"
                                option-label="name"
                                :options="[{ id: null, name: '—' }, ...availableProjects]"
                            />
                        </div>
                        <div class="sm:col-span-2">
                            <InputLabel :value="t('inkind.fields.description')" />
                            <textarea v-model="form.description" rows="2" :class="selectClass"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <InputLabel :value="t('inkind.fields.notes')" />
                            <textarea v-model="form.notes" rows="2" :class="selectClass"></textarea>
                        </div>
                    </div>
                </Card>

                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('in-kind.index')">
                        <SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton>
                    </Link>
                    <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                        {{ t('common.actions.save') }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
