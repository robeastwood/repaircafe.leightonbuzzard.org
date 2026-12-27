<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { plural, shortDate } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { download, show } from '@/routes/admin/reports';
import { show as showEvent } from '@/routes/events';
import type { ItemFigures, PeopleFigures } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'Reports', href: show() },
        ],
    },
});

const props = defineProps<{
    from: string;
    to: string;
    totals: { events: number } & ItemFigures & PeopleFigures;
    events: ({
        id: number;
        starts_at: string;
        venue: string;
    } & ItemFigures &
        PeopleFigures)[];
    categories: ({ name: string } & ItemFigures)[];
    volunteers: {
        id: number;
        name: string | null;
        events: number;
        fixing: number;
        items: number;
    }[];
}>();

const rate = (figures: ItemFigures) =>
    figures.repair_rate === null ? '–' : `${figures.repair_rate}%`;

const summary = computed(() => [
    ['Events', props.totals.events],
    ['Items checked in', props.totals.checked_in],
    ['Fixed', props.totals.fixed],
    ['Repair rate', rate(props.totals)],
    ['Booked but not brought', props.totals.no_shows],
    ['Awaiting parts', props.totals.awaiting_parts],
    ['Unfixable', props.totals.unfixable],
    ['Not finished', props.totals.unfinished],
]);
</script>

<template>
    <Head title="Reports" />

    <div class="mx-auto grid w-full max-w-5xl gap-10 p-4 md:p-6">
        <div class="grid gap-6">
            <PageHeader title="Reports">
                <Button v-if="events.length" variant="outline" as-child>
                    <a :href="download.url({ query: { from, to } })"
                        ><Download aria-hidden="true" /> Download for a
                        spreadsheet</a
                    >
                </Button>
            </PageHeader>
            <Form
                v-bind="show.form()"
                :options="{ preserveScroll: true, preserveState: true }"
                class="flex flex-wrap items-end gap-3"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="from">From</Label>
                    <Input
                        id="from"
                        name="from"
                        type="date"
                        class="h-10"
                        :default-value="from"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="to">To</Label>
                    <Input
                        id="to"
                        name="to"
                        type="date"
                        class="h-10"
                        :default-value="to"
                    />
                </div>
                <Button class="h-10" :disabled="processing">Show</Button>
                <InputError
                    class="basis-full"
                    :message="errors.from ?? errors.to"
                />
            </Form>
        </div>

        <EmptyState v-if="!events.length"
            >No events finished between these dates.</EmptyState
        >
        <template v-else>
            <section class="grid gap-3">
                <h2 class="text-lg font-semibold">Summary</h2>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-4">
                    <div v-for="[label, value] in summary" :key="label">
                        <dt class="text-sm text-muted-foreground">
                            {{ label }}
                        </dt>
                        <dd class="text-2xl font-semibold tabular-nums">
                            {{ value }}
                        </dd>
                    </div>
                </dl>
                <p class="max-w-prose text-sm text-muted-foreground">
                    The repair rate is the share of items fixed on the day, out
                    of those with a recorded outcome.
                    <template v-if="totals.not_recorded"
                        >{{
                            plural(
                                totals.not_recorded,
                                'item has',
                                'items have',
                            )
                        }}
                        none recorded.</template
                    >
                </p>
            </section>

            <section class="grid gap-3">
                <h2 class="text-lg font-semibold">By event</h2>
                <div
                    class="overflow-x-auto rounded-xl border"
                    tabindex="0"
                    role="region"
                    aria-label="Figures by event"
                >
                    <table class="w-full text-sm tabular-nums">
                        <thead class="bg-muted text-left">
                            <tr>
                                <th class="p-3 font-medium">Event</th>
                                <th class="p-3 text-right font-medium">
                                    Booked
                                </th>
                                <th class="p-3 text-right font-medium">
                                    Checked in
                                </th>
                                <th class="p-3 text-right font-medium">
                                    Fixed
                                </th>
                                <th class="p-3 text-right font-medium">Rate</th>
                                <th class="p-3 text-right font-medium">
                                    Fixers
                                </th>
                                <th class="p-3 text-right font-medium">
                                    Helpers
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="event in events" :key="event.id">
                                <td class="p-3">
                                    <Link
                                        :href="showEvent(event.id)"
                                        class="whitespace-nowrap underline underline-offset-4"
                                        >{{ shortDate(event.starts_at) }}</Link
                                    >
                                    <span class="block text-muted-foreground">{{
                                        event.venue
                                    }}</span>
                                </td>
                                <td class="p-3 text-right">
                                    {{ event.booked }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ event.checked_in }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ event.fixed }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ rate(event) }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ event.fixers }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ event.helpers }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section v-if="categories.length" class="grid gap-3">
                <h2 class="text-lg font-semibold">By type of item</h2>
                <div
                    class="overflow-x-auto rounded-xl border"
                    tabindex="0"
                    role="region"
                    aria-label="Figures by type of item"
                >
                    <table class="w-full text-sm tabular-nums">
                        <thead class="bg-muted text-left">
                            <tr>
                                <th class="p-3 font-medium">Type</th>
                                <th class="p-3 text-right font-medium">
                                    Checked in
                                </th>
                                <th class="p-3 text-right font-medium">
                                    Fixed
                                </th>
                                <th class="p-3 text-right font-medium">Rate</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="category in categories"
                                :key="category.name"
                            >
                                <td class="p-3">{{ category.name }}</td>
                                <td class="p-3 text-right">
                                    {{ category.checked_in }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ category.fixed }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ rate(category) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section v-if="volunteers.length" class="grid gap-3">
                <h2 class="text-lg font-semibold">Volunteers</h2>
                <p class="text-sm text-muted-foreground">
                    Events each person signed up to fix or help at.
                </p>
                <div
                    class="overflow-x-auto rounded-xl border"
                    tabindex="0"
                    role="region"
                    aria-label="Figures by volunteer"
                >
                    <table class="w-full text-sm tabular-nums">
                        <thead class="bg-muted text-left">
                            <tr>
                                <th class="p-3 font-medium">Name</th>
                                <th class="p-3 text-right font-medium">
                                    Events
                                </th>
                                <th class="p-3 text-right font-medium">
                                    As a fixer
                                </th>
                                <th class="p-3 text-right font-medium">
                                    Items worked on
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="volunteer in volunteers"
                                :key="volunteer.id"
                            >
                                <td class="p-3">{{ volunteer.name }}</td>
                                <td class="p-3 text-right">
                                    {{ volunteer.events }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ volunteer.fixing }}
                                </td>
                                <td class="p-3 text-right">
                                    {{ volunteer.items }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>
