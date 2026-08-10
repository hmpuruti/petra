<template>
    <AppLayout :title="t('users.title')">
        <div class="py-8 max-w-5xl mx-auto sm:px-6 lg:px-8">
            <PageHeader
                :title="t('users.title')"
                :subtitle="t('users.index_subtitle')"
            >
                <template #actions>
                    <PrimaryButton @click="openCreate">
                        {{ t('users.create_title') }}
                    </PrimaryButton>
                </template>
            </PageHeader>

            <div
                v-if="editing !== null"
                class="mt-6 rounded-[10px] border border-neutral-150 bg-white shadow-card p-5"
            >
                <h3 class="text-sm font-semibold text-neutral-900 mb-4">
                    {{ editing === 0 ? t('users.create_title') : t('users.edit_title') }}
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <InputLabel :value="t('users.fields.name')" />
                        <TextInput
                            v-model="form.name"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError
                            :message="form.errors.name"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <InputLabel :value="t('users.fields.email')" />
                        <TextInput
                            v-model="form.email"
                            type="email"
                            class="mt-1 block w-full"
                        />
                        <InputError
                            :message="form.errors.email"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <InputLabel :value="t('users.fields.phone')" />
                        <TextInput
                            v-model="form.phone"
                            type="text"
                            class="mt-1 block w-full"
                        />
                        <InputError
                            :message="form.errors.phone"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <InputLabel :value="t('users.fields.role')" />
                        <Select
                            v-model="form.role"
                            class="mt-1"
                            :options="options.roles"
                            :disabled="isSelf"
                        />
                        <p class="mt-1 text-xs text-neutral-400">
                            {{ roleDescription }}
                        </p>
                        <InputError
                            :message="form.errors.role"
                            class="mt-1"
                        />
                    </div>
                    <div>
                        <InputLabel :value="t('users.fields.password')" />
                        <TextInput
                            v-model="form.password"
                            type="password"
                            autocomplete="new-password"
                            class="mt-1 block w-full"
                        />
                        <p
                            v-if="editing !== 0"
                            class="mt-1 text-xs text-neutral-400"
                        >
                            {{ t('users.fields.password_hint') }}
                        </p>
                        <InputError
                            :message="form.errors.password"
                            class="mt-1"
                        />
                    </div>
                    <div
                        v-if="editing !== 0"
                        class="flex items-end pb-2"
                    >
                        <label class="inline-flex items-center gap-2 text-sm text-neutral-700">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                :disabled="isSelf"
                                class="rounded border-neutral-300 text-brand-600 focus:ring-brand-500"
                            />
                            {{ t('users.fields.is_active') }}
                        </label>
                    </div>
                </div>
                <div class="mt-4 flex justify-end gap-2">
                    <SecondaryButton @click="editing = null">
                        {{ t('common.actions.cancel') }}
                    </SecondaryButton>
                    <PrimaryButton
                        :disabled="form.processing"
                        @click="submit"
                    >
                        {{ t('common.actions.save') }}
                    </PrimaryButton>
                </div>
            </div>

            <div class="mt-4 rounded-[10px] border border-neutral-150 bg-white shadow-card overflow-x-auto xl:overflow-visible">
                <table class="min-w-full divide-y divide-neutral-150">
                    <thead class="bg-neutral-25">
                        <tr class="text-left">
                            <th
                                v-for="column in COLUMNS"
                                :key="column.key"
                                class="px-4 py-2.5 text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-400"
                                :class="column.align === 'right' ? 'text-right' : 'text-left'"
                            >
                                {{ column.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        <tr
                            v-for="u in users"
                            :key="u.id"
                            class="transition hover:bg-neutral-25"
                        >
                            <td class="px-4 py-3">
                                <p class="flex items-center gap-2 text-sm font-semibold text-neutral-900">
                                    {{ u.name }}
                                    <span
                                        v-if="u.id === currentUser?.id"
                                        class="rounded-full bg-gold-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gold-800"
                                    >
                                        {{ t('users.you') }}
                                    </span>
                                    <span
                                        v-if="u.is_super_admin"
                                        class="rounded-full bg-charcoal-950 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gold-400"
                                    >
                                        {{ t('users.super_admin') }}
                                    </span>
                                </p>
                                <p class="mt-0.5 text-xs text-neutral-500">
                                    {{ u.email }}<span v-if="u.phone"> · {{ u.phone }}</span>
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    v-if="u.role"
                                    :color="u.role.color"
                                    :label="u.role.label"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <Badge
                                    :color="u.is_active ? 'green' : 'gray'"
                                    :label="u.is_active ? t('users.status.active') : t('users.status.inactive')"
                                />
                            </td>
                            <td class="px-4 py-3 text-xs tabular-nums text-neutral-500">
                                {{ u.last_login_at ?? t('users.never') }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <SecondaryButton
                                        v-if="!u.is_super_admin || currentUser?.is_super_admin"
                                        @click="openEdit(u)"
                                    >
                                        {{ t('common.actions.edit') }}
                                    </SecondaryButton>
                                    <button
                                        v-if="u.id !== currentUser?.id && !u.is_super_admin"
                                        type="button"
                                        class="text-sm font-medium text-neutral-400 transition hover:text-danger-600"
                                        @click="archive(u)"
                                    >
                                        {{ t('users.actions.archive') }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState
                    v-if="users.length === 0"
                    :title="t('users.empty.title')"
                    :body="t('users.empty.body')"
                />
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { computed, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    users: { type: Array, default: () => [] },
    options: { type: Object, required: true },
});

const { t } = useI18n();

const currentUser = computed(() => usePage().props.auth?.user ?? null);

const COLUMNS = [
    { key: 'user', label: t('users.fields.name') },
    { key: 'role', label: t('users.fields.role') },
    { key: 'status', label: t('users.fields.status') },
    { key: 'last_login', label: t('users.fields.last_login') },
    { key: 'actions', label: '', align: 'right' },
];

const editing = ref(null); // null = closed, 0 = creating, id = editing

// New accounts start at the least-privileged role, not SystemAdmin.
const defaultRole = props.options.roles.find((r) => r.name === 'DataEntryOfficer')?.value
    ?? props.options.roles[0]?.value
    ?? null;

const form = useForm({
    name: '',
    email: '',
    phone: '',
    role: defaultRole,
    password: '',
    is_active: true,
});

const isSelf = computed(() => editing.value !== 0 && editing.value === currentUser.value?.id);

const roleDescription = computed(() => {
    const role = props.options.roles.find((r) => r.value === form.role);
    return role?.description ?? '';
});

const openCreate = () => {
    form.reset();
    form.clearErrors();
    editing.value = 0;
};

const openEdit = (user) => {
    form.name = user.name;
    form.email = user.email;
    form.phone = user.phone ?? '';
    form.role = user.role?.value ?? defaultRole;
    form.password = '';
    form.is_active = user.is_active;
    form.clearErrors();
    editing.value = user.id;
};

const submit = () => {
    const opts = { preserveScroll: true, onSuccess: () => (editing.value = null) };
    if (editing.value === 0) form.post(route('users.store'), opts);
    else form.put(route('users.update', editing.value), opts);
};

const archive = (user) => {
    if (!window.confirm(t('users.actions.confirm_archive'))) return;
    router.delete(route('users.destroy', user.id), { preserveScroll: true });
};
</script>
