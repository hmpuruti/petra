<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import GrantForm from '@/Components/Grants/GrantForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    title: '',
    funder_name: '',
    donor_id: null,
    amount_requested: '',
    amount_awarded: 0,
    fund_id: null,
    campaign_id: null,
    submission_deadline: '',
    start_date: '',
    end_date: '',
    purpose: '',
    compliance_notes: '',
    manager_id: null,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        submission_deadline: data.submission_deadline || null,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
    })).post(route('grants.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('grants.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('grants.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('grants.create_title')" :subtitle="t('grants.index_subtitle')">
                <template #actions>
                    <Link :href="route('grants.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <GrantForm :form="form" :options="options" creating />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('grants.index')">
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
