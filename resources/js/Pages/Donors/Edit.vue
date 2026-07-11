<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DonorForm from '@/Components/Donors/DonorForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    donor: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    type: props.donor.type.value,
    status: props.donor.status.value,
    name: props.donor.name,
    org_name: props.donor.org_name ?? '',
    salutation: props.donor.salutation ?? '',
    primary_phone: props.donor.primary_phone ?? '',
    email: props.donor.email ?? '',
    bank_account: props.donor.bank_account ?? '',
    address: props.donor.address ?? '',
    country: props.donor.country ?? 'Tanzania',
    language: props.donor.language.value,
    recognition_preference: props.donor.recognition_preference.value,
    relationship_owner_id: props.donor.relationship_owner_id,
    consent_sms: props.donor.consent_sms,
    consent_whatsapp: props.donor.consent_whatsapp,
    consent_email: props.donor.consent_email,
    consent_newsletter: props.donor.consent_newsletter,
    consent_public_recognition: props.donor.consent_public_recognition,
    notes: props.donor.notes ?? '',
    tag_ids: [...props.donor.tag_ids],
    contacts: props.donor.contacts.map((c) => ({
        type: c.type_value,
        label: c.label ?? '',
        value: c.value,
        is_primary: c.is_primary,
    })),
    force: true,
});

const submit = () => form.put(route('donors.update', props.donor.id), { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('donors.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donors.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="donor.name" :subtitle="donor.donor_code">
                <template #actions>
                    <Link :href="route('donors.show', donor.id)">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <DonorForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('donors.show', donor.id)">
                        <SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton>
                    </Link>
                    <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                        {{ t('common.actions.save_changes') }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
