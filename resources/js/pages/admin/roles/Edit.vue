<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import PageHeader from '@/components/PageHeader.vue';
import RoleForm from '@/components/RoleForm.vue';
import { Button } from '@/components/ui/button';
import { plural } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { destroy, index, update } from '@/routes/admin/roles';
import type { EditableRole, PermissionOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'Roles', href: index() },
        ],
    },
});

defineProps<{ role: EditableRole; permissions: PermissionOption[] }>();
</script>

<template>
    <Head :title="`Edit ${role.name}`" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 md:p-6">
        <PageHeader
            :title="`Edit ${role.name}`"
            :description="`Changes apply straight away to ${plural(role.users_count, 'person', 'people')}.`"
        />
        <Form
            v-bind="update.form(role.id)"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <RoleForm
                :role="role"
                :permissions="permissions"
                :errors="errors"
            />
            <Button size="lg" class="justify-self-start" :disabled="processing"
                >Save changes</Button
            >
        </Form>
        <ConfirmButton
            :url="destroy.url(role.id)"
            :title="`Delete ${role.name}?`"
            :description="`${plural(role.users_count, 'person loses', 'people lose')} this role and what it allows. This can’t be undone.`"
            confirm-label="Delete role"
        >
            <Button variant="outline" class="justify-self-start"
                >Delete this role</Button
            >
        </ConfirmButton>
    </div>
</template>
