<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Card from '@/Components/UI/Card.vue';
import ActivityLog from '@/Components/UI/ActivityLog.vue';
import GiveCard from '@/Components/UI/GiveCard.vue';
import EmptyState from '@/Components/UI/EmptyState.vue';
import Badge from '@/Components/UI/Badge.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import Select from '@/Components/UI/Select.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    event: { type: Object, required: true },
    guestStatuses: { type: Array, default: () => [] },
    liveUrl: { type: String, default: '' },
    giveUrl: { type: String, default: '' },
    giveQrUrl: { type: String, default: '' },
    activities: { type: Object, default: () => ({ entries: [], total: 0 }) },
});

const { t } = useI18n();
const { can } = usePermissions();

const money = (v) => `${props.event.currency} ` + Number(v ?? 0).toLocaleString();

const showAddGuest = ref(false);
const guestForm = useForm({ name: '', phone: '', email: '', party_size: 1 });
const submitGuest = () => {
    guestForm.post(route('events.guests.store', props.event.id), {
        preserveScroll: true,
        onSuccess: () => { guestForm.reset(); showAddGuest.value = false; },
    });
};

const setGuestStatus = (guest, status) =>
    router.post(route('events.guests.status', guest.id), { status }, { preserveScroll: true });
const checkIn = (guest) =>
    router.post(route('events.guests.check-in', guest.id), {}, { preserveScroll: true });

const showAddExpense = ref(false);
const expenseForm = useForm({ description: '', amount: '', spent_at: new Date().toISOString().slice(0, 10) });
const submitExpense = () => {
    expenseForm.post(route('events.expenses.store', props.event.id), {
        preserveScroll: true,
        onSuccess: () => { expenseForm.reset(); showAddExpense.value = false; },
    });
};
</script>

<template>
    <AppLayout :title="event.name">
        <template #header>
            <h2 class="font-semibold text-xl text-neutral-800 leading-tight">{{ event.name }}</h2>
        </template>

        <div class="py-8 max-w-6xl mx-auto sm:px-6 lg:px-8">
            <PageHeader :title="event.name" :subtitle="`${event.code} · ${$fd(event.event_date)}${event.venue ? ' · ' + event.venue : ''}`">
                <template #actions>
                    <Link :href="route('events.index')"><SecondaryButton>{{ t('common.actions.back') }}</SecondaryButton></Link>
                    <a v-if="liveUrl" :href="liveUrl" target="_blank" rel="noopener">
                        <SecondaryButton>{{ t('events.live.open') }}</SecondaryButton>
                    </a>
                    <Link v-if="can('manage_tasks')" :href="route('events.edit', event.id)">
                        <PrimaryButton>{{ t('common.actions.edit') }}</PrimaryButton>
                    </Link>
                </template>
            </PageHeader>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                <Badge :color="event.status.color" :label="event.status.label" />
                <Badge v-if="event.is_ticketed" color="indigo" :label="`${t('events.fields.is_ticketed')} · ${money(event.ticket_price)}`" />
                <Badge v-if="event.campaign" color="violet" :label="event.campaign" />
            </div>

            <!-- Income vs expenses -->
            <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('events.money.income') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-success-700">{{ money(event.income) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('events.money.expenses') }}</div>
                    <div class="mt-1 text-2xl font-semibold text-danger-700">{{ money(event.expenses_total) }}</div>
                </Card>
                <Card>
                    <div class="text-xs text-neutral-500">{{ t('events.money.net') }}</div>
                    <div class="mt-1 text-2xl font-semibold" :class="event.net >= 0 ? 'text-neutral-900' : 'text-danger-700'">
                        {{ money(event.net) }}
                    </div>
                </Card>
            </div>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <!-- Guest list -->
                    <Card :title="`${t('events.guests.title')} (${event.guests.length})`">
                        <template #headerActions>
                            <button
                                v-if="can('manage_tasks')"
                                class="text-sm font-medium text-brand-700 hover:text-brand-800"
                                @click="showAddGuest = !showAddGuest"
                            >
                                + {{ t('events.guests.add') }}
                            </button>
                        </template>

                        <div v-if="showAddGuest" class="mb-4 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <InputLabel :value="t('events.guests.name')" />
                                    <TextInput v-model="guestForm.name" type="text" class="mt-1 block w-full" />
                                    <InputError :message="guestForm.errors.name" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel :value="t('events.guests.phone')" />
                                    <TextInput v-model="guestForm.phone" type="text" class="mt-1 block w-full" />
                                </div>
                                <div>
                                    <InputLabel :value="t('events.guests.party_size')" />
                                    <TextInput v-model.number="guestForm.party_size" type="number" min="1" class="mt-1 block w-full" />
                                </div>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <PrimaryButton :disabled="guestForm.processing" @click="submitGuest">{{ t('common.actions.add') }}</PrimaryButton>
                                <SecondaryButton @click="showAddGuest = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                            </div>
                        </div>

                        <EmptyState v-if="event.guests.length === 0" :title="t('events.guests.empty')" />
                        <ul v-else class="divide-y divide-neutral-100">
                            <li v-for="g in event.guests" :key="g.id" class="py-2.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="text-sm font-medium text-neutral-900">{{ g.name }}</span>
                                    <span v-if="g.party_size > 1" class="text-xs text-neutral-400"> +{{ g.party_size - 1 }}</span>
                                    <div class="text-xs text-neutral-400">{{ g.phone ?? '—' }}</div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <Badge v-if="g.checked_in_at" color="emerald" :label="t('events.guests.checked_in')" />
                                    <template v-else>
                                        <Badge :color="g.status.color" :label="g.status.label" />
                                        <template v-if="can('manage_tasks')">
                                            <Select
                                                size="sm"
                                                :model-value="g.status.value"
                                                :options="guestStatuses"
                                                @change="setGuestStatus(g, $event)"
                                            />
                                            <SecondaryButton @click="checkIn(g)">{{ t('events.guests.check_in') }}</SecondaryButton>
                                        </template>
                                    </template>
                                </div>
                            </li>
                        </ul>
                    </Card>

                    <!-- Expenses -->
                    <Card :title="t('events.expenses.title')">
                        <template #headerActions>
                            <button
                                v-if="can('manage_tasks')"
                                class="text-sm font-medium text-brand-700 hover:text-brand-800"
                                @click="showAddExpense = !showAddExpense"
                            >
                                + {{ t('events.expenses.add') }}
                            </button>
                        </template>

                        <div v-if="showAddExpense" class="mb-4 rounded-lg border border-brand-200 bg-brand-50/40 p-4">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <InputLabel :value="t('events.expenses.description')" />
                                    <TextInput v-model="expenseForm.description" type="text" class="mt-1 block w-full" />
                                    <InputError :message="expenseForm.errors.description" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel :value="t('events.expenses.amount')" />
                                    <CurrencyInput v-model="expenseForm.amount" min="0.01" :error="!!expenseForm.errors.amount" class="mt-1 block w-full" />
                                    <InputError :message="expenseForm.errors.amount" class="mt-1" />
                                </div>
                                <div>
                                    <InputLabel :value="t('events.expenses.spent_at')" />
                                    <TextInput v-model="expenseForm.spent_at" type="date" class="mt-1 block w-full" />
                                </div>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <PrimaryButton :disabled="expenseForm.processing" @click="submitExpense">{{ t('common.actions.add') }}</PrimaryButton>
                                <SecondaryButton @click="showAddExpense = false">{{ t('common.actions.cancel') }}</SecondaryButton>
                            </div>
                        </div>

                        <EmptyState v-if="event.expense_rows.length === 0" :title="t('events.expenses.empty')" />
                        <ul v-else class="divide-y divide-neutral-100 text-sm">
                            <li v-for="x in event.expense_rows" :key="x.id" class="py-2 flex justify-between">
                                <span class="text-neutral-900">{{ x.description }}</span>
                                <span class="text-neutral-600">{{ $fd(x.spent_at) }} · <span class="text-danger-700 font-medium">{{ money(x.amount) }}</span></span>
                            </li>
                        </ul>
                    </Card>
                </div>

                <div class="space-y-6">
                    <!-- Donations -->
                    <Card :title="t('events.donations.title')">
                        <EmptyState v-if="event.donation_rows.length === 0" :title="t('events.donations.empty')" />
                        <ul v-else class="divide-y divide-neutral-100 text-sm">
                            <li
                                v-for="d in event.donation_rows"
                                :key="d.id"
                                class="py-2 flex justify-between hover:bg-neutral-50 cursor-pointer -mx-2 px-2 rounded"
                                @click="router.visit(route('donations.show', d.id))"
                            >
                                <span class="font-mono text-neutral-500">{{ d.donation_code }}</span>
                                <span class="text-neutral-900">{{ money(d.amount) }}</span>
                            </li>
                        </ul>
                    </Card>

                    <!-- Volunteers -->
                    <Card :title="t('events.volunteers.title')">
                        <EmptyState v-if="event.volunteers.length === 0" :title="t('events.volunteers.empty')" />
                        <ul v-else class="divide-y divide-neutral-100 text-sm">
                            <li v-for="a in event.volunteers" :key="a.id" class="py-2 flex justify-between">
                                <Link :href="route('volunteers.show', a.volunteer_id)" class="text-brand-700 underline">
                                    {{ a.volunteer }}
                                </Link>
                                <span class="text-neutral-600">{{ a.role_label }}</span>
                            </li>
                        </ul>
                    </Card>

                    <Card v-if="event.description" :title="t('events.fields.description')">
                        <p class="text-sm text-neutral-700 whitespace-pre-line">{{ event.description }}</p>
                    </Card>

                    <GiveCard :give-url="giveUrl" :qr-url="giveQrUrl" />
                </div>
            </div>

            <ActivityLog :activities="activities" class="mt-6" />
        </div>
    </AppLayout>
</template>
