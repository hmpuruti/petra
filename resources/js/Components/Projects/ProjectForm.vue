<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/composables/useI18n';

defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
</script>

<template>
    <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
        <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('projects.singular') }}</h3>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <InputLabel :value="t('projects.fields.name')" />
                <TextInput v-model="form.name" type="text" class="mt-1 block w-full" />
                <InputError :message="form.errors.name" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.campaign')" />
                <select v-model="form.campaign_id" :class="selectClass">
                    <option :value="null">—</option>
                    <option v-for="c in options.campaigns" :key="c.id" :value="c.id">{{ c.title }}</option>
                </select>
                <InputError :message="form.errors.campaign_id" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.milestone')" />
                <select v-model.number="form.milestone" :class="selectClass">
                    <option v-for="o in options.milestones" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
                <InputError :message="form.errors.milestone" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.budget')" />
                <div class="mt-1 flex">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                    <TextInput v-model="form.budget" type="number" step="0.01" min="0" class="block w-full rounded-l-none" />
                </div>
                <InputError :message="form.errors.budget" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.manager')" />
                <select v-model="form.manager_id" :class="selectClass">
                    <option :value="null">—</option>
                    <option v-for="u in options.managers" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
            </div>
            <div>
                <InputLabel :value="t('projects.fields.spent')" />
                <div class="mt-1 flex">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                    <TextInput v-model="form.spent" type="number" step="0.01" min="0" class="block w-full rounded-l-none" />
                </div>
                <InputError :message="form.errors.spent" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.committed')" />
                <div class="mt-1 flex">
                    <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                    <TextInput v-model="form.committed" type="number" step="0.01" min="0" class="block w-full rounded-l-none" />
                </div>
                <InputError :message="form.errors.committed" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.start_date')" />
                <TextInput v-model="form.start_date" type="date" class="mt-1 block w-full" />
                <InputError :message="form.errors.start_date" class="mt-1" />
            </div>
            <div>
                <InputLabel :value="t('projects.fields.end_date')" />
                <TextInput v-model="form.end_date" type="date" class="mt-1 block w-full" />
                <InputError :message="form.errors.end_date" class="mt-1" />
            </div>
            <div class="sm:col-span-2">
                <InputLabel :value="t('projects.fields.description')" />
                <textarea v-model="form.description" rows="3" :class="selectClass"></textarea>
                <InputError :message="form.errors.description" class="mt-1" />
            </div>
        </div>
    </div>
</template>
