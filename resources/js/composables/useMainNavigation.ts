import { CalendarDays, Home, Wrench } from '@lucide/vue';
import { dashboard } from '@/routes';
import { index as events } from '@/routes/events';
import { index as items } from '@/routes/items';
import type { NavItem } from '@/types';

/** Shared by the sidebar and the bottom bar on phones. */
export function useMainNavigation(): NavItem[] {
    return [
        { title: 'Home', href: dashboard(), icon: Home },
        { title: 'Events', href: events(), icon: CalendarDays },
        { title: 'My items', href: items(), icon: Wrench },
    ];
}
