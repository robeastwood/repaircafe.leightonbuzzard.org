<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import ItemNumber from '@/components/ItemNumber.vue';
import PageHeader from '@/components/PageHeader.vue';
import RepairerControl from '@/components/RepairerControl.vue';
import SelectInput from '@/components/SelectInput.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useAuth } from '@/composables/useAuth';
import { longDate, plural, time } from '@/lib/dates';
import { show as showEvent } from '@/routes/events';
import { show as showItem } from '@/routes/items';
import type { EventItem, EventSummary, Option, Person } from '@/types';

const props = defineProps<{
    event: EventSummary;
    items: EventItem[];
    fixers: Person[];
    statuses: Option[];
    can: { assign: boolean; take: boolean };
}>();

const { user } = useAuth();

// Several people work from this list at once, so keep it up to date.
if (!props.event.has_finished) {
    usePoll(30_000, { only: ['items', 'fixers'] });
}

const search = ref('');
const status = ref('');
const repairer = ref('');
const arrival = ref(
    props.items.some((item) => item.checked_in_at) ? 'here' : '',
);

const shown = computed(() => {
    const words = search.value.toLowerCase().replace('#', '').trim();

    return props.items.filter(
        (item) =>
            (!status.value || item.status.value === status.value) &&
            (!arrival.value ||
                (arrival.value === 'here') === !!item.checked_in_at) &&
            (!repairer.value ||
                (repairer.value === 'none'
                    ? !item.repairer
                    : String(item.repairer?.id) === repairer.value)) &&
            (!words ||
                [item.id, item.description, item.category, item.owner ?? '']
                    .join(' ')
                    .toLowerCase()
                    .includes(words)),
    );
});

const otherRepairers = computed(() => {
    const people = [
        ...props.fixers,
        ...props.items.flatMap((item) => item.repairer ?? []),
    ];

    return [...new Map(people.map((person) => [person.id, person])).values()]
        .filter((person) => person.id !== user.value?.id)
        .sort((a, b) => a.name.localeCompare(b.name));
});
</script>

<template>
    <Head title="Repairs" />

    <div class="grid gap-6 p-4 py-8 md:p-6">
        <PageHeader title="Repairs">
            <Link
                :href="showEvent(event.id)"
                class="underline underline-offset-4"
                >{{ longDate(event.starts_at) }}</Link
            >
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div class="col-span-2 grid gap-2 md:col-span-1">
                <Label for="search">Find an item</Label>
                <Input
                    id="search"
                    v-model="search"
                    type="search"
                    class="h-10"
                    placeholder="Item number, words or name"
                />
            </div>
            <div class="col-span-2 grid gap-2 md:col-span-1">
                <Label for="arrival">Arrival</Label>
                <SelectInput id="arrival" v-model="arrival">
                    <option value="">Everything booked in</option>
                    <option value="here">Checked in</option>
                    <option value="expected">Not here yet</option>
                </SelectInput>
            </div>
            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <SelectInput id="status" v-model="status">
                    <option value="">Any status</option>
                    <option
                        v-for="option in statuses"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </SelectInput>
            </div>
            <div class="grid gap-2">
                <Label for="repairer">Fixer</Label>
                <SelectInput id="repairer" v-model="repairer">
                    <option value="">Any fixer</option>
                    <option value="none">No fixer yet</option>
                    <option v-if="can.take" :value="String(user?.id)">
                        Me
                    </option>
                    <option
                        v-for="person in otherRepairers"
                        :key="person.id"
                        :value="String(person.id)"
                    >
                        {{ person.name }}
                    </option>
                </SelectInput>
            </div>
        </div>

        <div class="grid gap-4">
            <p class="text-sm text-muted-foreground" role="status">
                {{ plural(shown.length, 'item') }}
            </p>
            <ul v-if="shown.length" class="grid gap-4">
                <li
                    v-for="item in shown"
                    :key="item.id"
                    class="grid gap-3 rounded-xl border bg-card p-4"
                >
                    <div class="flex items-start gap-4">
                        <ItemNumber :id="item.id" />
                        <div class="grid min-w-0 justify-items-start gap-1">
                            <Link
                                :href="showItem(item.id)"
                                class="inline-block min-h-6 font-semibold break-words underline underline-offset-4"
                                >{{ item.description }}</Link
                            >
                            <p class="text-sm text-muted-foreground">
                                {{ item.category }}
                            </p>
                            <StatusBadge :status="item.status" />
                        </div>
                    </div>
                    <p class="line-clamp-3 max-w-prose text-sm break-words">
                        {{ item.issue }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ item.owner ?? 'Owner not known' }},
                        {{
                            item.checked_in_at
                                ? `checked in at ${time(item.checked_in_at)}`
                                : 'not here yet'
                        }}
                    </p>
                    <RepairerControl
                        :event-id="event.id"
                        :item-id="item.id"
                        :repairer="item.repairer"
                        :fixers="fixers"
                        :can-assign="can.assign"
                        :can-take="can.take"
                    />
                </li>
            </ul>
            <EmptyState v-else>{{
                items.length
                    ? 'Nothing matches. Try changing the filters.'
                    : 'Nothing is booked into this event yet.'
            }}</EmptyState>
        </div>
    </div>
</template>
