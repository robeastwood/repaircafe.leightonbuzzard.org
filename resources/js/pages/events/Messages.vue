<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { longDate, plural, shortDate, time } from '@/lib/dates';
import { show as showEvent } from '@/routes/events';
import { store } from '@/routes/events/messages';
import type { EventSummary, Option } from '@/types';

const props = defineProps<{
    event: EventSummary;
    audiences: (Option & { count: number })[];
    unconfirmed: number;
    messages: {
        id: number;
        subject: string;
        body: string;
        audience: string;
        recipients_count: number;
        sender: string | null;
        created_at: string;
    }[];
}>();

const audience = ref('everyone');
const count = computed(
    () =>
        props.audiences.find(({ value }) => value === audience.value)?.count ??
        0,
);
</script>

<template>
    <Head title="Email people" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 py-8 md:p-6">
        <PageHeader title="Email people">
            <Link
                :href="showEvent(event.id)"
                class="underline underline-offset-4"
                >{{ longDate(event.starts_at) }}</Link
            >
        </PageHeader>

        <Form
            v-bind="store.form(event.id)"
            :options="{ preserveScroll: true }"
            reset-on-success
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="audience">Who to email</Label>
                <SelectInput
                    id="audience"
                    v-model="audience"
                    name="audience"
                    :aria-invalid="!!errors.audience"
                >
                    <option
                        v-for="option in audiences"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }} ({{ option.count }})
                    </option>
                </SelectInput>
                <p v-if="unconfirmed" class="text-sm text-muted-foreground">
                    Leaves out
                    {{ plural(unconfirmed, 'person', 'people') }} without a
                    confirmed email address.
                </p>
                <InputError :message="errors.audience" />
            </div>
            <div class="grid gap-2">
                <Label for="subject">Subject</Label>
                <Input
                    id="subject"
                    name="subject"
                    class="h-10"
                    required
                    maxlength="150"
                    :aria-invalid="!!errors.subject"
                />
                <InputError :message="errors.subject" />
            </div>
            <div class="grid gap-2">
                <Label for="body">Message</Label>
                <Textarea
                    id="body"
                    name="body"
                    class="min-h-48"
                    required
                    maxlength="5000"
                    aria-describedby="body-help"
                    :aria-invalid="!!errors.body"
                />
                <p id="body-help" class="text-sm text-muted-foreground">
                    Starts with “Hello” and their name, and ends with a link to
                    the event. Nobody sees who else it went to, and replies come
                    to the group’s address.
                </p>
                <InputError :message="errors.body" />
            </div>
            <Button
                size="lg"
                class="justify-self-start"
                :disabled="processing || !count"
                >{{
                    count
                        ? `Send to ${plural(count, 'person', 'people')}`
                        : 'Nobody to send to'
                }}</Button
            >
        </Form>

        <section v-if="messages.length" class="grid gap-4">
            <h2 class="text-lg font-semibold">Sent</h2>
            <article
                v-for="message in messages"
                :key="message.id"
                class="grid gap-2 rounded-xl border p-4"
            >
                <h3 class="font-medium break-words">{{ message.subject }}</h3>
                <p class="break-words whitespace-pre-line">
                    {{ message.body }}
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ message.audience }},
                    {{ plural(message.recipients_count, 'person', 'people') }}.
                    Sent by {{ message.sender ?? 'a former organiser' }},
                    {{ shortDate(message.created_at) }} at
                    {{ time(message.created_at) }}
                </p>
            </article>
        </section>
    </div>
</template>
