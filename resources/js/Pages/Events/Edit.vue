<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EventForm from '@/Components/Events/EventForm.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    event: { type: Object, required: true },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const form = useForm({
    name: props.event.name,
    description: props.event.description ?? '',
    status: props.event.status_value,
    is_ticketed: props.event.is_ticketed,
    ticket_price: props.event.ticket_price,
    event_date: props.event.event_date,
    venue: props.event.venue ?? '',
    target_amount: props.event.target_amount,
    campaign_id: props.event.campaign_id,
    manager_id: props.event.manager_id,
});

const submit = () => form.put(route('events.update', props.event.id), { preserveScroll: true });
</script>

<template>
    <AppLayout :title="t('events.edit_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('events.edit_title') }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="event.name" :subtitle="event.code">
                <template #actions>
                    <Link :href="route('events.show', event.id)"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <EventForm :form="form" :options="options" />
                <div class="mt-6 flex items-center justify-end gap-3">
                    <Link :href="route('events.show', event.id)">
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
