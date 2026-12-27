<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import DisclaimerField from '@/components/DisclaimerField.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import SelectInput from '@/components/SelectInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { longDate, shortDate, time } from '@/lib/dates';
import { show as showEvent } from '@/routes/events';
import { destroy, edit } from '@/routes/items';
import {
    destroy as cancelBooking,
    store as storeBooking,
} from '@/routes/items/bookings';
import type { EventSummary, Item } from '@/types';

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
    can: { update: boolean; delete: boolean };
}>();

const eventId = ref('');
</script>

<template>
    <Head :title="item.description" />

    <div class="mx-auto grid w-full max-w-4xl gap-10 p-4 md:p-6">
        <div class="grid gap-4">
            <PageHeader
                :title="item.description"
                :description="`Item ${item.id}`"
            >
                <StatusBadge :status="item.status" />
            </PageHeader>
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-muted-foreground">Type</dt>
                    <dd>{{ item.category.name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Power</dt>
                    <dd>{{ item.powered.label }}</dd>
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

        <section v-if="notes.length" class="grid gap-4">
            <h2 class="text-lg font-semibold">Repair history</h2>
            <ol class="grid gap-4">
                <li
                    v-for="note in notes"
                    :key="note.id"
                    class="rounded-xl border p-4"
                >
                    <p class="max-w-prose break-words whitespace-pre-line">
                        {{ note.note }}
                    </p>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ note.author ?? 'A former volunteer' }},
                        {{ shortDate(note.created_at) }}
                        <template v-if="note.new_status"
                            >. Marked as {{ note.new_status }}</template
                        >
                    </p>
                </li>
            </ol>
        </section>
    </div>
</template>
