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
    force: false,
});

const duplicates = computed(() => page.props.flash?.duplicateCandidates || []);

const submit = (force = false) => {
    form.force = force;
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
                <p class="text-sm font-semibold text-warning-700">{{ t('donors.duplicates.warning') }}</p>
                <ul class="mt-2 space-y-1">
                    <li v-for="d in duplicates" :key="d.donor.id" class="flex items-center gap-2 text-sm text-warning-700">
                        <Link :href="route('donors.show', d.donor.id)" class="font-medium underline">
                            {{ d.donor.name }} ({{ d.donor.donor_code }})
                        </Link>
                        <span class="text-warning-700">· {{ d.reasons.join(', ') }}</span>
                        <Badge color="amber" :label="`${d.confidence}%`" />
                    </li>
                </ul>
                <div class="mt-3">
                    <PrimaryButton :disabled="form.processing" @click="submit(true)">
                        {{ t('donors.duplicates.save_anyway') }}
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
