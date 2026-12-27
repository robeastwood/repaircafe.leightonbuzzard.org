<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import DisclaimerField from '@/components/DisclaimerField.vue';
import InputError from '@/components/InputError.vue';
import ItemForm from '@/components/ItemForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { longDate } from '@/lib/dates';
import { store } from '@/routes/items';
import type { Category, EventSummary, Option } from '@/types';

const props = defineProps<{
    categories: Category[];
    powerSources: Option[];
    events: EventSummary[];
    eventId: number | null;
}>();

const eventId = ref(
    props.events.some((event) => event.id === props.eventId)
        ? String(props.eventId)
        : '',
);
</script>

<template>
    <Head title="Add an item" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 md:p-6">
        <PageHeader
            title="Add an item"
            description="Tell us about something that needs mending."
        />
        <Form
            v-bind="store.form()"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <ItemForm
                :categories="categories"
                :power-sources="powerSources"
                :errors="errors"
            />
            <div class="grid gap-2">
                <Label for="event_id">Which event will you bring it to?</Label>
                <SelectInput id="event_id" v-model="eventId" name="event_id">
                    <option value="">I’ll decide later</option>
                    <option
                        v-for="event in events"
                        :key="event.id"
                        :value="String(event.id)"
                    >
                        {{ longDate(event.starts_at) }}, {{ event.venue.name }}
                    </option>
                </SelectInput>
                <InputError :message="errors.event_id" />
            </div>
            <DisclaimerField :error="errors.disclaimer" />
            <Button
                size="lg"
                class="justify-self-start"
                :disabled="processing"
                >{{ eventId ? 'Add and book in' : 'Add item' }}</Button
            >
        </Form>
    </div>
</template>
