import { ref } from 'vue';

const STORAGE_KEY = 'petra-public-theme';

// Module-level singleton so every component shares one theme state.
// Light is the default; dark only when the visitor chose it before.
const isDark = ref(
    typeof window !== 'undefined'
    && window.localStorage.getItem(STORAGE_KEY) === 'dark',
);

export function useTheme() {
    const toggle = () => {
        isDark.value = !isDark.value;
        window.localStorage.setItem(STORAGE_KEY, isDark.value ? 'dark' : 'light');
    };

    return { isDark, toggle };
}
