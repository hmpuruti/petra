<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CampaignForm from '@/Components/Campaigns/CampaignForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    title: '',
    description: '',
    type: props.options.types[0].value,
    status: props.options.statuses[0].value,
    target_amount: '',
    start_date: '',
    end_date: '',
    is_public: false,
    is_restricted: false,
    fund_id: null,
    manager_id: null,
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
    })).post(route('campaigns.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('campaigns.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('campaigns.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('campaigns.create_title')" :subtitle="t('campaigns.index_subtitle')">
                <template #actions>
                    <Link :href="route('campaigns.index')">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <CampaignForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('campaigns.index')">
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
