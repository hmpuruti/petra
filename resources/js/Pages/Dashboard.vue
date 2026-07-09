<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
});

const page = usePage();
const { role, can } = usePermissions();

const user = computed(() => page.props.auth?.user);

const cards = computed(() => [
    { key: 'received_this_month', label: 'Received this month', value: props.stats.received_this_month, prefix: 'TZS ', cap: 'view_reports' },
    { key: 'pledged_outstanding', label: 'Outstanding pledges', value: props.stats.pledged_outstanding, prefix: 'TZS ', cap: 'view' },
    { key: 'overdue_pledges', label: 'Overdue pledges', value: props.stats.overdue_pledges, prefix: '', cap: 'view' },
    { key: 'unreconciled', label: 'Unreconciled items', value: props.stats.unreconciled, prefix: '', cap: 'reconcile' },
    { key: 'donors', label: 'Donors', value: props.stats.donors, prefix: '', cap: 'view' },
    { key: 'active_campaigns', label: 'Active campaigns', value: props.stats.active_campaigns, prefix: '', cap: 'view' },
].filter((c) => can(c.cap)));

const format = (card) => `${card.prefix}${Number(card.value ?? 0).toLocaleString()}`;
</script>

<template>
    <AppLayout title="Dashboard">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Dashboard
            </h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg mb-6">
                    <div class="p-6 lg:p-8">
                        <h1 class="text-2xl font-medium text-gray-900">
                            Welcome, {{ user?.name }}
                        </h1>
                        <p class="mt-2 text-gray-500 leading-relaxed">
                            Petra Donor &amp; Centre Management System.
                            <span v-if="role" class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 ms-1">
                                {{ role.label }}
                            </span>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="card in cards"
                        :key="card.key"
                        class="bg-white overflow-hidden shadow sm:rounded-lg p-6"
                    >
                        <div class="text-sm font-medium text-gray-500">{{ card.label }}</div>
                        <div class="mt-2 text-3xl font-semibold text-gray-900">{{ format(card) }}</div>
                    </div>
                </div>

                <p class="mt-8 text-sm text-gray-400">
                    Metrics are placeholders — wired to live donor, pledge and donation
                    data as the MVP modules land.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
