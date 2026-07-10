<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import VolunteerForm from '@/Components/Volunteers/VolunteerForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    volunteer: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    name: props.volunteer.name,
    phone: props.volunteer.phone ?? '',
    email: props.volunteer.email ?? '',
    skills: props.volunteer.skills ?? '',
    availability: props.volunteer.availability ?? '',
    emergency_contact: props.volunteer.emergency_contact ?? '',
    background_checked: props.volunteer.background_checked,
    status: props.volunteer.status_value,
    notes: props.volunteer.notes ?? '',
});

const submit = () => form.put(route('volunteers.update', props.volunteer.id), { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('volunteers.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('volunteers.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="volunteer.name" :subtitle="volunteer.code">
                <template #actions>
                    <Link :href="route('volunteers.show', volunteer.id)"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <VolunteerForm :form="form" :statuses="options.statuses" />
                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('volunteers.show', volunteer.id)">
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
