<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { plural } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { create, edit, index } from '@/routes/admin/roles';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'Roles', href: index() },
        ],
    },
});

defineProps<{
    roles: {
        id: number;
        name: string;
        description: string | null;
        is_system: boolean;
        is_open_to_applications: boolean;
        users_count: number;
        can_update: boolean;
    }[];
}>();
</script>

<template>
    <Head title="Roles" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader
            title="Roles"
            description="Everyone can add items and book them into events. Roles allow more."
        >
            <Button as-child>
                <Link :href="create()"
                    ><Plus aria-hidden="true" /> Add a role</Link
                >
            </Button>
        </PageHeader>
        <ul class="divide-y rounded-xl border">
            <li
                v-for="role in roles"
                :key="role.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <div class="min-w-0 flex-1 basis-56">
                    <h2 class="font-medium">
                        {{ role.name }}
                        <Badge
                            v-if="role.is_open_to_applications"
                            variant="secondary"
                            class="ml-1"
                            >Open to offers</Badge
                        >
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ role.description }}
                        {{ plural(role.users_count, 'person', 'people') }}.
                    </p>
                </div>
                <Button v-if="role.can_update" variant="outline" as-child>
                    <Link
                        :href="edit(role.id)"
                        :aria-label="`Edit ${role.name}`"
                        >Edit</Link
                    >
                </Button>
                <p
                    v-else-if="role.is_system"
                    class="text-sm text-muted-foreground"
                >
                    Always allows everything
                </p>
            </li>
        </ul>
    </div>
</template>
