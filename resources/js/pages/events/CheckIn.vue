<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref } from 'vue';
import CheckInVisitor from '@/components/CheckInVisitor.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { longDate, plural } from '@/lib/dates';
import { show as showEvent } from '@/routes/events';
import { index as checkIn } from '@/routes/events/check-in';
import { create as walkIn } from '@/routes/events/walk-in';
import type { EventSummary, Visitor } from '@/types';

const props = defineProps<{
    event: EventSummary;
    isOpen: boolean;
    search: string;
    visitors: Visitor[];
}>();

const search = ref(props.search);

watchDebounced(
    search,
    (value) => {
        if (value.trim() !== props.search) {
            router.get(
                checkIn.url(props.event.id),
                value.trim() ? { search: value.trim() } : {},
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['visitors', 'search'],
                },
            );
        }
    },
    { debounce: 300 },
);

const isWaiting = (visitor: Visitor) =>
    visitor.items.some((item) => item.is_booked && !item.checked_in_at);

const sections = computed(() =>
    props.search
        ? [{ title: 'Search results', visitors: props.visitors }]
        : [
              { title: 'Expected', visitors: props.visitors.filter(isWaiting) },
              {
                  title: 'Checked in',
                  visitors: props.visitors.filter(
                      (visitor) => !isWaiting(visitor),
                  ),
              },
          ].filter((section) => section.visitors.length),
);

const booked = computed(() =>
    props.visitors.flatMap((visitor) =>
        visitor.items.filter((item) => item.is_booked),
    ),
);
const arrived = computed(
    () => booked.value.filter((item) => item.checked_in_at).length,
);
</script>

<template>
    <Head title="Check in" />

    <div class="grid gap-6 p-4 py-8 md:p-6">
        <PageHeader title="Check in">
            <Link
                :href="showEvent(event.id)"
                class="underline underline-offset-4"
                >{{ longDate(event.starts_at) }}</Link
            >
        </PageHeader>

        <p v-if="!isOpen" class="rounded-xl bg-muted p-4">
            Check-in opens on the day of the event. Until then, you can see who
            is expected.
        </p>

        <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
            <div class="grid gap-2">
                <Label for="search">Find an item or visitor</Label>
                <Input
                    id="search"
                    v-model="search"
                    type="search"
                    class="h-11"
                    placeholder="Item number, name or email"
                    autocomplete="off"
                />
            </div>
            <Button v-if="isOpen" size="lg" variant="outline" as-child>
                <Link :href="walkIn(event.id)"
                    ><Plus aria-hidden="true" /> New visitor</Link
                >
            </Button>
        </div>

        <p
            v-if="!props.search && booked.length"
            class="text-sm text-muted-foreground"
            role="status"
        >
            {{ arrived }} of {{ plural(booked.length, 'item') }} checked in
        </p>

        <section
            v-for="section in sections"
            :key="section.title"
            class="grid gap-4"
        >
            <h2 class="text-lg font-semibold">{{ section.title }}</h2>
            <CheckInVisitor
                v-for="visitor in section.visitors"
                :key="visitor.id ?? `item-${visitor.items[0].id}`"
                :visitor="visitor"
                :event-id="event.id"
                :is-open="isOpen"
            />
        </section>

        <EmptyState v-if="!visitors.length">{{
            props.search
                ? 'Nobody found. If they haven’t been before, add them as a new visitor.'
                : 'Nobody has booked anything in yet.'
        }}</EmptyState>
    </div>
</template>
