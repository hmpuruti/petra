<script setup>
import { computed } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import Select from '@/Components/UI/Select.vue';
import SearchableSelect from '@/Components/UI/SearchableSelect.vue';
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

const donorOptions = computed(() =>
    props.options.donors.map((d) => ({
        id: d.id,
        name: `${d.name} (${d.donor_code})`,
        primary_phone: d.primary_phone,
        donor_code: d.donor_code,
        bank_account: d.bank_account,
    })));

defineExpose({ isScheduled });
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-lg border border-neutral-200 bg-white shadow-card p-5">
            <h3 class="text-sm font-semibold text-neutral-900 mb-4">{{ t('pledges.singular') }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <InputLabel :value="t('pledges.fields.donor')" />
                    <SearchableSelect
                        v-model="form.donor_id"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="donorOptions"
                        :search-keys="['donor_code', 'primary_phone', 'bank_account']"
                        :placeholder="t('pledges.fields.donor_search_placeholder')"
                        :allow-create="creating"
                    />
                    <InputError :message="form.errors.donor_id" class="mt-1" />
                    <InputError :message="form.errors.donor_name" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.type')" />
                    <Select v-model="form.type" class="mt-1" :options="options.types" />
                    <InputError :message="form.errors.type" class="mt-1" />
                </div>
                <div v-if="creating">
                    <InputLabel :value="t('pledges.fields.status')" />
                    <Select v-model="form.status" class="mt-1" :options="creatableStatuses" />
                    <InputError :message="form.errors.status" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.amount')" />
                    <div class="mt-1 flex">
                        <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">TZS</span>
                        <CurrencyInput v-model="form.amount" min="1" :error="!!form.errors.amount" class="block w-full rounded-l-none" />
                    </div>
                    <InputError :message="form.errors.amount" class="mt-1" />
                </div>
                <div>
                    <InputLabel :value="t('pledges.fields.payment_method')" />
                    <Select
                        v-model="form.payment_method"
                        class="mt-1"
                        :options="[{ value: null, label: '—' }, ...options.channels]"
                    />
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
                    <Select
                        v-model="form.assigned_to"
                        class="mt-1"
                        option-value="id"
                        option-label="name"
                        :options="[{ id: null, name: '—' }, ...options.owners]"
                    />
                </div>
                <div v-if="options.campaigns">
                    <InputLabel :value="t('campaigns.singular')" />
                    <Select
                        v-model="form.campaign_id"
                        class="mt-1"
                        option-value="id"
                        option-label="title"
                        :options="[{ id: null, title: '—' }, ...options.campaigns]"
                    />
                    <InputError :message="form.errors.campaign_id" class="mt-1" />
                </div>
                <div v-if="options.funds">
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
                    <Select
                        v-model="form.frequency"
                        class="mt-1"
                        :options="[
                            { value: 'weekly', label: t('pledges.schedule.frequencies.weekly') },
                            { value: 'monthly', label: t('pledges.schedule.frequencies.monthly') },
                            { value: 'quarterly', label: t('pledges.schedule.frequencies.quarterly') },
                            { value: 'annually', label: t('pledges.schedule.frequencies.annually') },
                        ]"
                    />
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
