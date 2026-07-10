<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
    prefill: { type: Object, default: null },
});

const { t } = useI18n();

const form = useForm({
    donor_id: props.prefill?.donor_id ?? null,
    donor_name: props.prefill?.donor_name ?? '',
    phone: props.prefill?.phone ?? '',
    email: props.prefill?.email ?? '',
    amount: '',
    currency: 'TZS',
    purpose: props.options.purposes[0].value,
    is_pledge: false,
    payment_method: null,
    recognition_preference: props.options.recognitionPreferences[0].value,
    dedication: '',
    consent: false,
});

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';
const submit = () => form.post(route('donation-forms.store'));
</script>

<template>
    <AppLayout :title="t('donations.form.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donations.form.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('donations.form.title')" :subtitle="t('donations.form.subtitle')">
                <template #actions>
                    <Link :href="route('donation-forms.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6 space-y-6" @submit.prevent="submit">
                <Card :title="t('donations.fields.donor')">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <InputLabel :value="t('donations.fields.donor_name')" />
                            <TextInput v-model="form.donor_name" type="text" class="mt-1 block w-full" />
                            <InputError :message="form.errors.donor_name" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.fields.phone')" />
                            <TextInput v-model="form.phone" type="text" class="mt-1 block w-full" />
                            <InputError :message="form.errors.phone" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.fields.email')" />
                            <TextInput v-model="form.email" type="email" class="mt-1 block w-full" />
                            <InputError :message="form.errors.email" class="mt-1" />
                        </div>
                    </div>
                </Card>

                <Card :title="t('donations.form.title')">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <InputLabel :value="t('donations.fields.amount')" />
                            <div class="mt-1 flex">
                                <span class="inline-flex items-center rounded-l-md border border-r-0 border-neutral-300 px-3 text-sm text-neutral-500 bg-neutral-50">{{ form.currency }}</span>
                                <TextInput v-model="form.amount" type="number" step="0.01" min="1" class="block w-full rounded-l-none" />
                            </div>
                            <InputError :message="form.errors.amount" class="mt-1" />
                        </div>
                        <div>
                            <InputLabel :value="t('donations.fields.purpose')" />
                            <select v-model.number="form.purpose" :class="selectClass">
                                <option v-for="o in options.purposes" :key="o.value" :value="o.value">{{ o.label }}</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel :value="t('donations.fields.gift_type')" />
                            <select v-model="form.is_pledge" :class="selectClass">
                                <option :value="false">{{ t('donations.gift_type.one_time') }}</option>
                                <option :value="true">{{ t('donations.gift_type.pledge') }}</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel :value="t('donations.fields.payment_method')" />
                            <select v-model.number="form.payment_method" :class="selectClass">
                                <option :value="null">—</option>
                                <option v-for="o in options.channels" :key="o.value" :value="o.value">{{ o.label }}</option>
                            </select>
                        </div>
                        <div>
                            <InputLabel :value="t('donations.fields.recognition')" />
                            <select v-model.number="form.recognition_preference" :class="selectClass">
                                <option v-for="o in options.recognitionPreferences" :key="o.value" :value="o.value">{{ o.label }}</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <InputLabel :value="t('donations.fields.dedication')" />
                            <TextInput v-model="form.dedication" type="text" class="mt-1 block w-full" :placeholder="t('donations.fields.dedication_placeholder')" />
                        </div>
                    </div>
                    <label class="mt-4 inline-flex items-center gap-2 text-sm text-neutral-700">
                        <input v-model="form.consent" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                        {{ t('donations.fields.consent') }}
                    </label>
                </Card>

                <div class="flex items-center justify-end gap-3">
                    <Link :href="route('donation-forms.index')"><SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton></Link>
                    <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">{{ t('common.actions.save') }}</PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
