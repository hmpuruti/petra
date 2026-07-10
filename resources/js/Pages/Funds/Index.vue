<script setup>
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    funds: { type: Array, default: () => [] },
    options: { type: Object, required: true },
});

const { t } = useI18n();
const { can } = usePermissions();

const selectClass = 'mt-1 block w-full rounded-lg border-neutral-200 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0 text-sm';

const editing = ref(null); // null = closed, 0 = creating, id = editing
const form = useForm({
    code: '',
    name: '',
    type: props.options.types[0].value,
    description: '',
    is_active: true,
});

const openCreate = () => {
    form.reset();
    form.clearErrors();
    editing.value = 0;
};

const openEdit = (fund) => {
    form.code = fund.code;
    form.name = fund.name;
    form.type = fund.type.value;
    form.description = fund.description ?? '';
    form.is_active = fund.is_active;
    form.clearErrors();
    editing.value = fund.id;
};

const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (editing.value = null) };
    if (editing.value === 0) form.post(route('funds.store'), opts);
    else form.put(route('funds.update', editing.value), opts);
};
</script>

<template>
    <AppLayout :title="t('funds.title')">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ t('funds.title') }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="t('funds.title')" :subtitle="t('funds.index_subtitle')">
                <template #actions>
                    <Link :href="route('campaigns.index')">
                        <SecondaryButton>{{ t('common.nav.campaigns') }}</SecondaryButton>
                    </Link>
                    <PrimaryButton v-if="can('manage_campaigns')" @click="openCreate">
                        {{ t('funds.create_title') }}
                    </PrimaryButton>
                </template>
            </PageHeader>

            <!-- Inline create/edit form -->
            <div v-if="editing !== null" class="mt-6 rounded-[10px] border border-neutral-150 bg-white shadow-card p-5">
                <h3 class="text-sm font-semibold text-neutral-900 mb-4">
                    {{ editing === 0 ? t('funds.create_title') : t('funds.edit_title') }}
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <InputLabel :value="t('funds.fields.code')" />
                        <TextInput v-model="form.code" type="text" class="mt-1 block w-full" placeholder="GEN" />
                        <InputError :message="form.errors.code" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel :value="t('funds.fields.name')" />
                        <TextInput v-model="form.name" type="text" class="mt-1 block w-full" />
                        <InputError :message="form.errors.name" class="mt-1" />
                    </div>
                    <div>
                        <InputLabel :value="t('funds.fields.type')" />
                        <select v-model.number="form.type" :class="selectClass">
                            <option v-for="o in options.types" :key="o.value" :value="o.value">{{ o.label }}</option>
                        </select>
                        <InputError :message="form.errors.type" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <InputLabel :value="t('funds.fields.description')" />
                        <TextInput v-model="form.description" type="text" class="mt-1 block w-full" />
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm text-neutral-700">
                            <input v-model="form.is_active" type="checkbox" class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500" />
                            {{ t('funds.fields.is_active') }}
                        </label>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <SecondaryButton @click="editing = null">{{ t('common.actions.cancel') }}</SecondaryButton>
                    <PrimaryButton :disabled="form.processing" @click="submit">{{ t('common.actions.save') }}</PrimaryButton>
                </div>
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left text-xs font-medium text-neutral-500 uppercase tracking-wider">
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('funds.fields.code') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('funds.fields.name') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('funds.fields.type') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-right text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('funds.fields.campaigns_count') }}</th>
                            <th class="xl:sticky xl:top-16 z-10 bg-neutral-25 px-4 py-2.5 shadow-[inset_0_-1px_0_#DDE3EC] first:rounded-tl-[9px] last:rounded-tr-[9px] text-left text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400">{{ t('funds.fields.is_active') }}</th>
                            <th v-if="can('manage_campaigns')" class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr v-for="f in funds" :key="f.id" class="text-sm">
                            <td class="px-4 py-3 font-mono text-neutral-500">{{ f.code }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-neutral-900">{{ f.name }}</div>
                                <div v-if="f.description" class="text-xs text-neutral-400">{{ f.description }}</div>
                            </td>
                            <td class="px-4 py-3"><Badge :color="f.type.color" :label="f.type.label" /></td>
                            <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap text-neutral-600">{{ f.campaigns_count }}</td>
                            <td class="px-4 py-3">
                                <Badge :color="f.is_active ? 'emerald' : 'gray'" :label="f.is_active ? t('common.labels.yes') : t('common.labels.no')" />
                            </td>
                            <td v-if="can('manage_campaigns')" class="px-4 py-3 text-right">
                                <button class="text-sm font-medium text-brand-600 hover:text-brand-700" @click="openEdit(f)">
                                    {{ t('common.actions.edit') }}
                                </button>
                            </td>
                        </tr>
                        <tr v-if="funds.length === 0">
                            <td colspan="6"><EmptyState :title="t('funds.empty')" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
