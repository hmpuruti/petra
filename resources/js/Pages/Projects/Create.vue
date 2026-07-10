<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import ProjectForm from '@/Components/Projects/ProjectForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
    prefillCampaignId: { type: Number, default: null },
});

const { t } = useI18n();

const form = useForm({
    campaign_id: props.prefillCampaignId,
    name: '',
    description: '',
    budget: '',
    spent: 0,
    committed: 0,
    milestone: props.options.milestones[0].value,
    manager_id: null,
    start_date: '',
    end_date: '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
    })).post(route('projects.store'), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('projects.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('projects.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('projects.create_title')" :subtitle="t('projects.index_subtitle')">
                <template #actions>
                    <Link :href="route('projects.index')">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <ProjectForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('projects.index')">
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
