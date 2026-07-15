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
});

const { t } = useI18n();

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('campaigns.singular') }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <InputLabel :value="t('campaigns.fields.title')" />
                    <TextInput v-model="form.title" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.title" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.type')" />
                    <Select v-model="form.type" class="mt-1" :options="options.types" />
                    <InputError :message="form.errors.type" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.status')" />
                    <Select v-model="form.status" class="mt-1" :options="options.statuses" />
                    <InputError :message="form.errors.status" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.target_amount')" />
                    <div class="mt-1 flex">
                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                        <CurrencyInput v-model="form.target_amount" min="0" :error="!!form.errors.target_amount" class="block w-full rounded-l-none" />
                    </div>
                    <InputError :message="form.errors.target_amount" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.fund')" />
                    <Select
                        v-model="form.fund_id"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="[{ id: null, name: '—' }, ...options.funds]"
                    />
                    <InputError :message="form.errors.fund_id" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.start_date')" />
                    <TextInput v-model="form.start_date" type="date" class="mt-1 block w-full" />
                    <InputError :message="form.errors.start_date" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.end_date')" />
                    <TextInput v-model="form.end_date" type="date" class="mt-1 block w-full" />
                    <InputError :message="form.errors.end_date" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('campaigns.fields.manager')" />
                    <Select
                        v-model="form.manager_id"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="[{ id: null, name: '—' }, ...options.managers]"
                    />
                </div>
                <div class="flex items-end gap-4 pb-2">
                    <label class="inline-flex items-center gap-2 text-sm text-neutral-700">
                        <input v-model="form.is_public" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                        {{ t('campaigns.fields.is_public') }}
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-neutral-700">
                        <input v-model="form.is_restricted" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                        {{ t('campaigns.fields.is_restricted') }}
                    </label>
                </div>
                <div class="sm:col-span-2">
                    <InputLabel :value="t('campaigns.fields.description')" />
                    <textarea v-model="form.description" rows="4" :class="selectClass"></textarea>
                    <InputError :message="form.errors.description" class="mt-1" />
                </div>
            </div>
        </div>
    </div>
</template>
