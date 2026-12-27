<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays } from '@lucide/vue';
import { computed } from 'vue';
import ItemNumber from '@/components/ItemNumber.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { shortDate } from '@/lib/dates';
import { show } from '@/routes/items';
import type { Item } from '@/types';

const props = defineProps<{ item: Item }>();

const nextEvent = computed(
    () =>
        props.item.bookings?.findLast((booking) => !booking.event.has_finished)
            ?.event,
);
</script>

<template>
    <Link
        :href="show(item.id)"
        class="flex items-start gap-4 rounded-xl border bg-card p-4 transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
    >
        <ItemNumber :id="item.id" />
        <span class="grid min-w-0 flex-1 justify-items-start gap-1.5">
            <span class="font-semibold break-words">{{
                item.description
            }}</span>
            <span class="text-sm text-muted-foreground">
                {{ item.category.name
                }}{{ item.owner ? `, ${item.owner}` : '' }}
            </span>
            <span
                v-if="nextEvent"
                class="flex items-center gap-1.5 text-sm text-muted-foreground"
            >
                <CalendarDays class="size-4" aria-hidden="true" />
                Booked in for {{ shortDate(nextEvent.starts_at) }}
            </span>
            <StatusBadge :status="item.status" />
        </span>
    </Link>
</template>
