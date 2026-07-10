<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/composables/useI18n';

defineProps({
    form: { type: Object, required: true },
    statuses: { type: Array, default: null },
});

const { t } = useI18n();
const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
</script>

<template>
    <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
        <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('volunteers.singular') }}</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <InputLabel :value="t('volunteers.fields.name')" />
                <TextInput v-model="form.name" type="text" class="mt-1 block w-full" />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('volunteers.fields.phone')" />
                <TextInput v-model="form.phone" type="text" class="mt-1 block w-full" />
                <InputError :message="form.errors.phone" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('volunteers.fields.email')" />
                <TextInput v-model="form.email" type="email" class="mt-1 block w-full" />
                <InputError :message="form.errors.email" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('volunteers.fields.emergency_contact')" />
                <TextInput v-model="form.emergency_contact" type="text" class="mt-1 block w-full" />
            </div>
            <div>
                <InputLabel :value="t('volunteers.fields.skills')" />
                <TextInput v-model="form.skills" type="text" class="mt-1 block w-full" :placeholder="t('volunteers.fields.skills_placeholder')" />
            </div>
            <div>
                <InputLabel :value="t('volunteers.fields.availability')" />
                <TextInput v-model="form.availability" type="text" class="mt-1 block w-full" :placeholder="t('volunteers.fields.availability_placeholder')" />
            </div>
            <div v-if="statuses">
                <InputLabel :value="t('volunteers.fields.status')" />
                <select v-model.number="form.status" :class="selectClass">
                    <option v-for="o in statuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
            </div>
            <div class="flex items-end pb-2">
                <label class="inline-flex items-center gap-2 text-sm text-neutral-700">
                    <input v-model="form.background_checked" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                    {{ t('volunteers.fields.background_checked') }}
                </label>
            </div>
            <div class="sm:col-span-2">
                <InputLabel :value="t('volunteers.fields.notes')" />
                <textarea v-model="form.notes" rows="2" :class="selectClass"></textarea>
            </div>
        </div>
    </div>
</template>
