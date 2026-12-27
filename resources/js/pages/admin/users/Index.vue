<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageLinks from '@/components/PageLinks.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFilters } from '@/composables/useFilters';
import { plural } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { edit, index } from '@/routes/admin/users';
import type { Pages } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'People', href: index() },
        ],
    },
});

const props = defineProps<{
    users: {
        id: number;
        name: string;
        email: string;
        is_verified: boolean;
        roles: string[];
        items_count: number;
    }[];
    pages: Pages;
    filters: { search: string; role: string };
    roles: { id: number; name: string }[];
}>();

const filters = useFilters(index.url(), props.filters);
</script>

<template>
    <Head title="People" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader title="People" />
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="search">Find someone</Label>
                <Input
                    id="search"
                    v-model="filters.search"
                    type="search"
                    class="h-10"
                    placeholder="Name or email"
                />
            </div>
            <div class="grid gap-2">
                <Label for="role">Role</Label>
                <SelectInput id="role" v-model="filters.role">
                    <option value="">Everyone</option>
                    <option
                        v-for="role in roles"
                        :key="role.id"
                        :value="String(role.id)"
                    >
                        {{ role.name }}
                    </option>
                </SelectInput>
            </div>
        </div>
        <p class="text-sm text-muted-foreground" role="status">
            {{ plural(pages.total, 'person', 'people') }}
        </p>
        <ul v-if="users.length" class="divide-y rounded-xl border">
            <li v-for="user in users" :key="user.id">
                <Link
                    :href="edit(user.id)"
                    class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 p-4 hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <span class="min-w-0">
                        <span class="block font-medium break-words">{{
                            user.name
                        }}</span>
                        <span class="text-sm break-all text-muted-foreground"
                            >{{ user.email }}
                        </span>
                        <span class="block text-sm text-muted-foreground">
                            {{ plural(user.items_count, 'item')
                            }}{{
                                user.is_verified ? '' : ', email not confirmed'
                            }}
                        </span>
                    </span>
                    <span class="flex flex-wrap gap-2">
                        <Badge
                            v-for="role in user.roles"
                            :key="role"
                            variant="secondary"
                            >{{ role }}</Badge
                        >
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState v-else>Nobody matches.</EmptyState>
        <PageLinks :previous="pages.previous" :next="pages.next" />
    </div>
</template>
