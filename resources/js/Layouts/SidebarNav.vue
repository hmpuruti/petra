<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/UI/Icon.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

/**
 * Domain-grouped information architecture (per the product brief):
 * Donors · Donations & Pledges · Funds, Campaigns & Projects ·
 * Reconciliation · Reports. Items hide when the role lacks the capability.
 */
const { t } = useI18n();
const { can } = usePermissions();

const groups = computed(() => [
    {
        label: null,
        items: [
            { route: 'dashboard', match: 'dashboard', icon: 'home', label: t('common.nav.dashboard') },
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
        label: `${t('common.nav.donations')} & ${t('common.nav.pledges')}`,
        items: [
            // 'donations.ledger' also matches 'donations.*'; exclude it so the two
            // items never highlight together.
            { route: 'donations.index', match: 'donations.*', notMatch: 'donations.ledger', icon: 'banknotes', label: t('common.nav.donations') },
            { route: 'donations.ledger', match: 'donations.ledger', icon: 'document-text', label: t('ledger.title') },
            { route: 'pledges.index', match: 'pledges.*', icon: 'scale', label: t('common.nav.pledges') },
            { route: 'receipts.index', match: 'receipts.*', icon: 'receipt-percent', label: t('common.nav.receipts') },
            { route: 'in-kind.index', match: 'in-kind.*', icon: 'gift', label: t('common.nav.in_kind') },
        ],
    },
    {
        label: `${t('common.nav.funds')}, ${t('common.nav.campaigns')} & ${t('common.nav.projects')}`,
        items: [
            { route: 'campaigns.index', match: 'campaigns.*', icon: 'megaphone', label: t('common.nav.campaigns') },
            { route: 'funds.index', match: 'funds.*', icon: 'building-library', label: t('common.nav.funds') },
            { route: 'projects.index', match: 'projects.*', icon: 'building-office', label: t('common.nav.projects') },
            { route: 'grants.index', match: 'grants.*', icon: 'document-text', label: t('common.nav.grants') },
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
    {
        label: t('common.nav.reports'),
        items: [
            { route: 'reports.index', match: 'reports.*', icon: 'chart-bar', label: t('common.nav.reports'), cap: 'view_reports' },
        ],
    },
    {
        label: t('common.nav.administration'),
        items: [
            { route: 'users.index', match: 'users.*', icon: 'user-circle', label: t('common.nav.users'), cap: 'manage_users' },
        ],
    },
].map((group) => ({
    ...group,
    items: group.items.filter((item) => !item.cap || can(item.cap)),
})).filter((group) => group.items.length > 0));

const isActive = (item) =>
    route().current(item.match) && !(item.notMatch && route().current(item.notMatch));
</script>

<template>
    <nav class="flex-1 space-y-4 overflow-y-auto px-3 py-3" aria-label="Primary">
        <div v-for="(group, gi) in groups" :key="gi">
            <p
                v-if="group.label"
                class="px-3 pb-1 text-[10.5px] font-semibold uppercase tracking-[0.07em] text-neutral-300"
            >
                {{ group.label }}
            </p>
            <ul class="space-y-px">
                <li v-for="item in group.items" :key="item.route">
                    <Link
                        :href="route(item.route)"
                        class="group relative flex items-center gap-2.5 rounded-[7px] px-3 py-1.5 text-[13.5px] transition-colors"
                        :class="isActive(item)
                            ? 'bg-gold-50 font-semibold text-charcoal-950'
                            : 'font-medium text-neutral-600 hover:bg-neutral-25 hover:text-neutral-800'"
                        :aria-current="isActive(item) ? 'page' : undefined"
                    >
                        <span
                            v-if="isActive(item)"
                            class="absolute -left-3 bottom-[7px] top-[7px] w-[3px] rounded-r-[3px] bg-gold-500"
                            aria-hidden="true"
                        />
                        <Icon
                            :name="item.icon"
                            size="md"
                            :class="isActive(item) ? 'text-gold-600' : 'text-neutral-300 group-hover:text-neutral-500'"
                        />
                        {{ item.label }}
                    </Link>
                </li>
            </ul>
        </div>
    </nav>
</template>
