import { ref, watch } from 'vue';

/**
 * Animated count-up for headline figures. `value` eases from 0 to `target`
 * over `duration` ms once `trigger` turns true (expo-out, so it lands softly).
 * Jumps straight to the target when the visitor prefers reduced motion.
 */
export function useCountUp(target, trigger, duration = 1600) {
    const value = ref(0);
    let raf = null;

    const run = () => {
        const reduced = typeof window !== 'undefined'
            && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (reduced || target <= 0) {
            value.value = target;
            return;
        }

        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(2, -10 * progress);

            value.value = progress === 1 ? target : Math.round(target * eased);

            if (progress < 1) {
                raf = requestAnimationFrame(tick);
            }
        };

        raf = requestAnimationFrame(tick);
    };

    watch(trigger, (visible) => {
        if (visible) {
            if (raf) cancelAnimationFrame(raf);
            run();
        }
    }, { immediate: true });

    return value;
}
