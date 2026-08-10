<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import Badge from '@/Components/UI/Badge.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    form: { type: Object, required: true },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const copied = ref(false);

const money = (v) => `${props.form.currency} ` + Number(v ?? 0).toLocaleString();

const printPage = () => window.print();

const copyReference = async () => {
    try {
        await navigator.clipboard.writeText(props.form.reference);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch (e) {
        // clipboard unavailable
    }
};
</script>

<template>
    <AppLayout :title="form.reference">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('donations.form.title') }}</h2>
        </template>

        <div class="py-8 max-w-2xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="form.donor_name" :subtitle="t('donations.form.subtitle')">
                <template #actions>
                    <Link :href="route('donation-forms.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <PrimaryButton @click="printPage">{{ t('common.actions.print') }}</PrimaryButton>
                </template>
            </PageHeader>

            <!-- Reference hero -->
            <div class="mt-6 rounded-lg bg-charcoal-950 text-white p-6 text-center shadow-lg">
                <p class="text-sm uppercase tracking-wide text-brand-400">{{ t('donations.reference.heading') }}</p>
                <p class="mt-2 text-3xl font-bold font-mono tracking-tight">{{ form.reference }}</p>
                <button class="mt-3 text-sm underline text-brand-300 hover:text-white" @click="copyReference">
                    {{ copied ? t('donations.reference.copied') : 'Copy' }}
                </button>
                <p class="mt-4 text-sm text-brand-50">{{ t('donations.reference.help') }}</p>
            </div>

            <Card class="mt-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-neutral-500">{{ t('donations.fields.amount') }}</dt><dd class="text-neutral-900 font-semibold">{{ money(form.amount) }}</dd></div>
                    <div><dt class="text-neutral-500">{{ t('donations.fields.purpose') }}</dt><dd><Badge :color="form.purpose.color" :label="form.purpose.label" /></dd></div>
                    <div><dt class="text-neutral-500">{{ t('donations.fields.gift_type') }}</dt><dd class="text-neutral-900">{{ form.is_pledge ? t('donations.gift_type.pledge') : t('donations.gift_type.one_time') }}</dd></div>
                    <div v-if="form.payment_method"><dt class="text-neutral-500">{{ t('donations.fields.payment_method') }}</dt><dd><Badge :color="form.payment_method.color" :label="form.payment_method.label" /></dd></div>
                    <div><dt class="text-neutral-500">{{ t('donations.fields.phone') }}</dt><dd class="text-neutral-900">{{ form.phone || '—' }}</dd></div>
                    <div><dt class="text-neutral-500">{{ t('donations.fields.email') }}</dt><dd class="text-neutral-900">{{ form.email || '—' }}</dd></div>
                    <div><dt class="text-neutral-500">{{ t('common.labels.status') }}</dt><dd><Badge :color="form.status.color" :label="form.status.label" /></dd></div>
                    <div v-if="form.donor_code"><dt class="text-neutral-500">{{ t('donations.fields.donor') }}</dt><dd><Link :href="route('donors.show', form.donor_id)" class="text-brand-700 underline">{{ form.donor_code }}</Link></dd></div>
                    <div v-if="form.dedication" class="sm:col-span-2"><dt class="text-neutral-500">{{ t('donations.fields.dedication') }}</dt><dd class="text-neutral-900 italic">"{{ form.dedication }}"</dd></div>
                </dl>
            </Card>

            <p class="mt-4 text-sm text-neutral-500">{{ t('donations.reference.pay_instructions') }}</p>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
