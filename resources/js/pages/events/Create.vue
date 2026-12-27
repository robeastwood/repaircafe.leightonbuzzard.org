<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import EventForm from '@/components/EventForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { store } from '@/routes/events';
import type { Venue } from '@/types';

defineProps<{ venues: Venue[] }>();
</script>

<template>
    <Head title="Add an event" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 py-8 md:p-6">
        <PageHeader
            title="Add an event"
            description="It appears on the website as soon as you save it."
        />
        <Form
            v-bind="store.form()"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <EventForm :venues="venues" :errors="errors" />
            <Button size="lg" class="justify-self-start" :disabled="processing"
                >Add event</Button
            >
        </Form>
    </div>
</template>
