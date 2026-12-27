<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import TurnstileWidget from '@/components/TurnstileWidget.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useAuth } from '@/composables/useAuth';
import { store } from '@/routes/contact';
import { index as events } from '@/routes/events';

defineProps<{ email: string }>();

const { user } = useAuth();
const turnstile = useTemplateRef('turnstile');
</script>

<template>
    <Head title="Contact us" />

    <div class="grid max-w-xl gap-8 p-4 py-8 md:p-6">
        <PageHeader
            title="Contact Us"
            description="Get in touch with the organisers"
        />
        <dl class="grid gap-4">
            <div>
                <dt class="font-semibold">Email</dt>
                <dd>
                    <a
                        :href="`mailto:${email}`"
                        class="break-all underline underline-offset-4"
                        >{{ email }}</a
                    >
                </dd>
            </div>
            <div>
                <dt class="font-semibold">Facebook</dt>
                <dd>
                    <a
                        href="https://www.facebook.com/groups/repaircafelb"
                        class="underline underline-offset-4"
                        >Repair Café LB Facebook Group</a
                    >
                </dd>
            </div>
            <div>
                <dt class="font-semibold">Location</dt>
                <dd>
                    Come say hello at one of our
                    <Link :href="events()" class="underline underline-offset-4"
                        >events</Link
                    >! Check the details of each event to find out where it’s
                    being held
                </dd>
            </div>
        </dl>
        <div class="grid gap-3">
            <h2 class="text-lg font-semibold">Send Us a Message</h2>
            <h3 class="font-semibold">What can we help you with?</h3>
            <ul class="list-disc space-y-1 pl-6">
                <li>Questions about bringing items for repair</li>
                <li>Volunteering opportunities</li>
                <li>Event dates and locations</li>
                <li>General inquiries about our services</li>
                <li>Partnerships and collaborations</li>
            </ul>
        </div>
        <Form
            v-bind="store.form()"
            :reset-on-success="['subject', 'message']"
            class="grid gap-6"
            v-slot="{ errors, processing }"
            @finish="turnstile?.reset()"
        >
            <div class="grid gap-2">
                <Label for="name">Your name</Label>
                <Input
                    id="name"
                    name="name"
                    class="h-10"
                    autocomplete="name"
                    :default-value="user?.name"
                    required
                    :aria-invalid="!!errors.name"
                />
                <InputError :message="errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="email">Your email address</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    class="h-10"
                    autocomplete="email"
                    :default-value="user?.email"
                    required
                    :aria-invalid="!!errors.email"
                />
                <InputError :message="errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="subject">Subject</Label>
                <Input
                    id="subject"
                    name="subject"
                    class="h-10"
                    maxlength="150"
                    required
                    :aria-invalid="!!errors.subject"
                />
                <InputError :message="errors.subject" />
            </div>
            <div class="grid gap-2">
                <Label for="message">Message</Label>
                <Textarea
                    id="message"
                    name="message"
                    class="min-h-40"
                    maxlength="2000"
                    required
                    :aria-invalid="!!errors.message"
                />
                <InputError :message="errors.message" />
            </div>
            <TurnstileWidget
                ref="turnstile"
                :error="errors['cf-turnstile-response']"
            />
            <Button size="lg" class="justify-self-start" :disabled="processing"
                >Send message</Button
            >
        </Form>
    </div>
</template>
