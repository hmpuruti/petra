<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import VolunteerForm from '@/Components/Volunteers/VolunteerForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const form = useForm({
    name: '',
    phone: '',
    email: '',
    skills: '',
    availability: '',
    emergency_contact: '',
    background_checked: false,
    notes: '',
});

const submit = () => form.post(route('volunteers.store'), { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('volunteers.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('volunteers.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('volunteers.create_title')" :subtitle="t('volunteers.index_subtitle')">
                <template #actions>
                    <Link :href="route('volunteers.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <VolunteerForm :form="form" />
                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('volunteers.index')">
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
