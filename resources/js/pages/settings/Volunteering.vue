<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import ConfirmButton from '@/components/ConfirmButton.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
    apply,
    edit,
    skills as saveSkills,
    withdraw,
} from '@/routes/volunteering';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Volunteering', href: edit() }] },
});

defineProps<{
    roles: {
        id: number;
        name: string;
        description: string | null;
        state: 'held' | 'pending' | 'open';
    }[];
    skills: { id: number; name: string; description: string | null }[];
    mySkills: number[];
}>();
</script>

<template>
    <Head title="Volunteering" />

    <h1 class="sr-only">Volunteering</h1>

    <div class="grid gap-6">
        <Heading
            variant="small"
            title="Offer to help"
            description="An organiser reviews every offer. Come once, or come every month."
        />
        <div
            v-for="role in roles"
            :key="role.id"
            class="grid gap-3 rounded-xl border p-4"
        >
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-medium">{{ role.name }}</h3>
                    <p class="text-sm text-muted-foreground">
                        {{ role.description }}
                    </p>
                </div>
                <Badge v-if="role.state === 'held'">Approved</Badge>
                <Badge v-else-if="role.state === 'pending'" variant="secondary"
                    >Waiting for approval</Badge
                >
            </div>
            <Form
                v-if="role.state === 'open'"
                v-bind="apply.form()"
                :options="{ preserveScroll: true }"
                class="grid gap-3"
                v-slot="{ errors, processing }"
            >
                <input type="hidden" name="role_id" :value="role.id" />
                <Label :for="`message-${role.id}`"
                    >Tell us a little about yourself (optional)</Label
                >
                <Textarea
                    :id="`message-${role.id}`"
                    name="message"
                    class="min-h-20"
                    maxlength="1000"
                />
                <InputError :message="errors.message ?? errors.role_id" />
                <Button class="justify-self-start" :disabled="processing"
                    >Offer to help as a {{ role.name.toLowerCase() }}</Button
                >
            </Form>
            <ConfirmButton
                v-if="role.state === 'pending'"
                :url="withdraw.url(role.id)"
                title="Withdraw your offer?"
                description="You can offer again whenever you like."
                confirm-label="Withdraw offer"
            >
                <Button variant="outline" size="sm" class="justify-self-start"
                    >Withdraw offer</Button
                >
            </ConfirmButton>
        </div>
    </div>

    <Form
        v-bind="saveSkills.form()"
        :options="{ preserveScroll: true }"
        class="grid gap-6"
        v-slot="{ errors, processing }"
    >
        <Heading
            variant="small"
            title="Your skills"
            description="We show the skills available at each event, without names, so visitors know what to bring."
        />
        <fieldset class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
            <legend class="sr-only">Your skills</legend>
            <div
                v-for="skill in skills"
                :key="skill.id"
                class="flex items-start gap-3"
            >
                <Checkbox
                    :id="`skill-${skill.id}`"
                    name="skills[]"
                    :value="String(skill.id)"
                    :default-value="mySkills.includes(skill.id)"
                    class="-mt-0.5"
                />
                <Label :for="`skill-${skill.id}`" class="leading-normal">{{
                    skill.name
                }}</Label>
            </div>
        </fieldset>
        <InputError :message="errors.skills" />
        <Button class="justify-self-start" :disabled="processing"
            >Save skills</Button
        >
    </Form>
</template>
