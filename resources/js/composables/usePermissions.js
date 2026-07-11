import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Front-end mirror of the App\Enum\Role capability bitmask. The middleware
 * shares a resolved capability map (auth.can) so the UI can gate elements
 * without knowing about bit values.
 */
export function usePermissions() {
    const page = usePage();

    const user = computed(() => page.props.auth?.user ?? null);
    const role = computed(() => page.props.auth?.role ?? null);
    const capabilities = computed(() => page.props.auth?.can ?? {});

    const isSuperAdmin = computed(() => user.value?.is_super_admin === true);

    const can = (capability) => {
        if (isSuperAdmin.value) return true;
        return capabilities.value[capability] === true;
    };

    const canAny = (list) => list.some((c) => can(c));
    const canAll = (list) => list.every((c) => can(c));

    const hasRole = (roleName) => role.value?.name === roleName;

    return { user, role, capabilities, isSuperAdmin, can, canAny, canAll, hasRole };
}
