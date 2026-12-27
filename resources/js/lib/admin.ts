import type { InertiaLinkProps } from '@inertiajs/vue3';
import {
    ChartColumn,
    HandHelping,
    KeyRound,
    MapPin,
    Shapes,
    Sparkles,
    Undo2,
    Users,
    Wrench,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { index as applications } from '@/routes/admin/applications';
import { index as items } from '@/routes/admin/items';
import { index as list } from '@/routes/admin/lists';
import { index as removed } from '@/routes/admin/removed';
import { show as reports } from '@/routes/admin/reports';
import { index as roles } from '@/routes/admin/roles';
import { index as users } from '@/routes/admin/users';

type AdminSection = {
    title: string;
    description: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: LucideIcon;
    permission: string;
    /** Open to fixers and volunteers too, so not a reason to show "Admin". */
    isShared?: boolean;
};

export const adminSections: AdminSection[] = [
    {
        title: 'Offers to help',
        description: 'Approve new fixers and volunteers',
        href: applications(),
        icon: HandHelping,
        permission: 'applications.review',
    },
    {
        title: 'People',
        description: 'Find someone, change their details or roles',
        href: users(),
        icon: Users,
        permission: 'users.manage',
    },
    {
        title: 'All items',
        description: 'Search everything that has been registered',
        href: items(),
        icon: Wrench,
        permission: 'items.view-any',
        isShared: true,
    },
    {
        title: 'Reports',
        description: 'Attendance, repairs and volunteers',
        href: reports(),
        icon: ChartColumn,
        permission: 'reports.view',
    },
    {
        title: 'Roles',
        description: 'Decide what each role allows',
        href: roles(),
        icon: KeyRound,
        permission: 'roles.manage',
    },
    {
        title: 'Venues',
        description: 'Where events are held',
        href: list('venues'),
        icon: MapPin,
        permission: 'reference.manage',
    },
    {
        title: 'Item types',
        description: 'The types people choose from',
        href: list('categories'),
        icon: Shapes,
        permission: 'reference.manage',
    },
    {
        title: 'Skills',
        description: 'What fixers can say they do',
        href: list('skills'),
        icon: Sparkles,
        permission: 'reference.manage',
    },
    {
        title: 'Removed records',
        description: 'Bring back an event or item',
        href: removed(),
        icon: Undo2,
        permission: 'records.restore',
    },
];
