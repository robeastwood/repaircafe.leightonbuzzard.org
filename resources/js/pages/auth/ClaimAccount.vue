<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { show as policy } from '@/routes/policies';

defineOptions({
    layout: {
        title: 'Choose a password',
        description: 'Then you can follow your repairs and book things in',
    },
});

defineProps<{ name: string; email: string; url: string }>();
</script>

<template>
    <Head title="Choose a password" />

    <Form
        :action="url"
        method="post"
        :reset-on-error="['password', 'password_confirmation']"
        class="grid gap-6"
        v-slot="{ errors, processing }"
    >
        <p class="text-center">
            {{ name }}<br />
            <span class="break-all text-muted-foreground">{{ email }}</span>
        </p>
        <!-- Lets password managers save the right login. -->
        <input
            type="email"
            autocomplete="username"
            :value="email"
            readonly
            hidden
        />
        <div class="grid gap-2">
            <Label for="password">Password</Label>
            <PasswordInput
                id="password"
                name="password"
                autocomplete="new-password"
                required
            />
            <InputError :message="errors.password" />
        </div>
        <div class="grid gap-2">
            <Label for="password_confirmation">Confirm password</Label>
            <PasswordInput
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                required
            />
        </div>
        <div class="grid gap-2">
            <div class="flex items-start gap-3">
                <Checkbox id="terms" name="terms" value="1" class="-mt-0.5" />
                <Label for="terms" class="block leading-normal font-normal">
                    I agree to the
                    <a
                        :href="policy.url('privacy-policy')"
                        target="_blank"
                        class="underline underline-offset-4"
                        >privacy policy</a
                    >
                    and
                    <a
                        :href="policy.url('health-and-safety')"
                        target="_blank"
                        class="underline underline-offset-4"
                        >health and safety policy</a
                    >
                </Label>
            </div>
            <InputError :message="errors.terms" />
        </div>
        <Button class="w-full" :disabled="processing">
            <Spinner v-if="processing" />
            Save and continue
        </Button>
    </Form>
</template>
