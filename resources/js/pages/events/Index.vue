<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import EventCard from '@/components/EventCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import type { EventSummary } from '@/types';

defineProps<{ events: EventSummary[] }>();
</script>

<template>
    <Head title="Events" />

    <div class="grid gap-6 p-4 py-8 md:p-6">
        <PageHeader
            title="Upcoming events"
            description="Choose an event to see the details or book in an item."
        />
        <div class="grid gap-4">
            <EventCard v-for="event in events" :key="event.id" :event="event" />
            <EmptyState v-if="!events.length"
                >No events are planned yet. Check back soon.</EmptyState
            >
        </div>
    </div>
</template>
