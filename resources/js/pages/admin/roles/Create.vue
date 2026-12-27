<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import RoleForm from '@/components/RoleForm.vue';
import { Button } from '@/components/ui/button';
import { index as admin } from '@/routes/admin';
import { create, index, store } from '@/routes/admin/roles';
import type { PermissionOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'Roles', href: index() },
            { title: 'Add', href: create() },
        ],
    },
});

defineProps<{ permissions: PermissionOption[] }>();
</script>

<template>
    <Head title="Add a role" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 md:p-6">
        <PageHeader title="Add a role" />
        <Form
            v-bind="store.form()"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <RoleForm :permissions="permissions" :errors="errors" />
            <Button size="lg" class="justify-self-start" :disabled="processing"
                >Add role</Button
            >
        </Form>
    </div>
</template>
