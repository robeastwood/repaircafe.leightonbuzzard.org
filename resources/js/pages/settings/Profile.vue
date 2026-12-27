<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { update as updateEmailChoices } from '@/routes/email-choices';
import { send } from '@/routes/verification';
import type { User } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const email = ref(user.value.email);
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile"
            description="Update your name and email address"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    v-model="email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="email !== user.email" class="grid gap-2">
                <Label for="current_password">Your password</Label>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                    aria-describedby="current-password-help"
                />
                <p
                    id="current-password-help"
                    class="text-sm text-muted-foreground"
                >
                    Needed to change your email address. We’ll send a link to
                    the new one to confirm it.
                </p>
                <InputError :message="errors.current_password" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Your email address is unverified.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="update-profile-button"
                    >Save</Button
                >
            </div>
        </Form>
    </div>

    <Form
        v-bind="updateEmailChoices.form()"
        :options="{ preserveScroll: true }"
        class="space-y-6"
        v-slot="{ processing }"
    >
        <Heading
            variant="small"
            title="Emails"
            description="We always email you about bookings, and about changes to events you’re coming to"
        />
        <div class="flex items-start gap-3">
            <Checkbox
                id="wants_event_reminders"
                name="wants_event_reminders"
                value="1"
                :default-value="user.wants_event_reminders"
                class="-mt-0.5"
            />
            <Label for="wants_event_reminders" class="leading-normal"
                >Remind me the day before an event</Label
            >
        </div>
        <div class="flex items-start gap-3">
            <Checkbox
                id="wants_repair_updates"
                name="wants_repair_updates"
                value="1"
                :default-value="user.wants_repair_updates"
                class="-mt-0.5"
            />
            <Label for="wants_repair_updates" class="leading-normal"
                >Tell me when there’s news about an item I own or am
                fixing</Label
            >
        </div>
        <Button :disabled="processing">Save choices</Button>
    </Form>

    <DeleteUser />
</template>
