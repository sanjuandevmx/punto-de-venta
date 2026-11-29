import { usePage } from '@inertiajs/vue3';
import { computed, type ComputedRef } from 'vue';
import type { User } from '@/types';

/**
 * Mirrors the backend permission check for UI purposes only. Every action is
 * still authorized again by Gates and route middleware on the server.
 */
export function usePermissions(): {
    can: (permission: string) => boolean;
    user: ComputedRef<User>;
} {
    const page = usePage();
    const user = computed(() => page.props.auth.user);

    const can = (permission: string): boolean => {
        const permissions = user.value?.permissions ?? [];

        if (permissions.includes('*') || permissions.includes(permission)) {
            return true;
        }

        return permissions.includes(`${permission.split('.')[0]}.*`);
    };

    return { can, user };
}
