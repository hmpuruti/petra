import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Scroll-reveal primitive: bind `el` to a template ref and `inView` flips to
 * true the first time the element enters the viewport. Pair it with
 * transition classes for entrance choreography; the global reduced-motion
 * rule collapses those transitions to instant, so nothing stays hidden.
 */
export function useInView(threshold = 0.2) {
    const el = ref(null);
    const inView = ref(false);
    let observer = null;

    onMounted(() => {
        if (!el.value || typeof IntersectionObserver === 'undefined') {
            inView.value = true;
            return;
        }

        // Already on screen (page opened mid-scroll, or a viewport tall enough
        // to show everything): reveal immediately — the observer's shrunken
        // root would otherwise never fire for content near the page bottom.
        const rect = el.value.getBoundingClientRect();
        if (rect.top < window.innerHeight && rect.bottom > 0) {
            inView.value = true;
            return;
        }

        observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    inView.value = true;
                    observer.disconnect();
                    observer = null;
                }
            },
            { threshold, rootMargin: '0px 0px -10% 0px' },
        );

        observer.observe(el.value);
    });

    onBeforeUnmount(() => observer?.disconnect());

    return { el, inView };
}
