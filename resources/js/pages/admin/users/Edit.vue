<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { plural, shortDate } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { destroy, index, invite, update } from '@/routes/admin/users';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'People', href: index() },
        ],
    },
});

defineProps<{
    person: {
        id: number;
        name: string;
        email: string;
        is_verified: boolean;
        created_at: string | null;
        roles: number[];
        skills: string[];
        items_count: number;
        events_count: number;
    };
    roles: {
        id: number;
        name: string;
        description: string | null;
        can_assign: boolean;
    }[];
    can: { update: boolean; delete: boolean };
}>();
</script>

<template>
    <Head :title="person.name" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 md:p-6">
        <div class="grid gap-3">
            <PageHeader :title="person.name" />
            <p class="text-muted-foreground">
                <template v-if="person.created_at"
                    >Joined {{ shortDate(person.created_at) }}. </template
                >{{ plural(person.items_count, 'item') }},
                {{ plural(person.events_count, 'event') }}.
                <template v-if="person.skills.length"
                    >Skills: {{ person.skills.join(', ') }}.</template
                >
            </p>
            <div
                v-if="!person.is_verified"
                class="grid gap-3 rounded-xl bg-muted p-4"
            >
                <p>
                    They haven’t confirmed their email address yet, so they
                    can’t use their account and we don’t email them about
                    events.
                </p>
                <Form
                    v-if="can.update"
                    v-bind="invite.form(person.id)"
                    :options="{ preserveScroll: true }"
                    v-slot="{ processing }"
                >
                    <Button variant="outline" :disabled="processing"
                        >Email them an invitation</Button
                    >
                </Form>
            </div>
            <p v-if="!can.update" class="rounded-xl bg-muted p-4">
                This person can do things that you can’t, so you can’t change
                their account.
            </p>
        </div>

        <Form
            v-if="can.update"
            v-bind="update.form(person.id)"
            :options="{ preserveScroll: true }"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    name="name"
                    class="h-10"
                    :default-value="person.name"
                    required
                    maxlength="255"
                    autocomplete="off"
                    :aria-invalid="!!errors.name"
                />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    class="h-10"
                    :default-value="person.email"
                    required
                    maxlength="255"
                    autocomplete="off"
                    aria-describedby="email-help"
                    :aria-invalid="!!errors.email"
                />
                <p id="email-help" class="text-sm text-muted-foreground">
                    If you change this, we email them a link to confirm the new
                    address.
                </p>
                <InputError :message="errors.email" />
            </div>
            <fieldset class="grid gap-4">
                <legend class="mb-4 font-medium">Roles</legend>
                <div
                    v-for="role in roles"
                    :key="role.id"
                    class="flex items-start gap-3"
                >
                    <Checkbox
                        :id="`role-${role.id}`"
                        name="roles[]"
                        :value="String(role.id)"
                        :default-value="person.roles.includes(role.id)"
                        :disabled="!role.can_assign"
                        class="mt-0.5 size-5"
                    />
                    <Label :for="`role-${role.id}`" class="grid gap-1">
                        {{ role.name }}
                        <span class="font-normal text-muted-foreground">{{
                            role.description
                        }}</span>
                    </Label>
                </div>
                <InputError :message="errors.roles" />
            </fieldset>
            <Button size="lg" class="justify-self-start" :disabled="processing"
                >Save changes</Button
            >
        </Form>

        <section v-if="can.delete" class="grid gap-3 border-t pt-6">
            <h2 class="font-medium">Delete this account</h2>
            <p class="text-sm text-muted-foreground">
                Their items and repair history stay, without their name.
            </p>
            <ConfirmButton
                :url="destroy.url(person.id)"
                :title="`Delete ${person.name}’s account?`"
                description="This can’t be undone. Their items and repair history stay, without their name."
                confirm-label="Delete account"
            >
                <Button variant="outline" class="justify-self-start"
                    >Delete account</Button
                >
            </ConfirmButton>
        </section>
    </div>
</template>
