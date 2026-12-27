<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import {
    ClipboardCheck,
    Clock,
    Mail,
    MapPin,
    Plus,
    Printer,
    Wrench,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import RsvpController from '@/actions/App/Http/Controllers/RsvpController';
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import DisclaimerField from '@/components/DisclaimerField.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import ItemCard from '@/components/ItemCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAuth } from '@/composables/useAuth';
import { longDate, plural, timeRange } from '@/lib/dates';
import { login, register } from '@/routes';
import { cards, destroy, edit } from '@/routes/events';
import { index as checkIn } from '@/routes/events/check-in';
import { index as repairs } from '@/routes/events/items';
import { index as messages } from '@/routes/events/messages';
import { create as addItem } from '@/routes/items';
import { store as storeBooking } from '@/routes/items/bookings';
import { edit as volunteering } from '@/routes/volunteering';
import type { Attendance, EventSummary, Item, Option } from '@/types';

const props = defineProps<{
    event: EventSummary;
    skills: string[];
    team: { fixers: string[]; helpers: string[] } | null;
    attendanceOptions: Option<Attendance>[];
    myItems: Item[];
    bookableItems: Item[];
    can: {
        checkIn: boolean;
        viewItems: boolean;
        printCards: boolean;
        email: boolean;
        update: boolean;
        delete: boolean;
    };
}>();

const { user } = useAuth();

const chosenItemId = ref('');
const chosenItem = computed(() =>
    props.bookableItems.find((item) => String(item.id) === chosenItemId.value),
);

const saving = ref(false);
const rsvpError = ref<string>();
const attend = (attendance: Attendance) => {
    router.put(
        RsvpController.update.url(props.event.id),
        { attendance },
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
            onError: (errors) => (rsvpError.value = errors.attendance),
        },
    );
};

const optionLabels: Record<Attendance, string> = {
    visiting: 'I’m coming along',
    helping: 'I’ll help out',
    fixing: 'I’ll be fixing',
};
</script>

<template>
    <Head :title="longDate(event.starts_at)" />

    <div class="grid gap-10 p-4 py-8 md:p-6">
        <div class="grid gap-4">
            <PageHeader :title="longDate(event.starts_at)">
                <AttendanceBadge
                    v-if="event.my_attendance && !event.has_finished"
                    :attendance="event.my_attendance"
                />
            </PageHeader>
            <ul class="grid gap-2">
                <li class="flex items-start gap-2">
                    <Clock
                        class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ timeRange(event.starts_at, event.ends_at) }}
                </li>
                <li class="flex items-start gap-2">
                    <MapPin
                        class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span>
                        {{ event.venue.name }}
                        <span
                            v-if="event.venue.description"
                            class="block text-sm text-muted-foreground"
                            >{{ event.venue.description }}</span
                        >
                    </span>
                </li>
            </ul>
            <p>
                {{ plural(event.items_count ?? 0, 'item') }} booked in,
                {{ plural(event.fixers_count ?? 0, 'fixer') }} and
                {{ plural(event.helpers_count ?? 0, 'helper') }}
                {{ event.has_finished ? 'came along' : 'coming' }}.
                <template v-if="skills.length"
                    >Skills: {{ skills.join(', ') }}.</template
                >
            </p>
            <p v-if="event.has_finished" class="rounded-xl bg-muted p-4">
                This event has finished.
            </p>
        </div>

        <section
            v-if="Object.values(can).some(Boolean)"
            class="grid gap-3 rounded-xl bg-muted p-4"
        >
            <h2 class="text-lg font-semibold">Running this event</h2>
            <div class="flex flex-wrap gap-3">
                <Button v-if="can.checkIn" size="lg" as-child>
                    <Link :href="checkIn(event.id)"
                        ><ClipboardCheck aria-hidden="true" /> Check in</Link
                    >
                </Button>
                <Button
                    v-if="can.viewItems"
                    size="lg"
                    :variant="can.checkIn ? 'outline' : 'default'"
                    as-child
                >
                    <Link :href="repairs(event.id)"
                        ><Wrench aria-hidden="true" /> Repairs</Link
                    >
                </Button>
                <Button
                    v-if="can.printCards"
                    size="lg"
                    variant="outline"
                    as-child
                >
                    <Link :href="cards(event.id)"
                        ><Printer aria-hidden="true" /> Item cards</Link
                    >
                </Button>
                <Button v-if="can.email" size="lg" variant="outline" as-child>
                    <Link :href="messages(event.id)"
                        ><Mail aria-hidden="true" /> Email people</Link
                    >
                </Button>
                <Button v-if="can.update" size="lg" variant="outline" as-child>
                    <Link :href="edit(event.id)">Edit</Link>
                </Button>
                <ConfirmButton
                    v-if="can.delete"
                    :url="destroy.url(event.id)"
                    title="Cancel this event?"
                    description="It comes off the website, along with its bookings. We email the people who were coming."
                    confirm-label="Cancel event"
                >
                    <Button size="lg" variant="ghost">Cancel event</Button>
                </ConfirmButton>
            </div>
        </section>

        <section
            v-if="!user && !event.has_finished"
            class="grid justify-items-start gap-4 rounded-xl border p-6"
        >
            <h2 class="text-lg font-semibold">Bringing something along?</h2>
            <p>
                Register and tell us about your item first. It saves time on the
                day, and our fixers can come prepared. You’re welcome to just
                turn up, too.
            </p>
            <div class="flex flex-wrap gap-3">
                <Button as-child
                    ><Link :href="register()">Register</Link></Button
                >
                <Button variant="outline" as-child>
                    <Link :href="login()">Log in</Link>
                </Button>
            </div>
        </section>

        <template v-if="user">
            <section v-if="!event.has_finished" class="grid gap-3">
                <h2 class="text-lg font-semibold">Are you coming?</h2>
                <div class="flex flex-wrap gap-3">
                    <Button
                        v-for="option in attendanceOptions"
                        :key="option.value"
                        size="lg"
                        :variant="
                            event.my_attendance === option.value
                                ? 'default'
                                : 'outline'
                        "
                        :aria-pressed="event.my_attendance === option.value"
                        :disabled="saving"
                        @click="attend(option.value)"
                        >{{ optionLabels[option.value] }}</Button
                    >
                    <ConfirmButton
                        v-if="event.my_attendance"
                        :url="RsvpController.destroy.url(event.id)"
                        title="Not coming after all?"
                        :description="
                            myItems.length
                                ? 'This also cancels the items you have booked into this event. They stay in your list, so you can book them into another one.'
                                : 'You can change your mind at any time before the event.'
                        "
                        confirm-label="I can’t make it"
                    >
                        <Button size="lg" variant="ghost"
                            >I can’t make it</Button
                        >
                    </ConfirmButton>
                </div>
                <InputError :message="rsvpError" />
                <p
                    v-if="attendanceOptions.length === 1"
                    class="text-sm text-muted-foreground"
                >
                    Would you like to help at our events?
                    <Link
                        :href="volunteering()"
                        class="underline underline-offset-4"
                        >Offer to help</Link
                    >
                </p>
            </section>

            <section class="grid gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">
                        Your items at this event
                    </h2>
                    <Button
                        v-if="!event.has_finished"
                        variant="outline"
                        as-child
                    >
                        <Link :href="addItem({ query: { event: event.id } })"
                            ><Plus aria-hidden="true" /> Add a new item</Link
                        >
                    </Button>
                </div>
                <ItemCard v-for="item in myItems" :key="item.id" :item="item" />
                <EmptyState v-if="!myItems.length">{{
                    event.has_finished
                        ? 'You had nothing booked into this event.'
                        : 'You have nothing booked in yet.'
                }}</EmptyState>

                <Form
                    v-if="bookableItems.length"
                    v-bind="storeBooking.form(Number(chosenItemId || 0))"
                    :options="{ preserveScroll: true }"
                    class="grid gap-4 rounded-xl border p-4"
                    v-slot="{ errors, processing }"
                    @success="chosenItemId = ''"
                >
                    <input type="hidden" name="event_id" :value="event.id" />
                    <div class="grid gap-2">
                        <Label for="item">Book in one of your items</Label>
                        <SelectInput id="item" v-model="chosenItemId" required>
                            <option value="" disabled>Choose an item</option>
                            <option
                                v-for="item in bookableItems"
                                :key="item.id"
                                :value="String(item.id)"
                            >
                                {{ item.id }}: {{ item.description }}
                            </option>
                        </SelectInput>
                        <InputError :message="errors.event_id" />
                    </div>
                    <DisclaimerField
                        v-if="chosenItem && !chosenItem.disclaimer_accepted"
                        :error="errors.disclaimer"
                    />
                    <Button
                        class="justify-self-start"
                        :disabled="processing || !chosenItemId"
                        >Book it in</Button
                    >
                </Form>
            </section>
        </template>

        <section v-if="team" class="grid gap-3">
            <h2 class="text-lg font-semibold">The team</h2>
            <dl class="grid gap-3 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-muted-foreground">Fixers</dt>
                    <dd>{{ team.fixers.join(', ') || 'Nobody yet' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Helpers</dt>
                    <dd>{{ team.helpers.join(', ') || 'Nobody yet' }}</dd>
                </div>
            </dl>
        </section>
    </div>
</template>
