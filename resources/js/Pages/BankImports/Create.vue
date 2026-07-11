<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();

const bankOptions = [
    { value: 'CRDB', label: t('bank.banks.crdb') },
    { value: 'M-Pesa', label: t('bank.banks.mpesa') },
];

const form = useForm({
    bank: 'CRDB',
    statement: null,
});

const fileName = ref('');

const onFile = (event) => {
    const file = event.target.files[0] ?? null;
    form.statement = file;
    fileName.value = file?.name ?? '';
};

const submit = () => form.post(route('bank-imports.store'));
</script>

<template>
    <AppLayout :title="t('bank.create_title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('bank.create_title') }}</h2>
        </template>

        <div class="py-8 max-w-2xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('bank.create_title')" :subtitle="t('bank.index_subtitle')">
                <template #actions>
                    <Link :href="route('bank-imports.index')">
                        <SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton>
                    </Link>
                </template>
            </PageHeader>

            <form class="mt-6" @submit.prevent="submit">
                <Card :title="t('bank.create_title')">
                    <p class="text-sm text-neutral-500 mb-4">{{ t('bank.create_help') }}</p>

                    <div class="mb-4">
                        <InputLabel :value="t('bank.fields.bank')" />
                        <Select
                            v-model="form.bank"
                            :options="bankOptions"
                            class="mt-2"
                        />
                        <InputError :message="form.errors.bank" class="mt-2" />
                    </div>

                    <InputLabel :value="t('bank.fields.file')" />
                    <label
                        class="mt-2 flex flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-neutral-300 px-6 py-10 cursor-pointer hover:border-brand-400 hover:bg-brand-50/30 transition"
                    >
                        <svg class="h-8 w-8 text-neutral-400" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                        <span class="text-sm text-neutral-600">
                            {{ fileName || `PDF · ${form.bank}` }}
                        </span>
                        <input type="file" accept="application/pdf" class="hidden" @change="onFile" />
                    </label>
                    <InputError :message="form.errors.statement" class="mt-2" />

                    <div class="mt-6 flex items-center justify-end gap-3">
                        <Link :href="route('bank-imports.index')">
                            <SecondaryButton type="button">{{ t('common.actions.cancel') }}</SecondaryButton>
                        </Link>
                        <PrimaryButton :class="{ 'opacity-50': form.processing }" :disabled="form.processing || !form.statement">
                            {{ form.processing ? '…' : t('common.actions.save') }}
                        </PrimaryButton>
                    </div>
                </Card>
            </form>
        </div>
    </AppLayout>
</template>
