<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import DisclaimerField from '@/components/DisclaimerField.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import ItemNumber from '@/components/ItemNumber.vue';
import RepairerControl from '@/components/RepairerControl.vue';
import SelectInput from '@/components/SelectInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { longDate, shortDate, time } from '@/lib/dates';
import { show as showEvent } from '@/routes/events';
import { destroy, edit } from '@/routes/items';
import {
    destroy as cancelBooking,
    store as storeBooking,
} from '@/routes/items/bookings';
import { store as storeNote } from '@/routes/items/notes';
import type { EventSummary, Item, Option } from '@/types';

defineProps<{
    item: Item;
    notes: {
        id: number;
        note: string;
        author: string | null;
        created_at: string;
        new_status: string | null;
    }[];
    bookableEvents: EventSummary[];
    can: {
        update: boolean;
        delete: boolean;
        addNote: boolean;
        updateStatus: boolean;
        take: boolean;
    };
    statuses: Option[];
}>();

const eventId = ref('');
const status = ref('');
</script>

<template>
    <Head :title="`Item ${item.id}: ${item.description}`" />

    <div class="mx-auto grid w-full max-w-4xl gap-10 p-4 md:p-6">
        <div class="grid gap-4">
            <header class="flex items-start gap-4">
                <ItemNumber :id="item.id" size="large" />
                <div class="grid min-w-0 justify-items-start gap-2">
                    <h1
                        class="text-2xl font-semibold tracking-tight text-balance break-words"
                    >
                        {{ item.description }}
                    </h1>
                    <StatusBadge :status="item.status" />
                </div>
            </header>
            <p v-if="item.owner === undefined" class="text-muted-foreground">
                Give this number when you bring your item in. We use it to keep
                track of the repair.
            </p>
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-muted-foreground">Type</dt>
                    <dd>{{ item.category.name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Power</dt>
                    <dd>{{ item.powered.label }}</dd>
                </div>
                <div v-if="item.owner !== undefined">
                    <dt class="text-sm text-muted-foreground">Owner</dt>
                    <dd>{{ item.owner ?? 'Not known' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-sm text-muted-foreground">
                        What’s wrong with it
                    </dt>
                    <dd class="max-w-prose break-words whitespace-pre-line">
                        {{ item.issue }}
                    </dd>
                </div>
            </dl>
            <div v-if="can.update || can.delete" class="flex flex-wrap gap-3">
                <Button v-if="can.update" variant="outline" as-child>
                    <Link :href="edit(item.id)">Edit</Link>
                </Button>
                <ConfirmButton
                    v-if="can.delete"
                    :url="destroy.url(item.id)"
                    title="Remove this item?"
                    description="It will be taken off your list, and any bookings will be cancelled."
                    confirm-label="Remove item"
                >
                    <Button variant="ghost">Remove</Button>
                </ConfirmButton>
            </div>
        </div>

        <section class="grid gap-4">
            <h2 class="text-lg font-semibold">Events</h2>
            <ul v-if="item.bookings?.length" class="divide-y rounded-xl border">
                <li
                    v-for="booking in item.bookings"
                    :key="booking.event.id"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <div>
                        <Link
                            :href="showEvent(booking.event.id)"
                            class="font-medium underline underline-offset-4"
                            >{{ longDate(booking.event.starts_at) }}</Link
                        >
                        <p class="text-sm text-muted-foreground">
                            {{ booking.event.venue.name }}.
                            <template v-if="booking.checked_in_at"
                                >Checked in at
                                {{ time(booking.checked_in_at) }}.</template
                            >
                            <template v-else-if="booking.event.has_finished"
                                >Not checked in.</template
                            >
                            <template v-else>Booked in.</template>
                            <template v-if="booking.outcome">
                                Outcome: {{ booking.outcome }}.</template
                            >
                        </p>
                        <RepairerControl
                            v-if="booking.repairer || can.take"
                            class="mt-2"
                            :event-id="booking.event.id"
                            :item-id="item.id"
                            :repairer="booking.repairer"
                            :can-take="can.take && !booking.event.has_finished"
                        />
                    </div>
                    <ConfirmButton
                        v-if="booking.can_cancel && can.update"
                        :url="
                            cancelBooking.url({
                                item: item.id,
                                event: booking.event.id,
                            })
                        "
                        title="Cancel this booking?"
                        description="The item stays in your list, so you can book it into another event."
                        confirm-label="Cancel booking"
                    >
                        <Button variant="outline" size="sm"
                            >Cancel booking</Button
                        >
                    </ConfirmButton>
                </li>
            </ul>
            <EmptyState v-else>Not booked into an event yet.</EmptyState>

            <Form
                v-if="bookableEvents.length"
                v-bind="storeBooking.form(item.id)"
                :options="{ preserveScroll: true }"
                class="grid gap-4 rounded-xl border p-4"
                v-slot="{ errors, processing }"
                @success="eventId = ''"
            >
                <div class="grid gap-2">
                    <Label for="event_id">Book into an event</Label>
                    <SelectInput
                        id="event_id"
                        v-model="eventId"
                        name="event_id"
                        required
                    >
                        <option value="" disabled>Choose an event</option>
                        <option
                            v-for="event in bookableEvents"
                            :key="event.id"
                            :value="String(event.id)"
                        >
                            {{ longDate(event.starts_at) }},
                            {{ event.venue.name }}
                        </option>
                    </SelectInput>
                    <InputError :message="errors.event_id" />
                </div>
                <DisclaimerField
                    v-if="!item.disclaimer_accepted"
                    :error="errors.disclaimer"
                />
                <Button class="justify-self-start" :disabled="processing"
                    >Book it in</Button
                >
            </Form>
        </section>

        <section v-if="notes.length || can.addNote" class="grid gap-4">
            <h2 class="text-lg font-semibold">Repair history</h2>
            <Form
                v-if="can.addNote"
                v-bind="storeNote.form(item.id)"
                :options="{ preserveScroll: true }"
                reset-on-success
                class="grid gap-4 rounded-xl border p-4"
                v-slot="{ errors, processing }"
                @success="status = ''"
            >
                <div v-if="can.updateStatus" class="grid gap-2">
                    <Label for="status">Status</Label>
                    <SelectInput id="status" v-model="status" name="status">
                        <option value="">
                            No change ({{ item.status.label }})
                        </option>
                        <option
                            v-for="option in statuses.filter(
                                ({ value }) => value !== item.status.value,
                            )"
                            :key="option.value"
                            :value="option.value"
                        >
                            {{ option.label }}
                        </option>
                    </SelectInput>
                    <InputError :message="errors.status" />
                </div>
                <div class="grid gap-2">
                    <Label for="note">Note</Label>
                    <Textarea
                        id="note"
                        name="note"
                        maxlength="5000"
                        aria-describedby="note-help"
                        :aria-invalid="!!errors.note"
                    />
                    <p id="note-help" class="text-sm text-muted-foreground">
                        {{
                            item.owner === undefined
                                ? 'Anything our fixers should know. Everyone who helps at events can read this, and we email it to your fixer if you have one.'
                                : 'What you found, what you did, any parts needed. The owner can read this, and we email it to them about an hour later.'
                        }}
                    </p>
                    <InputError :message="errors.note" />
                </div>
                <Button class="justify-self-start" :disabled="processing"
                    >Save</Button
                >
            </Form>
            <ol v-if="notes.length" class="grid gap-4">
                <li
                    v-for="note in notes"
                    :key="note.id"
                    class="rounded-xl border p-4"
                >
                    <p
                        v-if="note.note"
                        class="mb-2 max-w-prose break-words whitespace-pre-line"
                    >
                        {{ note.note }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ note.author ?? 'A former volunteer' }},
                        {{ shortDate(note.created_at)
                        }}{{
                            note.new_status
                                ? `. Marked as ${note.new_status}`
                                : ''
                        }}
                    </p>
                </li>
            </ol>
        </section>
    </div>
</template>
