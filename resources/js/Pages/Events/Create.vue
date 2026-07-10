<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EventForm from '@/Components/Events/EventForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    name: '',
    description: '',
    is_ticketed: false,
    ticket_price: null,
    event_date: '',
    venue: '',
    target_amount: 0,
    campaign_id: null,
    manager_id: null,
});

const submit = () => form.post(route('events.store'), { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('events.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('events.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('events.create_title')" :subtitle="t('events.index_subtitle')">
                <template #actions>
                    <Link :href="route('events.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <EventForm :form="form" :options="options" creating />
                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('events.index')">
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
