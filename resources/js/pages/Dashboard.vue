<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import EventCard from '@/components/EventCard.vue';
import ItemCard from '@/components/ItemCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/composables/useAuth';
import { plural } from '@/lib/dates';
import { index as reviewApplications } from '@/routes/admin/applications';
import { index as eventsIndex } from '@/routes/events';
import { create as addItem, index as itemsIndex } from '@/routes/items';
import { edit as volunteering } from '@/routes/volunteering';
import type { EventSummary, Item } from '@/types';

defineProps<{
    events: EventSummary[];
    items: Item[];
    pendingApplications: string[];
    applicationsToReview: number;
}>();

const { user } = useAuth();
</script>

<template>
    <Head title="Home" />

    <div class="mx-auto grid w-full max-w-4xl gap-10 p-4 md:p-6">
        <PageHeader :title="`Hello, ${user?.name}`">
            <Button as-child>
                <Link :href="addItem()"
                    ><Plus aria-hidden="true" /> Add an item</Link
                >
            </Button>
        </PageHeader>

        <p v-if="applicationsToReview" class="rounded-xl bg-muted p-4">
            {{ plural(applicationsToReview, 'offer') }} to help waiting.
            <Link
                :href="reviewApplications()"
                class="underline underline-offset-4"
                >Review offers</Link
            >
        </p>

        <p v-if="pendingApplications.length" class="rounded-xl bg-muted p-4">
            Thanks for offering to help as a
            {{ pendingApplications.join(' and ') }}. An organiser will review
            your offer soon.
        </p>

        <section class="grid gap-4">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-lg font-semibold">Upcoming events</h2>
                <Link
                    :href="eventsIndex()"
                    class="text-sm underline underline-offset-4"
                    >All events</Link
                >
            </div>
            <EventCard v-for="event in events" :key="event.id" :event="event" />
            <EmptyState v-if="!events.length"
                >No events are planned yet. Check back soon.</EmptyState
            >
        </section>

        <section class="grid gap-4">
            <div class="flex items-baseline justify-between gap-4">
                <h2 class="text-lg font-semibold">My items</h2>
                <Link
                    v-if="items.length"
                    :href="itemsIndex()"
                    class="text-sm underline underline-offset-4"
                    >All my items</Link
                >
            </div>
            <ItemCard v-for="item in items" :key="item.id" :item="item" />
            <EmptyState v-if="!items.length">
                <p>
                    Got something that needs mending? Add it here and our fixers
                    can be ready for it.
                </p>
                <Button variant="outline" as-child>
                    <Link :href="addItem()">Add your first item</Link>
                </Button>
            </EmptyState>
        </section>

        <p class="text-sm text-muted-foreground">
            Good at fixing things, or happy to help on the day?
            <Link :href="volunteering()" class="underline underline-offset-4"
                >Offer to help</Link
            >
        </p>
    </div>
</template>
