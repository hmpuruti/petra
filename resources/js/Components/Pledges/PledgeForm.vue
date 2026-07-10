<script setup>
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    form: { type: Object, required: true },
    options: { type: Object, required: true },
    creating: { type: Boolean, default: false },
});

const { t } = useI18n();

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';

const SCHEDULED_TYPES = ['Installment', 'Monthly', 'Annual'];
const isScheduled = computed(() => {
    const selected = props.options.types.find((o) => o.value === props.form.type);
    return !!selected && SCHEDULED_TYPES.includes(selected.name);
});

const creatableStatuses = computed(() =>
    props.options.statuses.filter((o) => ['Draft', 'Confirmed'].includes(o.name)));

defineExpose({ isScheduled });
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('pledges.singular') }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <InputLabel :value="t('pledges.fields.donor')" />
                    <select v-model="form.donor_id" :class="selectClass">
                        <option :value="null" disabled>—</option>
                        <option v-for="d in options.donors" :key="d.id" :value="d.id">
                            {{ d.name }} ({{ d.donor_code }})
                        </option>
                    </select>
                    <InputError :message="form.errors.donor_id" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.type')" />
                    <select v-model.number="form.type" :class="selectClass">
                        <option v-for="o in options.types" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                    <InputError :message="form.errors.type" class="mt-1" />
                </div>
                <div v-if="creating">
                    <InputLabel :value="t('pledges.fields.status')" />
                    <select v-model.number="form.status" :class="selectClass">
                        <option v-for="o in creatableStatuses" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                    <InputError :message="form.errors.status" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.amount')" />
                    <div class="mt-1 flex">
                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                        <TextInput v-model="form.amount" type="number" step="0.01" min="1" class="block w-full rounded-l-none" />
                    </div>
                    <InputError :message="form.errors.amount" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.payment_method')" />
                    <select v-model.number="form.payment_method" :class="selectClass">
                        <option :value="null">—</option>
                        <option v-for="o in options.channels" :key="o.value" :value="o.value">{{ o.label }}</option>
                    </select>
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.pledged_date')" />
                    <TextInput v-model="form.pledged_date" type="date" class="mt-1 block w-full" />
                    <InputError :message="form.errors.pledged_date" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.expected_date')" />
                    <TextInput v-model="form.expected_date" type="date" class="mt-1 block w-full" />
                    <InputError :message="form.errors.expected_date" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.assigned_to')" />
                    <select v-model="form.assigned_to" :class="selectClass">
                        <option :value="null">—</option>
                        <option v-for="u in options.owners" :key="u.id" :value="u.id">{{ u.name }}</option>
                    </select>
                </div>
                <div v-if="options.campaigns">
                    <InputLabel :value="t('campaigns.singular')" />
                    <select v-model="form.campaign_id" :class="selectClass">
                        <option :value="null">—</option>
                        <option v-for="c in options.campaigns" :key="c.id" :value="c.id">{{ c.title }}</option>
                    </select>
                    <InputError :message="form.errors.campaign_id" class="mt-1" />
                </div>
                <div v-if="options.funds">
                    <InputLabel :value="t('campaigns.fields.fund')" />
                    <select v-model="form.fund_id" :class="selectClass">
                        <option :value="null">—</option>
                        <option v-for="f in options.funds" :key="f.id" :value="f.id">{{ f.name }}</option>
                    </select>
                    <InputError :message="form.errors.fund_id" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.reminder_pref')" />
                    <TextInput v-model="form.reminder_pref" type="text" class="mt-1 block w-full" placeholder="e.g. SMS, 3 days before" />
                </div>
                <div class="sm:col-span-2">
                    <InputLabel :value="t('pledges.fields.notes')" />
                    <textarea v-model="form.notes" rows="3" :class="selectClass"></textarea>
                </div>
            </div>
        </div>

        <!-- Installment schedule (creation only, scheduled types) -->
        <div v-if="creating && isScheduled" class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-1">{{ t('pledges.schedule.title') }}</h3>
            <p class="text-xs text-neutral-500 mb-4">{{ t('pledges.schedule.generate_help') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <InputLabel :value="t('pledges.schedule.installments')" />
                    <TextInput v-model.number="form.installments" type="number" min="1" max="120" class="mt-1 block w-full" />
                    <InputError :message="form.errors.installments" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.schedule.frequency')" />
                    <select v-model="form.frequency" :class="selectClass">
                        <option value="weekly">{{ t('pledges.schedule.frequencies.weekly') }}</option>
                        <option value="monthly">{{ t('pledges.schedule.frequencies.monthly') }}</option>
                        <option value="quarterly">{{ t('pledges.schedule.frequencies.quarterly') }}</option>
                        <option value="annually">{{ t('pledges.schedule.frequencies.annually') }}</option>
                    </select>
                </div>
                <div>
                    <InputLabel :value="t('pledges.schedule.first_due_date')" />
                    <TextInput v-model="form.first_due_date" type="date" class="mt-1 block w-full" />
                    <InputError :message="form.errors.first_due_date" class="mt-1" />
                </div>
            </div>
        </div>
    </div>
</template>
