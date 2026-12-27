<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import EventCard from '@/components/EventCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/events';
import type { EventSummary } from '@/types';

defineProps<{
    events: EventSummary[];
    past: boolean;
    previousPage: string | null;
    nextPage: string | null;
    canCreate: boolean;
}>();
</script>

<template>
    <Head :title="past ? 'Past events' : 'Events'" />

    <div class="grid gap-6 p-4 py-8 md:p-6">
        <PageHeader
            :title="past ? 'Past events' : 'Upcoming events'"
            :description="
                past
                    ? undefined
                    : 'Choose an event to see the details or book in an item.'
            "
        >
            <Button v-if="canCreate" as-child>
                <Link :href="create()"
                    ><Plus aria-hidden="true" /> Add an event</Link
                >
            </Button>
        </PageHeader>
        <div class="grid gap-4">
            <EventCard v-for="event in events" :key="event.id" :event="event" />
            <EmptyState v-if="!events.length">{{
                past
                    ? 'There are no past events.'
                    : 'No events are planned yet. Check back soon.'
            }}</EmptyState>
        </div>
        <nav
            v-if="previousPage || nextPage"
            aria-label="More events"
            class="flex justify-between gap-3"
        >
            <Button v-if="previousPage" variant="outline" as-child>
                <Link :href="previousPage">Previous page</Link>
            </Button>
            <Button v-if="nextPage" variant="outline" class="ml-auto" as-child>
                <Link :href="nextPage">Next page</Link>
            </Button>
        </nav>
        <Link
            :href="past ? index() : index({ query: { past: 1 } })"
            class="justify-self-start underline underline-offset-4"
            >{{ past ? 'See upcoming events' : 'See past events' }}</Link
        >
    </div>
</template>
