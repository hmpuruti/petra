<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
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
                <select v-model.number="form.status" :class="selectClass">
                    <option v-for="o in options.statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>
            <div>
                <InputLabel :value="t('events.fields.target_amount')" />
                <div class="mt-1 flex">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                    <TextInput v-model="form.target_amount" type="number" step="0.01" min="0" class="block w-full rounded-l-none" />
                </div>
            </div>
            <div>
                <InputLabel :value="t('events.fields.campaign')" />
                <select v-model="form.campaign_id" :class="selectClass">
                    <option :value="null">—</option>
                    <option v-for="c in options.campaigns" :key="c.id" :value="c.id">{{ c.title }}</option>
                </select>
            </div>
            <div>
                <InputLabel :value="t('events.fields.manager')" />
                <select v-model="form.manager_id" :class="selectClass">
                    <option :value="null">—</option>
                    <option v-for="u in options.managers" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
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
                    <TextInput v-model="form.ticket_price" type="number" step="0.01" min="0" class="block w-full rounded-l-none" />
                </div>
            </div>
            <div class="sm:col-span-2">
                <InputLabel :value="t('events.fields.description')" />
                <textarea v-model="form.description" rows="3" :class="selectClass"></textarea>
            </div>
        </div>
    </div>
</template>
