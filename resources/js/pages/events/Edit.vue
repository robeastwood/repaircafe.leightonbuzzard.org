<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import EventForm from '@/components/EventForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { show, update } from '@/routes/events';
import type { EventFormValues, Venue } from '@/types';

defineProps<{ eventId: number; values: EventFormValues; venues: Venue[] }>();
</script>

<template>
    <Head title="Edit event" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 py-8 md:p-6">
        <PageHeader
            title="Edit event"
            description="People who are already coming aren’t told about changes automatically."
        />
        <Form
            v-bind="update.form(eventId)"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <EventForm :venues="venues" :values="values" :errors="errors" />
            <div class="flex gap-3">
                <Button size="lg" :disabled="processing">Save changes</Button>
                <Button size="lg" variant="ghost" as-child>
                    <Link :href="show(eventId)">Go back</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
