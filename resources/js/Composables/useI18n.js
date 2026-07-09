import { usePage } from '@inertiajs/vue3';

/**
 * Lightweight i18n backed by Laravel lang files, shared to the front-end via
 * HandleInertiaRequests (page.props.translations). Resolves dotted keys against
 * the nested translation object and interpolates :param / {param} placeholders.
 *
 *   const { t } = useI18n();
 *   t('donors.title')
 *   t('common.pagination.showing', { from: 1, to: 20, total: 57 })
 *
 * English-only today; a Swahili lang set drops in with no code change.
 */
export function useI18n() {
    const page = usePage();

    const resolve = (key) => {
        const dict = page.props.translations || {};
        return key.split('.').reduce((acc, part) => (acc && acc[part] !== undefined ? acc[part] : undefined), dict);
    };

    const interpolate = (str, params) =>
        str.replace(/[:{](\w+)}?/g, (match, name) =>
            params[name] !== undefined ? params[name] : match,
        );

    const t = (key, params = {}) => {
        const value = resolve(key);
        if (typeof value !== 'string') return key;
        return Object.keys(params).length ? interpolate(value, params) : value;
    };

    const locale = () => page.props.locale || 'en';

    return { t, locale };
}
