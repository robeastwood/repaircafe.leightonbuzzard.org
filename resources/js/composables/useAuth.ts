import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** The signed-in person, if there is one, and what they may do. */
export function useAuth() {
    const page = usePage();
    const user = computed(() => page.props.auth.user);

    return {
        user,
        can: (permission: string) =>
            page.props.auth.permissions.includes(permission),
    };
}
