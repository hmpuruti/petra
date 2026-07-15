<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';

defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
    creating: { type: Boolean, default: false },
});

const { t } = useI18n();

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('grants.singular') }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <InputLabel :value="t('grants.fields.title')" />
                    <TextInput v-model="form.title" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.title" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.funder_name')" />
                    <TextInput v-model="form.funder_name" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.funder_name" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.funder_donor')" />
                    <Select
                        v-model="form.donor_id"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="[{ id: null, name: '—' }, ...options.funders.map((d) => ({ id: d.id, name: `${d.name} (${d.donor_code})` }))]"
                    />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.amount_requested')" />
                    <div class="mt-1 flex">
                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                        <CurrencyInput v-model="form.amount_requested" min="0" :error="!!form.errors.amount_requested" class="block w-full rounded-l-none" />
                    </div>
                    <InputError :message="form.errors.amount_requested" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.amount_awarded')" />
                    <div class="mt-1 flex">
                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                        <CurrencyInput v-model="form.amount_awarded" min="0" :error="!!form.errors.amount_awarded" class="block w-full rounded-l-none" />
                    </div>
                    <InputError :message="form.errors.amount_awarded" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.fund')" />
                    <Select
                        v-model="form.fund_id"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="[{ id: null, name: '—' }, ...options.funds]"
                    />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.campaign')" />
                    <Select
                        v-model="form.campaign_id"
                        class="mt-1"
                        option-value="id"
                        option-label="title"
                        :options="[{ id: null, title: '—' }, ...options.campaigns]"
                    />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.submission_deadline')" />
                    <TextInput v-model="form.submission_deadline" type="date" class="mt-1 block w-full" />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.manager')" />
                    <Select
                        v-model="form.manager_id"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="[{ id: null, name: '—' }, ...options.managers]"
                    />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.start_date')" />
                    <TextInput v-model="form.start_date" type="date" class="mt-1 block w-full" />
                </div>
                <div>
                    <InputLabel :value="t('grants.fields.end_date')" />
                    <TextInput v-model="form.end_date" type="date" class="mt-1 block w-full" />
                    <InputError :message="form.errors.end_date" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <InputLabel :value="t('grants.fields.purpose')" />
                    <textarea v-model="form.purpose" rows="3" :class="selectClass"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <InputLabel :value="t('grants.fields.compliance_notes')" />
                    <textarea v-model="form.compliance_notes" rows="2" :class="selectClass"></textarea>
                </div>
            </div>
        </div>
    </div>
</template>
