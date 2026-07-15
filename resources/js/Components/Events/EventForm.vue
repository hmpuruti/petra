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
    <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
        <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('events.singular') }}</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <InputLabel :value="t('events.fields.name')" />
                <TextInput v-model="form.name" type="text" class="mt-1 block w-full" />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('events.fields.event_date')" />
                <TextInput v-model="form.event_date" type="date" class="mt-1 block w-full" />
                <InputError :message="form.errors.event_date" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('events.fields.venue')" />
                <TextInput v-model="form.venue" type="text" class="mt-1 block w-full" />
            </div>
            <div v-if="!creating">
                <InputLabel :value="t('events.fields.status')" />
                <Select v-model="form.status" class="mt-1" :options="options.statuses" />
            </div>
            <div>
                <InputLabel :value="t('events.fields.target_amount')" />
                <div class="mt-1 flex">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                    <CurrencyInput v-model="form.target_amount" min="0" :error="!!form.errors.target_amount" class="block w-full rounded-l-none" />
                </div>
            </div>
            <div>
                <InputLabel :value="t('events.fields.campaign')" />
                <Select
                    v-model="form.campaign_id"
                    class="mt-1"
                    option-value="id"
                    option-label="title"
                    :options="[{ id: null, title: '—' }, ...options.campaigns]"
                />
            </div>
            <div>
                <InputLabel :value="t('events.fields.manager')" />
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
                    <input v-model="form.is_ticketed" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                    {{ t('events.fields.is_ticketed') }}
                </label>
            </div>
            <div v-if="form.is_ticketed">
                <InputLabel :value="t('events.fields.ticket_price')" />
                <div class="mt-1 flex">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                    <CurrencyInput v-model="form.ticket_price" min="0" :error="!!form.errors.ticket_price" class="block w-full rounded-l-none" />
                </div>
            </div>
            <div class="sm:col-span-2">
                <InputLabel :value="t('events.fields.description')" />
                <textarea v-model="form.description" rows="3" :class="selectClass"></textarea>
            </div>
        </div>
    </div>
</template>
