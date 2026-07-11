<script setup>
import { computed, onMounted, onUnmounted } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    event: { type: Object, required: true },
    feed: { type: Array, default: () => [] },
});

const { t } = useI18n();

// Big-screen money: grouped, no decimals — reads cleanly from across a hall.
const money = (v) => `${props.event.currency} ${Math.round(Number(v ?? 0)).toLocaleString('en-US')}`;

const progress = computed(() => Math.max(0, Math.min(100, Number(props.event.progress ?? 0))));
const progressLabel = computed(() => `${progress.value}%`);

const giftsLabel = computed(() =>
    props.event.gifts_count === 1 ? t('events.live.gifts_one') : t('events.live.gifts_many'),
);

const timeAgo = (minutes) =>
    minutes <= 0 ? t('events.live.just_now') : t('events.live.minutes_ago', { count: minutes });

// Poll the server every 10s, refreshing only the live props. Pause while the
// tab is hidden so a projector left running overnight doesn't hammer the app.
let poll = null;
const REFRESH_MS = 10_000;

const refresh = () => {
    if (document.hidden) {
        return;
    }
    router.reload({ only: ['event', 'feed'] });
};

onMounted(() => {
    poll = window.setInterval(refresh, REFRESH_MS);
});

onUnmounted(() => {
    if (poll) {
        window.clearInterval(poll);
    }
});
</script>

<template>
    <Head :title="`${event.name} — ${t('events.live.badge')}`" />

    <div class="live-scene min-h-screen w-full overflow-hidden bg-neutral-950 text-white">
        <div
            class="min-h-screen w-full bg-gradient-to-b from-brand-900 via-brand-950 to-neutral-950"
        >
            <div class="mx-auto flex min-h-screen max-w-[1600px] flex-col px-8 py-10 sm:px-14 sm:py-14">
                <!-- Masthead -->
                <header class="flex items-start justify-between gap-6">
                    <div class="flex items-center gap-5">
                        <!-- brightness-0 invert renders the charcoal lockup as a
                             white silhouette on the dark masthead gradient. -->
                        <ApplicationMark class="h-16 shrink-0 drop-shadow brightness-0 invert" />
                        <div class="min-w-0">
                            <h1 class="truncate text-4xl font-bold leading-tight tracking-tight sm:text-5xl">
                                {{ event.name }}
                            </h1>
                            <p class="mt-1 text-lg text-brand-200/90 sm:text-xl">
                                <span>{{ $fd(event.event_date) }}</span>
                                <span v-if="event.venue"> · {{ event.venue }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-3 rounded-full bg-white/10 px-5 py-2.5 backdrop-blur">
                        <span class="live-dot inline-block h-3.5 w-3.5 rounded-full bg-danger-500"></span>
                        <span class="text-lg font-semibold uppercase tracking-widest">{{ t('events.live.badge') }}</span>
                    </div>
                </header>

                <!-- Money -->
                <section class="mt-10 flex-1">
                    <div class="flex flex-wrap items-end justify-between gap-6">
                        <div>
                            <div class="text-xl uppercase tracking-widest text-brand-200/80 sm:text-2xl">
                                {{ t('events.live.raised') }}
                            </div>
                            <div class="mt-2 font-bold tabular-nums leading-none tracking-tight text-money">
                                {{ money(event.received) }}
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-lg uppercase tracking-widest text-brand-200/70 sm:text-xl">
                                {{ t('events.live.target') }}
                            </div>
                            <div class="mt-2 font-semibold tabular-nums leading-none text-target text-brand-100/90">
                                {{ money(event.target) }}
                            </div>
                        </div>
                    </div>

                    <!-- Oversized progress bar -->
                    <div class="mt-8">
                        <div class="relative h-12 w-full overflow-hidden rounded-full bg-white/10 sm:h-16">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-200 transition-[width] duration-1000 ease-out"
                                :style="{ width: `${progress}%` }"
                            ></div>
                        </div>
                        <div class="mt-4 flex items-center justify-between text-2xl font-semibold tabular-nums sm:text-3xl">
                            <span class="text-brand-100">{{ progressLabel }}</span>
                            <span class="text-brand-200/90">
                                {{ Number(event.gifts_count ?? 0).toLocaleString('en-US') }} {{ giftsLabel }}
                            </span>
                        </div>
                    </div>

                    <!-- Contributions feed -->
                    <div class="mt-10">
                        <h2 class="text-xl uppercase tracking-widest text-brand-200/70 sm:text-2xl">
                            {{ t('events.live.feed_title') }}
                        </h2>

                        <p v-if="feed.length === 0" class="mt-6 text-2xl text-brand-100/70">
                            {{ t('events.live.feed_empty') }}
                        </p>

                        <ul v-else class="mt-4 divide-y divide-white/10">
                            <li
                                v-for="gift in feed"
                                :key="gift.id"
                                class="flex items-center justify-between gap-6 py-4"
                            >
                                <div class="min-w-0">
                                    <span class="truncate text-3xl font-semibold sm:text-4xl">{{ gift.name }}</span>
                                    <span class="ml-3 text-xl text-brand-200/70">{{ timeAgo(gift.minutes_ago) }}</span>
                                </div>
                                <span class="shrink-0 text-3xl font-bold tabular-nums text-brand-100 sm:text-4xl">
                                    {{ money(gift.amount) }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>

                <!-- Footer -->
                <footer class="mt-10 border-t border-white/10 pt-6 text-center text-lg tracking-widest text-brand-200/60">
                    {{ t('events.live.footer') }}
                </footer>
            </div>
        </div>
    </div>
</template>

<style scoped>
/* Money figures sized to read from the back of a hall. */
.text-money {
    font-size: clamp(4rem, 9vw, 8rem);
}
.text-target {
    font-size: clamp(2rem, 3.5vw, 3.5rem);
}

.live-dot {
    box-shadow: 0 0 0 0 theme('colors.danger.500 / 0.7');
    animation: live-pulse 1.6s ease-out infinite;
}

@keyframes live-pulse {
    0% {
        box-shadow: 0 0 0 0 theme('colors.danger.500 / 0.7');
        opacity: 1;
    }
    70% {
        box-shadow: 0 0 0 14px theme('colors.danger.500 / 0');
        opacity: 0.85;
    }
    100% {
        box-shadow: 0 0 0 0 theme('colors.danger.500 / 0');
        opacity: 1;
    }
}

@media (prefers-reduced-motion: reduce) {
    .live-dot {
        animation: none;
    }
}
</style>
