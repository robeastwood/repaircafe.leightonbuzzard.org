<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import ItemNumber from '@/components/ItemNumber.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { longDate, shortDate } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { index } from '@/routes/admin/removed';
import { restore as restoreEvent } from '@/routes/admin/removed/events';
import { restore as restoreItem } from '@/routes/admin/removed/items';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'Removed records', href: index() },
        ],
    },
});

defineProps<{
    events: {
        id: number;
        starts_at: string;
        venue: string;
        deleted_at: string;
    }[];
    items: {
        id: number;
        description: string;
        owner: string | null;
        deleted_at: string;
    }[];
}>();

const saving = ref(false);
const bringBack = (url: string) =>
    router.put(
        url,
        {},
        {
            preserveScroll: true,
            onStart: () => (saving.value = true),
            onFinish: () => (saving.value = false),
        },
    );
</script>

<template>
    <Head title="Removed records" />

    <div class="mx-auto grid w-full max-w-4xl gap-10 p-4 md:p-6">
        <PageHeader
            title="Removed records"
            description="The latest 100 of each. Bringing one back puts it where it was."
        />
        <section class="grid gap-4">
            <h2 class="text-lg font-semibold">Cancelled events</h2>
            <ul v-if="events.length" class="divide-y rounded-xl border">
                <li
                    v-for="event in events"
                    :key="event.id"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <div class="min-w-0 flex-1 basis-56">
                        <h3 class="font-medium">
                            {{ longDate(event.starts_at) }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ event.venue }}. Cancelled
                            {{ shortDate(event.deleted_at) }}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        :disabled="saving"
                        :aria-label="`Bring back the event on ${longDate(event.starts_at)}`"
                        @click="bringBack(restoreEvent.url(event.id))"
                        >Bring back</Button
                    >
                </li>
            </ul>
            <EmptyState v-else>No events have been cancelled.</EmptyState>
        </section>
        <section class="grid gap-4">
            <h2 class="text-lg font-semibold">Removed items</h2>
            <ul v-if="items.length" class="divide-y rounded-xl border">
                <li
                    v-for="item in items"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <ItemNumber :id="item.id" />
                    <div class="min-w-0 flex-1 basis-40">
                        <h3 class="font-medium break-words">
                            {{ item.description }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ item.owner ?? 'Owner not known' }}. Removed
                            {{ shortDate(item.deleted_at) }}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        :disabled="saving"
                        :aria-label="`Bring back item ${item.id}`"
                        @click="bringBack(restoreItem.url(item.id))"
                        >Bring back</Button
                    >
                </li>
            </ul>
            <EmptyState v-else>No items have been removed.</EmptyState>
        </section>
    </div>
</template>
