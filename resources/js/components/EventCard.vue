<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AttendanceBadge from '@/components/AttendanceBadge.vue';
import {
    dayOfMonth,
    longDate,
    monthName,
    plural,
    timeRange,
} from '@/lib/dates';
import { show } from '@/routes/events';
import type { EventSummary } from '@/types';

defineProps<{ event: EventSummary }>();
</script>

<template>
    <Link
        :href="show(event.id)"
        class="flex items-start gap-4 rounded-xl border bg-card p-4 transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
    >
        <span
            class="grid w-14 shrink-0 place-items-center rounded-lg bg-brand py-2 text-brand-foreground"
            aria-hidden="true"
        >
            <span class="text-2xl leading-none font-semibold">{{
                dayOfMonth(event.starts_at)
            }}</span>
            <span class="mt-1 text-xs uppercase">{{
                monthName(event.starts_at)
            }}</span>
        </span>
        <span class="grid min-w-0 gap-1">
            <span class="font-semibold">{{ longDate(event.starts_at) }}</span>
            <span class="text-sm text-muted-foreground">
                {{ timeRange(event.starts_at, event.ends_at) }},
                {{ event.venue.name }}
            </span>
            <span class="text-sm text-muted-foreground">
                {{ plural(event.items_count ?? 0, 'item') }} booked in,
                {{ plural(event.fixers_count ?? 0, 'fixer') }}
                {{ event.has_finished ? 'came' : 'so far' }}
            </span>
            <AttendanceBadge
                v-if="event.my_attendance && !event.has_finished"
                :attendance="event.my_attendance"
                class="mt-1 w-fit"
            />
        </span>
    </Link>
</template>
