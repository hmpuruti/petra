<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import Icon from '@/Components/UI/Icon.vue';
import Toast from '@/Components/UI/Toast.vue';
import SidebarNav from '@/Layouts/SidebarNav.vue';
import { useI18n } from '@/composables/useI18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    title: String,
});

const page = usePage();
const { t } = useI18n();
const { role } = usePermissions();

const user = computed(() => page.props.auth?.user);
const sidebarOpen = ref(false);

const search = ref('');
const submitSearch = () => {
    if (search.value.trim() !== '') {
        router.get(route('donors.index'), { search: search.value.trim() });
    }
};

// Breadcrumbs: section (from the current route name) + the page title.
const SECTIONS = {
    'dashboard': null,
    'donors': ['common.nav.donors', 'donors.index'],
    'donation-forms': ['common.nav.donation_forms', 'donation-forms.index'],
    'pledges': ['common.nav.pledges', 'pledges.index'],
    'donations': ['common.nav.donations', 'donations.index'],
    'receipts': ['common.nav.receipts', 'receipts.index'],
    'in-kind': ['common.nav.in_kind', 'in-kind.index'],
    'campaigns': ['common.nav.campaigns', 'campaigns.index'],
    'funds': ['common.nav.funds', 'funds.index'],
    'projects': ['common.nav.projects', 'projects.index'],
    'grants': ['common.nav.grants', 'grants.index'],
    'events': ['common.nav.events', 'events.index'],
    'volunteers': ['common.nav.volunteers', 'volunteers.index'],
    'bank-imports': ['common.nav.bank_imports', 'bank-imports.index'],
    'reconciliation': ['common.nav.reconciliation', 'reconciliation.index'],
    'reports': ['common.nav.reports', 'reports.index'],
    'users': ['common.nav.users', 'users.index'],
};

const crumbs = computed(() => {
    const current = route().current() ?? '';
    const section = current.split('.')[0];
    const entry = SECTIONS[section];
    const list = [];

    if (entry) {
        list.push({ label: t(entry[0]), href: route(entry[1]) });
    }
    if (props.title && (!entry || t(entry[0]) !== props.title)) {
        list.push({ label: props.title, href: null });
    }
    if (list.length === 0) {
        list.push({ label: t('common.nav.dashboard'), href: null });
    }

    return list;
});

const logout = () => router.post(route('logout'));
</script>

<template>
    <div class="min-h-screen bg-neutral-25">
        <Head :title="title" />
        <Toast />

        <!-- Off-canvas backdrop (mobile) -->
        <transition
            enter-active-class="transition-opacity duration-150"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 z-30 bg-neutral-900/45 lg:hidden"
                aria-hidden="true"
                @click="sidebarOpen = false"
            />
        </transition>

        <!-- Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-neutral-150 bg-white transition-transform duration-150 lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 shrink-0 items-center justify-between px-5">
                <Link :href="route('dashboard')" class="flex items-center gap-2.5">
                    <img
                        src="/images/logo-mark.png"
                        alt=""
                        class="h-9 w-9 shrink-0 object-contain"
                    />
                    <span class="leading-none">
                        <span class="block text-base font-extrabold tracking-tight text-charcoal-900">
                            Petra<span class="text-gold-500">.</span>
                        </span>
                        <span class="mt-0.5 block text-[8.5px] font-bold uppercase tracking-[0.28em] text-charcoal-400">
                            Elderly Centre
                        </span>
                    </span>
                </Link>
                <button
                    type="button"
                    class="rounded p-1 text-neutral-400 hover:text-neutral-600 lg:hidden"
                    aria-label="Close menu"
                    @click="sidebarOpen = false"
                >
                    <Icon name="x-mark" size="md" />
                </button>
            </div>

            <SidebarNav />

            <div class="shrink-0 border-t border-neutral-100 p-4">
                <p class="inline-block -skew-x-12 bg-charcoal-950 px-2 py-0.5 text-[9px] font-extrabold uppercase italic tracking-[0.2em] text-gold-400">
                    <span class="inline-block skew-x-12">Age with dignity</span>
                </p>
                <p class="mt-2 text-xs font-medium text-neutral-500">Petra Elderly Centre</p>
                <p class="mt-0.5 text-[11px] text-neutral-300">Donor &amp; Centre Management</p>
            </div>
        </aside>

        <!-- Main column -->
        <div class="flex min-h-screen flex-col lg:pl-64">
            <!-- Topbar -->
            <header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-4 border-b border-neutral-150 bg-white px-4 sm:px-6">
                <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-brand-600 via-brand-400/70 to-transparent" aria-hidden="true" />
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-50 hover:text-neutral-600 lg:hidden"
                    aria-label="Open menu"
                    @click="sidebarOpen = true"
                >
                    <Icon name="bars-3" size="lg" />
                </button>

                <!-- Breadcrumbs -->
                <nav class="flex min-w-0 items-center gap-1.5 text-sm" aria-label="Breadcrumb">
                    <template v-for="(crumb, i) in crumbs" :key="i">
                        <Icon v-if="i > 0" name="chevron-right" size="sm" class="shrink-0 text-neutral-300" />
                        <Link
                            v-if="crumb.href"
                            :href="crumb.href"
                            class="shrink-0 text-neutral-500 hover:text-neutral-800 transition"
                        >
                            {{ crumb.label }}
                        </Link>
                        <span v-else class="truncate font-medium text-neutral-900">{{ crumb.label }}</span>
                    </template>
                </nav>

                <div class="ml-auto flex items-center gap-3">
                    <!-- Search -->
                    <form class="relative hidden md:block" role="search" @submit.prevent="submitSearch">
                        <Icon
                            name="magnifying-glass"
                            size="sm"
                            class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-neutral-400"
                        />
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="t('donors.search.placeholder')"
                            :aria-label="t('common.actions.search')"
                            class="w-72 rounded-lg border-neutral-200 bg-white py-1.5 pl-9 pr-10 text-[13px] shadow-[inset_0_1px_2px_rgb(13_21_38/0.03)] placeholder:text-neutral-400 transition hover:border-neutral-300 focus:border-brand-600 focus:shadow-ring focus:outline-none focus:ring-0"
                        />
                        <span
                            class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 rounded-[5px] border border-b-2 border-neutral-200 bg-white px-1.5 text-[10.5px] font-semibold text-neutral-500"
                            aria-hidden="true"
                        >⌘K</span>
                    </form>

                    <!-- User -->
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-left transition hover:bg-neutral-50"
                            >
                                <span
                                    class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-sm font-semibold text-brand-800"
                                >
                                    {{ (user?.name ?? '?').slice(0, 1) }}
                                </span>
                                <span class="hidden sm:block">
                                    <span class="block text-sm font-semibold leading-tight text-neutral-800">{{ user?.name }}</span>
                                    <span class="block text-xs leading-tight text-neutral-500">{{ role?.label }}</span>
                                </span>
                                <Icon name="chevron-down" size="sm" class="hidden text-neutral-400 sm:block" />
                            </button>
                        </template>
                        <template #content>
                            <DropdownLink :href="route('profile.show')">
                                Profile
                            </DropdownLink>
                            <div class="border-t border-neutral-100" />
                            <form @submit.prevent="logout">
                                <DropdownLink as="button">
                                    Log out
                                </DropdownLink>
                            </form>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Page content (pages render their own PageHeader) -->
            <main class="flex-1">
                <slot />
            </main>
        </div>
    </div>
</template>
