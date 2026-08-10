<template>
    <Head :title="t('give.title')" />

    <div :class="{ dark: isDark }">
        <div class="min-h-screen bg-charcoal-50 text-charcoal-900 antialiased transition-colors duration-300 dark:bg-night-950 dark:text-white dark:[color-scheme:dark]">
            <header class="sticky inset-x-0 top-0 z-40">
                <div class="bg-charcoal-950 text-white">
                    <div class="mx-auto flex h-9 max-w-6xl items-center justify-between px-4 sm:px-6">
                        <p class="-skew-x-12 bg-gold-500 px-2.5 py-0.5 text-[10px] font-extrabold uppercase italic tracking-[0.22em] text-charcoal-950">
                            <span class="inline-block skew-x-12">{{ t('transparency.life.tagline') }}</span>
                        </p>
                        <button
                            type="button"
                            class="flex h-6 w-6 cursor-pointer items-center justify-center rounded-full text-white/70 transition duration-200 hover:text-gold-400"
                            :aria-label="isDark ? t('transparency.nav.theme_light') : t('transparency.nav.theme_dark')"
                            @click="toggle"
                        >
                            <svg
                                v-if="isDark"
                                class="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                aria-hidden="true"
                            >
                                <circle
                                    cx="12"
                                    cy="12"
                                    r="4.5"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                />
                                <path
                                    d="M12 2.5v2m0 15v2m9.5-9.5h-2m-15 0h-2m16.3-6.8l-1.5 1.5M6.7 17.3l-1.5 1.5m14.1 0l-1.5-1.5M6.7 6.7L5.2 5.2"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                />
                            </svg>
                            <svg
                                v-else
                                class="h-4 w-4"
                                viewBox="0 0 24 24"
                                fill="none"
                                aria-hidden="true"
                            >
                                <path
                                    d="M20.5 14.5A8.5 8.5 0 019.5 3.5a8.5 8.5 0 1011 11z"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linejoin="round"
                                />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="border-b border-charcoal-100 bg-white/95 backdrop-blur-xl transition-colors duration-300 dark:border-white/10 dark:bg-night-950/90">
                    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                        <a
                            :href="route('home')"
                            class="flex items-center gap-3"
                        >
                            <img
                                src="/images/logo-mark.png"
                                alt=""
                                class="h-10 w-10 object-contain dark:rounded-lg dark:bg-white dark:p-0.5"
                            />
                            <span class="leading-none">
                                <span class="block text-lg font-extrabold tracking-tight text-charcoal-900 dark:text-white">
                                    Petra<span class="text-gold-500">.</span>
                                </span>
                                <span class="mt-0.5 hidden text-[9px] font-bold uppercase tracking-[0.3em] text-charcoal-400 dark:text-white/40 min-[360px]:block">
                                    Elderly Centre
                                </span>
                            </span>
                        </a>
                        <a
                            :href="route('home')"
                            class="rounded-full border-2 border-charcoal-950 px-4 py-2 text-xs font-extrabold uppercase tracking-[0.12em] text-charcoal-950 transition duration-200 hover:bg-charcoal-950 hover:text-white dark:border-white/25 dark:text-white/85 dark:hover:border-white dark:hover:bg-white dark:hover:text-charcoal-950 sm:px-5"
                        >
                            {{ t('give.back_to_ledger') }}
                        </a>
                    </nav>
                </div>
            </header>

            <main class="relative overflow-hidden">
                <div
                    class="pointer-events-none absolute -right-28 -top-16 h-80 w-80 rounded-full border-[24px] border-gold-500/15 dark:border-gold-500/10"
                    aria-hidden="true"
                />
                <div
                    class="pointer-events-none absolute -bottom-28 -left-28 h-64 w-64 rounded-full bg-gold-500/10"
                    aria-hidden="true"
                />

                <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[0.9fr_1.1fr] lg:items-start lg:gap-16 lg:py-20">
                    <section class="lg:sticky lg:top-32 lg:py-6">
                        <PetalMark class="h-8 w-12 text-gold-500" />

                        <p class="mt-5 inline-block -skew-x-12 bg-charcoal-950 px-3.5 py-1.5 text-[11px] font-bold uppercase tracking-[0.2em] text-gold-400 dark:bg-gold-500 dark:text-charcoal-950">
                            <span class="inline-block skew-x-12">{{ t('give.eyebrow') }}</span>
                        </p>
                        <h1 class="mt-5 max-w-xl text-4xl font-black leading-[1.06] tracking-tight text-charcoal-950 dark:text-white sm:text-5xl">
                            {{ heading }}
                        </h1>
                        <span
                            class="mt-5 block h-1.5 w-14 -skew-x-12 bg-gold-500"
                            aria-hidden="true"
                        />
                        <p class="mt-5 max-w-lg text-base leading-relaxed text-charcoal-600 dark:text-white/60 sm:text-lg">
                            {{ t('give.hero_body') }}
                        </p>

                        <div class="mt-8 grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                            <div
                                v-for="item in TRUST_ITEMS"
                                :key="item.key"
                                class="flex items-start gap-3.5 rounded-2xl border-2 border-charcoal-100 bg-white p-4 dark:border-white/10 dark:bg-white/[0.04]"
                            >
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold-500 text-charcoal-950">
                                    <svg
                                        class="h-[18px] w-[18px]"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        aria-hidden="true"
                                    >
                                        <path
                                            :d="item.icon"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </span>
                                <div>
                                    <h2 class="text-sm font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t(`give.trust.${item.key}.title`) }}
                                    </h2>
                                    <p class="mt-1 text-xs leading-relaxed text-charcoal-500 dark:text-white/45">
                                        {{ t(`give.trust.${item.key}.body`) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section>
                        <div class="overflow-hidden rounded-t-2xl bg-white shadow-overlay dark:bg-night-900">
                            <div class="relative overflow-hidden bg-charcoal-950 px-6 py-6 sm:px-8">
                                <PetalMark class="absolute -right-2 -top-2 h-12 w-20 rotate-12 text-gold-500/25" />
                                <div class="flex items-start gap-4">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gold-500 text-charcoal-950">
                                        <svg
                                            class="h-5 w-5"
                                            viewBox="0 0 24 24"
                                            fill="currentColor"
                                            aria-hidden="true"
                                        >
                                            <path d="M12 21s-7-4.5-9.5-9A5.5 5.5 0 0112 6.6 5.5 5.5 0 0121.5 12c-2.5 4.5-9.5 9-9.5 9z" />
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-lg font-extrabold tracking-tight text-white">
                                            {{ t('give.form.title') }}
                                        </h2>
                                        <p class="mt-1 text-sm leading-relaxed text-white/55">
                                            {{ t('give.form.body') }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="px-6 py-7 sm:px-8">
                                <div
                                    v-if="!enabled"
                                    class="mb-6 flex items-start gap-2.5 rounded-xl border-2 border-amber-200 bg-amber-50 px-4 py-3.5 text-sm leading-relaxed text-amber-800 dark:border-amber-400/20 dark:bg-amber-400/10 dark:text-amber-200"
                                >
                                    <svg
                                        class="mt-0.5 h-4 w-4 shrink-0"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M12 8v5m0 3.5v.5M4 20h16L12 4 4 20z"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                    <span>{{ t('give.sandbox') }}</span>
                                </div>

                                <form
                                    v-if="view === 'form'"
                                    novalidate
                                    @submit.prevent="submit"
                                >
                                    <p class="text-sm leading-relaxed text-charcoal-600 dark:text-white/60">
                                        {{ t('give.intro') }}
                                    </p>

                                    <div class="mt-6">
                                        <label
                                            for="give-amount"
                                            class="block text-xs font-extrabold uppercase tracking-[0.14em] text-charcoal-800 dark:text-white/80"
                                        >
                                            {{ t('give.fields.amount') }}
                                        </label>
                                        <div class="relative mt-2">
                                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-xs font-extrabold text-charcoal-400 dark:text-white/35">TZS</span>
                                            <CurrencyInput
                                                id="give-amount"
                                                v-model="amount"
                                                name="amount"
                                                min="1000"
                                                :decimal-places="0"
                                                :error="!!errors.amount"
                                                unstyled
                                                class="block w-full rounded-xl border-2 bg-white py-3.5 pl-14 pr-4 text-base font-bold tabular-nums text-charcoal-950 outline-none transition placeholder:text-charcoal-300 focus:ring-4 dark:bg-white/5 dark:text-white"
                                                :class="errors.amount
                                                    ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                                    : 'border-charcoal-200 hover:border-charcoal-400 focus:border-gold-500 focus:ring-gold-500/15 dark:border-white/10 dark:hover:border-white/20'"
                                            />
                                        </div>
                                        <InputError
                                            :message="errors.amount ? errors.amount[0] : ''"
                                            class="mt-2"
                                        />

                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <span class="sr-only">{{ t('give.quick_pick') }}</span>
                                            <button
                                                v-for="value in QUICK_PICKS"
                                                :key="value"
                                                type="button"
                                                class="rounded-full border-2 px-3.5 py-2 text-sm font-bold tabular-nums transition"
                                                :class="Number(amount) === value
                                                    ? 'border-charcoal-950 bg-charcoal-950 text-gold-400'
                                                    : 'border-charcoal-200 bg-white text-charcoal-600 hover:border-charcoal-950 hover:text-charcoal-950 dark:border-white/10 dark:bg-white/5 dark:text-white/60 dark:hover:border-gold-500/50 dark:hover:text-gold-400'"
                                                @click="pickAmount(value)"
                                            >
                                                {{ money(value) }}
                                            </button>
                                        </div>
                                    </div>

                                    <div class="mt-6">
                                        <label
                                            for="give-phone"
                                            class="block text-xs font-extrabold uppercase tracking-[0.14em] text-charcoal-800 dark:text-white/80"
                                        >
                                            {{ t('give.fields.phone') }}
                                        </label>
                                        <input
                                            id="give-phone"
                                            v-model="phone"
                                            name="phone"
                                            type="tel"
                                            inputmode="tel"
                                            autocomplete="tel"
                                            :placeholder="t('give.phone_placeholder')"
                                            class="mt-2 block w-full rounded-xl border-2 bg-white px-4 py-3.5 text-base text-charcoal-950 outline-none transition placeholder:text-charcoal-300 focus:ring-4 dark:bg-white/5 dark:text-white dark:placeholder:text-white/25"
                                            :class="errors.phone
                                                ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                                : 'border-charcoal-200 hover:border-charcoal-400 focus:border-gold-500 focus:ring-gold-500/15 dark:border-white/10 dark:hover:border-white/20'"
                                            :aria-invalid="!!errors.phone || undefined"
                                        />
                                        <InputError
                                            :message="errors.phone ? errors.phone[0] : ''"
                                            class="mt-2"
                                        />
                                    </div>

                                    <div class="mt-6">
                                        <label
                                            for="give-name"
                                            class="block text-xs font-extrabold uppercase tracking-[0.14em] text-charcoal-800 dark:text-white/80"
                                        >
                                            {{ t('give.fields.name') }}
                                        </label>
                                        <input
                                            id="give-name"
                                            v-model="name"
                                            name="name"
                                            type="text"
                                            autocomplete="name"
                                            maxlength="120"
                                            :placeholder="t('give.name_placeholder')"
                                            class="mt-2 block w-full rounded-xl border-2 bg-white px-4 py-3.5 text-base text-charcoal-950 outline-none transition placeholder:text-charcoal-300 focus:ring-4 dark:bg-white/5 dark:text-white dark:placeholder:text-white/25"
                                            :class="errors.name
                                                ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                                : 'border-charcoal-200 hover:border-charcoal-400 focus:border-gold-500 focus:ring-gold-500/15 dark:border-white/10 dark:hover:border-white/20'"
                                            :aria-invalid="!!errors.name || undefined"
                                        />
                                        <InputError
                                            :message="errors.name ? errors.name[0] : ''"
                                            class="mt-2"
                                        />
                                    </div>

                                    <div class="mt-6">
                                        <label
                                            for="give-reference"
                                            class="block text-xs font-extrabold uppercase tracking-[0.14em] text-charcoal-800 dark:text-white/80"
                                        >
                                            {{ t('give.fields.reference') }}
                                        </label>
                                        <input
                                            id="give-reference"
                                            v-model="formReference"
                                            name="reference"
                                            type="text"
                                            autocomplete="off"
                                            maxlength="40"
                                            :placeholder="t('give.reference_placeholder')"
                                            class="mt-2 block w-full rounded-xl border-2 bg-white px-4 py-3.5 font-mono text-sm text-charcoal-950 outline-none transition placeholder:text-charcoal-300 focus:ring-4 dark:bg-white/5 dark:text-white dark:placeholder:text-white/25"
                                            :class="errors.reference
                                                ? 'border-danger-500 focus:border-danger-500 focus:ring-danger-500/10'
                                                : 'border-charcoal-200 hover:border-charcoal-400 focus:border-gold-500 focus:ring-gold-500/15 dark:border-white/10 dark:hover:border-white/20'"
                                            :aria-invalid="!!errors.reference || undefined"
                                        />
                                        <InputError
                                            :message="errors.reference ? errors.reference[0] : ''"
                                            class="mt-2"
                                        />
                                        <p class="mt-2 text-xs leading-relaxed text-charcoal-500 dark:text-white/40">
                                            {{ t('give.reference_help') }}
                                        </p>
                                    </div>

                                    <button
                                        type="submit"
                                        :disabled="sending"
                                        class="mt-7 inline-flex w-full items-center justify-center gap-2 rounded-full bg-charcoal-950 px-6 py-4 text-sm font-extrabold uppercase tracking-wide text-white transition duration-300 ease-expo hover:scale-[1.01] hover:bg-gold-500 hover:text-charcoal-950 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60 dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                                    >
                                        <svg
                                            v-if="sending"
                                            class="h-4 w-4 animate-spin"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <circle
                                                class="opacity-25"
                                                cx="12"
                                                cy="12"
                                                r="10"
                                                stroke="currentColor"
                                                stroke-width="3"
                                            />
                                            <path
                                                class="opacity-75"
                                                fill="currentColor"
                                                d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"
                                            />
                                        </svg>
                                        {{ t('give.actions.send') }}
                                    </button>
                                </form>

                                <div
                                    v-else-if="view === 'waiting'"
                                    class="py-4 text-center"
                                >
                                    <svg
                                        class="mx-auto h-10 w-10 animate-spin text-gold-500"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        aria-hidden="true"
                                    >
                                        <circle
                                            class="opacity-25"
                                            cx="12"
                                            cy="12"
                                            r="10"
                                            stroke="currentColor"
                                            stroke-width="3"
                                        />
                                        <path
                                            class="opacity-75"
                                            fill="currentColor"
                                            d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"
                                        />
                                    </svg>
                                    <h2 class="mt-4 text-base font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t('give.waiting.title') }}
                                    </h2>
                                    <p class="mt-1 text-sm text-charcoal-500 dark:text-white/45">
                                        {{ t('give.waiting.hint') }}
                                    </p>
                                </div>

                                <div
                                    v-else-if="view === 'success'"
                                    class="py-4 text-center"
                                >
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/15">
                                        <svg
                                            class="h-7 w-7 text-success-600"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M5 13l4 4L19 7"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </div>
                                    <h2 class="mt-4 text-base font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t('give.success.title') }}
                                    </h2>
                                    <p class="mt-1 text-sm text-charcoal-500 dark:text-white/45">
                                        {{ t('give.success.body') }}
                                    </p>
                                    <p
                                        v-if="reference"
                                        class="mt-3 font-mono text-xs text-charcoal-400 dark:text-white/35"
                                    >
                                        {{ t('give.success.reference', { reference }) }}
                                    </p>
                                </div>

                                <div
                                    v-else-if="view === 'failed'"
                                    class="py-4 text-center"
                                >
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-danger-50 dark:bg-danger-500/15">
                                        <svg
                                            class="h-7 w-7 text-danger-600"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M6 6l12 12M18 6L6 18"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                    </div>
                                    <h2 class="mt-4 text-base font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t('give.failed.title') }}
                                    </h2>
                                    <p class="mt-1 text-sm text-charcoal-500 dark:text-white/45">
                                        {{ failureMessage || t('give.failed.body') }}
                                    </p>
                                    <button
                                        type="button"
                                        class="mt-5 w-full rounded-full bg-charcoal-950 px-6 py-3.5 text-sm font-extrabold uppercase tracking-wide text-white transition duration-200 hover:bg-gold-500 hover:text-charcoal-950 dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                                        @click="reset"
                                    >
                                        {{ t('give.actions.try_again') }}
                                    </button>
                                </div>

                                <div
                                    v-else-if="view === 'sandbox'"
                                    class="py-4 text-center"
                                >
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-warning-50 dark:bg-warning-500/15">
                                        <svg
                                            class="h-7 w-7 text-warning-600"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M12 8v5m0 3.5v.5"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                    </div>
                                    <h2 class="mt-4 text-base font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t('give.sandbox_recorded.title') }}
                                    </h2>
                                    <p class="mt-1 text-sm text-charcoal-500 dark:text-white/45">
                                        {{ t('give.sandbox_recorded.body') }}
                                    </p>
                                    <p
                                        v-if="reference"
                                        class="mt-3 font-mono text-xs text-charcoal-400 dark:text-white/35"
                                    >
                                        {{ t('give.success.reference', { reference }) }}
                                    </p>
                                    <button
                                        type="button"
                                        class="mt-5 w-full rounded-full bg-charcoal-950 px-6 py-3.5 text-sm font-extrabold uppercase tracking-wide text-white transition duration-200 hover:bg-gold-500 hover:text-charcoal-950 dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                                        @click="reset"
                                    >
                                        {{ t('give.actions.try_again') }}
                                    </button>
                                </div>

                                <div
                                    v-else-if="view === 'expired'"
                                    class="py-4 text-center"
                                >
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-danger-50 dark:bg-danger-500/15">
                                        <svg
                                            class="h-7 w-7 text-danger-600"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M6 6l12 12M18 6L6 18"
                                                stroke="currentColor"
                                                stroke-width="2.5"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                    </div>
                                    <h2 class="mt-4 text-base font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t('give.expired.title') }}
                                    </h2>
                                    <p class="mt-1 text-sm text-charcoal-500 dark:text-white/45">
                                        {{ t('give.expired.body') }}
                                    </p>
                                    <button
                                        type="button"
                                        class="mt-5 w-full rounded-full bg-charcoal-950 px-6 py-3.5 text-sm font-extrabold uppercase tracking-wide text-white transition duration-200 hover:bg-gold-500 hover:text-charcoal-950 dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                                        @click="reset"
                                    >
                                        {{ t('give.actions.try_again') }}
                                    </button>
                                </div>

                                <div
                                    v-else
                                    class="py-4 text-center"
                                >
                                    <h2 class="text-base font-extrabold text-charcoal-950 dark:text-white">
                                        {{ t('give.timeout.title') }}
                                    </h2>
                                    <p class="mt-1 text-sm text-charcoal-500 dark:text-white/45">
                                        {{ t('give.timeout.body') }}
                                    </p>
                                    <button
                                        type="button"
                                        class="mt-5 w-full rounded-full bg-charcoal-950 px-6 py-3.5 text-sm font-extrabold uppercase tracking-wide text-white transition duration-200 hover:bg-gold-500 hover:text-charcoal-950 dark:bg-gold-500 dark:text-charcoal-950 dark:hover:bg-white"
                                        @click="reset"
                                    >
                                        {{ t('give.actions.try_again') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <ReceiptEdge class="block h-2.5 w-full text-white dark:text-night-900" />
                    </section>
                </div>
            </main>

            <footer class="bg-charcoal-950 text-white">
                <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-xs text-white/45 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <p>{{ t('give.footer') }}</p>
                    <p class="font-bold uppercase tracking-[0.18em] text-gold-500/80">
                        {{ t('give.footer_note') }}
                    </p>
                </div>
            </footer>
        </div>
    </div>
</template>

<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import InputError from '@/Components/InputError.vue';
import PetalMark from '@/Components/Transparency/PetalMark.vue';
import ReceiptEdge from '@/Components/Transparency/ReceiptEdge.vue';
import { useI18n } from '@/composables/useI18n';
import { useTheme } from '@/composables/useTheme';

const props = defineProps({
    context: { type: Object, default: () => ({ title: null, suggested_amount: null }) },
    enabled: { type: Boolean, default: false },
    pushUrl: { type: String, required: true },
});

const { t } = useI18n();
const { isDark, toggle } = useTheme();

// Quick-pick chips (TZS). The suggested amount from the link (if any) seeds the field.
const QUICK_PICKS = [10000, 25000, 50000, 100000];

const TRUST_ITEMS = [
    {
        key: 'secure',
        icon: 'M8 11V8a4 4 0 118 0v3m-9 0h10a2 2 0 012 2v6H5v-6a2 2 0 012-2z',
    },
    {
        key: 'transparent',
        icon: 'M4 20h16M6 16l4-4 3 2 5-6',
    },
    {
        key: 'private',
        icon: 'M12 12a4 4 0 100-8 4 4 0 000 8zm-7 8a7 7 0 0114 0',
    },
];

const amount = ref(props.context.suggested_amount ?? '');
const phone = ref('');
// Optional donor attribution: the payer's name and a quoted donation-form
// reference (e.g. PETRA-2026-000001). Both are surfaced back as 422 field errors.
const name = ref('');
const formReference = ref('');

// Screen state machine: form → waiting → success | failed | timeout | expired,
// or form → sandbox when the gateway is off (no prompt will ever arrive, so we
// never enter the waiting/polling state).
const view = ref('form');
const reference = ref('');
const failureMessage = ref('');
const sending = ref(false);
const errors = ref({});

// Polling: every 3s, giving up after 40 attempts (~2 minutes).
const POLL_MS = 3000;
const MAX_POLLS = 40;
let poll = null;
let polls = 0;
let statusUrl = '';

const money = (v) => Number(v ?? 0).toLocaleString('en-US');

const heading = computed(() => (props.context.title
    ? t('give.supporting', { name: props.context.title })
    : t('give.title')));

const pickAmount = (value) => {
    amount.value = value;
};

const startPolling = () => {
    if (!poll && !document.hidden) {
        poll = window.setInterval(checkStatus, POLL_MS);
    }
};

const stopPolling = () => {
    if (poll) {
        window.clearInterval(poll);
        poll = null;
    }
};

// Pause polling while the tab is backgrounded (saves needless requests), and
// resume it on return — but only while we are still waiting for a result.
const handleVisibility = () => {
    if (view.value !== 'waiting') {
        return;
    }

    if (document.hidden) {
        stopPolling();
    } else {
        startPolling();
    }
};

const checkStatus = async () => {
    polls += 1;

    try {
        const { data } = await window.axios.get(statusUrl);

        if (data.status === 'Success') {
            teardown();
            view.value = 'success';
            return;
        }

        if (data.status === 'Failed') {
            teardown();
            failureMessage.value = data.message ?? '';
            view.value = 'failed';
            return;
        }

        // The request window has elapsed — stop polling and let the visitor
        // start over. A late settlement is still possible server-side.
        if (data.status === 'Expired') {
            teardown();
            view.value = 'expired';
            return;
        }
    } catch (e) {
        // A transient poll error is not terminal — the next tick retries.
    }

    if (polls >= MAX_POLLS) {
        teardown();
        view.value = 'timeout';
    }
};

const submit = async () => {
    if (sending.value) {
        return;
    }

    errors.value = {};
    sending.value = true;

    try {
        const { data } = await window.axios.post(props.pushUrl, {
            phone: phone.value,
            amount: Number(amount.value) || 0,
            name: name.value,
            reference: formReference.value,
        });

        reference.value = data.reference;

        if (data.enabled === false) {
            view.value = 'sandbox';
            return;
        }

        statusUrl = data.status_url;
        polls = 0;
        view.value = 'waiting';

        stopPolling();
        document.addEventListener('visibilitychange', handleVisibility);
        startPolling();
    } catch (e) {
        if (e.response && e.response.status === 422) {
            errors.value = e.response.data.errors ?? {};
        } else {
            errors.value = { phone: [t('give.failed.body')] };
        }
    } finally {
        sending.value = false;
    }
};

// Stop polling and detach the visibility listener — the terminal transition for
// every waiting → done path, plus component teardown.
const teardown = () => {
    stopPolling();
    document.removeEventListener('visibilitychange', handleVisibility);
};

const reset = () => {
    teardown();
    reference.value = '';
    name.value = '';
    formReference.value = '';
    failureMessage.value = '';
    errors.value = {};
    view.value = 'form';
};

onUnmounted(teardown);
</script>
