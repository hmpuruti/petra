<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/UI/Icon.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

/**
 * Domain-grouped information architecture. Items hide when the role lacks
 * the capability to do anything useful there.
 */
const { t } = useI18n();
const { can } = usePermissions();

const groups = computed(() => [
    {
        label: null,
        items: [
            { route: 'dashboard', match: 'dashboard', icon: 'home', label: t('common.nav.dashboard') },
            { route: 'reports.index', match: 'reports.*', icon: 'chart-bar', label: t('common.nav.reports'), cap: 'view_reports' },
        ],
    },
    {
        label: t('common.nav.donors'),
        items: [
            { route: 'donors.index', match: 'donors.*', icon: 'users', label: t('common.nav.donors') },
            { route: 'donation-forms.index', match: 'donation-forms.*', icon: 'document-text', label: t('common.nav.donation_forms') },
        ],
    },
    {
        label: t('reports.sections.donations_ledger'),
        items: [
            { route: 'donations.index', match: 'donations.*', icon: 'banknotes', label: t('common.nav.donations') },
            { route: 'pledges.index', match: 'pledges.*', icon: 'scale', label: t('common.nav.pledges') },
            { route: 'receipts.index', match: 'receipts.*', icon: 'receipt-percent', label: t('common.nav.receipts') },
            { route: 'in-kind.index', match: 'in-kind.*', icon: 'gift', label: t('common.nav.in_kind') },
        ],
    },
    {
        label: t('common.nav.campaigns'),
        items: [
            { route: 'campaigns.index', match: 'campaigns.*', icon: 'megaphone', label: t('common.nav.campaigns') },
            { route: 'projects.index', match: 'projects.*', icon: 'building-office', label: t('common.nav.projects') },
            { route: 'grants.index', match: 'grants.*', icon: 'building-library', label: t('common.nav.grants') },
            { route: 'events.index', match: 'events.*', icon: 'calendar-days', label: t('common.nav.events') },
            { route: 'volunteers.index', match: 'volunteers.*', icon: 'hand-raised', label: t('common.nav.volunteers') },
        ],
    },
    {
        label: t('common.nav.reconciliation'),
        items: [
            { route: 'bank-imports.index', match: 'bank-imports.*', icon: 'arrow-up-tray', label: t('common.nav.bank_imports') },
            { route: 'reconciliation.index', match: 'reconciliation.*', icon: 'arrows-right-left', label: t('common.nav.reconciliation') },
        ],
    },
].map((group) => ({
    ...group,
    items: group.items.filter((item) => !item.cap || can(item.cap)),
})).filter((group) => group.items.length > 0));

const isActive = (match) => route().current(match);
</script>

<template>
    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Primary">
        <div v-for="(group, gi) in groups" :key="gi">
            <p
                v-if="group.label"
                class="px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-brand-200/60"
            >
                {{ group.label }}
            </p>
            <ul class="space-y-0.5">
                <li v-for="item in group.items" :key="item.route">
                    <Link
                        :href="route(item.route)"
                        class="group flex items-center gap-2.5 rounded-md px-3 py-2 text-sm transition"
                        :class="isActive(item.match)
                            ? 'bg-brand-800 text-white font-medium'
                            : 'text-brand-100/80 hover:bg-brand-900 hover:text-white'"
                        :aria-current="isActive(item.match) ? 'page' : undefined"
                    >
                        <Icon
                            :name="item.icon"
                            size="md"
                            :class="isActive(item.match) ? 'text-clay-400' : 'text-brand-300/60 group-hover:text-brand-200'"
                        />
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </div>
    </nav>
</template>
