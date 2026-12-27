import { CalendarDays, Home, Settings2, Wrench } from '@lucide/vue';
import { useAuth } from '@/composables/useAuth';
import { adminSections } from '@/lib/admin';
import { dashboard } from '@/routes';
import { index as admin } from '@/routes/admin';
import { index as events } from '@/routes/events';
import { index as items } from '@/routes/items';
import type { NavItem } from '@/types';

/** Shared by the sidebar and the bottom bar on phones. */
export function useMainNavigation(): NavItem[] {
    const { can } = useAuth();
    const isAdmin = adminSections.some(
        ({ permission, isShared }) => !isShared && can(permission),
    );

    return [
        { title: 'Home', href: dashboard(), icon: Home },
        { title: 'Events', href: events(), icon: CalendarDays },
        { title: 'My items', href: items(), icon: Wrench },
        ...(isAdmin
            ? [{ title: 'Admin', href: admin(), icon: Settings2 }]
            : []),
    ];
}
