<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import ProjectForm from '@/Components/Projects/ProjectForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    project: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    campaign_id: props.project.campaign_id,
    name: props.project.name,
    description: props.project.description ?? '',
    budget: props.project.budget,
    spent: props.project.spent,
    committed: props.project.committed,
    milestone: props.project.milestone_value,
    manager_id: props.project.manager_id,
    start_date: props.project.start_date ?? '',
    end_date: props.project.end_date ?? '',
});

const submit = () => {
    form.transform((data) => ({
        ...data,
        start_date: data.start_date || null,
        end_date: data.end_date || null,
    })).put(route('projects.update', props.project.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="t('projects.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('projects.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="project.name" :subtitle="project.campaign ?? ''">
                <template #actions>
                    <Link :href="route('projects.show', project.id)">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <ProjectForm :form="form" :options="options" />

                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('projects.show', project.id)">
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
