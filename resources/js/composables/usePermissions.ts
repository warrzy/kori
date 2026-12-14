import { usePage } from '@inertiajs/vue3';
import type { Permission } from '@/types';

/** Affichage uniquement : les autorisations réelles sont vérifiées par le serveur. */
export function usePermissions() {
    const page = usePage();

    function can(permission: Permission): boolean {
        return page.props.auth.permissions.includes(permission);
    }

    return { can };
}
