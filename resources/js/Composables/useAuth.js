import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useAuth() {
    const page = usePage();
    const user = computed(() => page.props.auth?.user || null);
    const permissions = computed(() => user.value?.permissions || []);
    const roles = computed(() => user.value?.roles || []);
    const isSimulation = computed(() => Boolean(page.props.app?.simulation_mode));
    const region = computed(() => page.props.app?.region || null);

    function hasRole(role) {
        return roles.value.includes(role);
    }

    function hasPermission(permission) {
        if (roles.value.includes('super_admin')) return true;
        return permissions.value.includes(permission);
    }

    return {
        user,
        roles,
        permissions,
        isSimulation,
        region,
        hasRole,
        hasPermission,
    };
}
