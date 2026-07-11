<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/UI/Badge.vue';
import DonorForm from '@/Components/Donors/DonorForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
});

const { t } = useI18n();
const page = usePage();

const form = useForm({
    type: props.options.types[0].value,
    status: props.options.statuses[0].value,
    name: '',
    org_name: '',
    salutation: '',
    primary_phone: '',
    email: '',
    bank_account: '',
    address: '',
    country: 'Tanzania',
    language: props.options.languages[0].value,
    recognition_preference: props.options.recognitionPreferences[0].value,
    relationship_owner_id: null,
    consent_sms: false,
    consent_whatsapp: false,
    consent_email: false,
    consent_newsletter: false,
    consent_public_recognition: false,
    notes: '',
    tag_ids: [],
    contacts: [],
    confirmed_duplicate: false,
});

const duplicates = computed(() => page.props.flash?.duplicateCandidates || []);

const submit = (confirmedDuplicate = false) => {
    form.confirmed_duplicate = confirmedDuplicate;
    form.post(route('donors.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('donors.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donors.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('donors.create_title')" :subtitle="t('donors.index_subtitle')">
                <template #actions>
                    <Link :href="route('donors.index')">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <!-- Duplicate warning -->
            <div v-if="duplicates.length" class="mt-6 rounded-lg border border-warning-500/40 bg-warning-50 p-4">
                <p class="text-sm font-semibold text-warning-700">{{ t('donors.duplicates.existing_title') }}</p>
                <p class="mt-1 text-sm text-warning-700/90">{{ t('donors.duplicates.existing_help') }}</p>

                <ul class="mt-3 space-y-2">
                    <li
                        v-for="d in duplicates"
                        :key="d.donor.id"
                        class="flex flex-col gap-2 rounded-md border border-warning-500/30 bg-white p-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a
                                    :href="route('donors.show', d.donor.id)"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-medium text-neutral-800 underline"
                                    :title="t('donors.duplicates.open_in_new_tab')"
                                >
                                    {{ d.donor.name }}
                                </a>
                                <span class="text-xs font-medium text-neutral-500">{{ d.donor.donor_code }}</span>
                            </div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-neutral-500">
                                <span v-if="d.donor.primary_phone">{{ d.donor.primary_phone }}</span>
                                <Badge v-for="reason in d.reasons" :key="reason" color="amber" :label="reason" />
                            </div>
                        </div>
                        <div class="shrink-0">
                            <Link :href="route('donors.show', d.donor.id)">
                                <SecondaryButton type="button">{{ t('donors.duplicates.use_existing') }}</SecondaryButton>
                            </Link>
                        </div>
                    </li>
                </ul>

                <div class="mt-3 flex justify-end">
                    <PrimaryButton :disabled="form.processing" @click="submit(true)">
                        {{ t('donors.duplicates.create_anyway') }}
                    </PrimaryButton>
                </div>
            </div>

            <form class="mt-6" @submit.prevent="submit(false)">
                <DonorForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('donors.index')">
                        <SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton>
                    </Link>
                    <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing">
                        {{ t('common.actions.save') }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
