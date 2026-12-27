<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import EventForm from '@/components/EventForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { plural } from '@/lib/dates';
import { show, update } from '@/routes/events';
import type { EventFormValues, Venue } from '@/types';

defineProps<{
    eventId: number;
    values: EventFormValues;
    venues: Venue[];
    peopleToTell: number;
}>();
</script>

<template>
    <Head title="Edit event" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 py-8 md:p-6">
        <PageHeader title="Edit event" />
        <Form
            v-bind="update.form(eventId)"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <EventForm :venues="venues" :values="values" :errors="errors" />
            <div v-if="peopleToTell" class="flex items-start gap-3">
                <Checkbox
                    id="tell_people"
                    name="tell_people"
                    value="1"
                    :default-value="true"
                    class="mt-0.5 size-5"
                />
                <Label for="tell_people" class="grid gap-1">
                    Email the
                    {{ plural(peopleToTell, 'person', 'people') }} coming
                    <span class="font-normal text-muted-foreground"
                        >Only sent if the venue, date or times change.</span
                    >
                </Label>
            </div>
            <div class="flex gap-3">
                <Button size="lg" :disabled="processing">Save changes</Button>
                <Button size="lg" variant="ghost" as-child>
                    <Link :href="show(eventId)">Go back</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
