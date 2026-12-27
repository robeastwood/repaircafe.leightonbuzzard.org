<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { plural } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { destroy, restore, store, update } from '@/routes/admin/lists';
import type { Option } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Admin', href: admin() }] },
});

type Entry = {
    id: number;
    name: string;
    description: string | null;
    powered: string | null;
    used_count: number;
    is_removed: boolean;
};

const props = defineProps<{
    list: 'venues' | 'categories' | 'skills';
    entries: Entry[];
    powerSources: Option[];
    keepsRemoved: boolean;
    canRestore: boolean;
}>();

const words = computed(
    () =>
        ({
            venues: {
                title: 'Venues',
                one: 'venue',
                used: (count: number) => plural(count, 'event'),
                help: 'Shown on event pages, so include the address.',
            },
            categories: {
                title: 'Item types',
                one: 'item type',
                used: (count: number) => plural(count, 'item'),
                help: '',
            },
            skills: {
                title: 'Skills',
                one: 'skill',
                used: (count: number) => plural(count, 'person', 'people'),
                help: '',
            },
        })[props.list],
);

const inUse = computed(() =>
    props.entries.filter((entry) => !entry.is_removed),
);
const removed = computed(() =>
    props.entries.filter((entry) => entry.is_removed),
);

const isOpen = ref(false);
const editing = ref<Entry>();
const powered = ref('');

const open = (entry?: Entry) => {
    editing.value = entry;
    powered.value = entry?.powered ?? '';
    isOpen.value = true;
};

const bringBack = (entry: Entry) =>
    router.put(
        restore.url({ list: props.list, id: entry.id }),
        {},
        { preserveScroll: true },
    );
</script>

<template>
    <Head :title="words.title" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader :title="words.title">
            <Button @click="open()"
                ><Plus aria-hidden="true" /> Add {{ words.one }}</Button
            >
        </PageHeader>

        <ul v-if="inUse.length" class="divide-y rounded-xl border">
            <li
                v-for="entry in inUse"
                :key="entry.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <div class="min-w-0 flex-1 basis-56">
                    <h2 class="font-medium break-words">{{ entry.name }}</h2>
                    <p class="text-sm break-words text-muted-foreground">
                        {{
                            [entry.description, words.used(entry.used_count)]
                                .filter(Boolean)
                                .join('. ')
                        }}
                    </p>
                </div>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        :aria-label="`Edit ${entry.name}`"
                        @click="open(entry)"
                        >Edit</Button
                    >
                    <ConfirmButton
                        :url="destroy.url({ list, id: entry.id })"
                        :title="`Remove ${entry.name}?`"
                        :description="
                            keepsRemoved
                                ? 'Nobody can choose it any more. Old records keep it, and it can be brought back.'
                                : `This can’t be undone. ${plural(entry.used_count, 'person loses', 'people lose')} it from their skills.`
                        "
                        confirm-label="Remove"
                    >
                        <Button
                            variant="ghost"
                            :aria-label="`Remove ${entry.name}`"
                            >Remove</Button
                        >
                    </ConfirmButton>
                </div>
            </li>
        </ul>
        <EmptyState v-else>There is nothing here yet.</EmptyState>

        <section v-if="removed.length" class="grid gap-4">
            <h2 class="text-lg font-semibold">No longer in use</h2>
            <ul class="divide-y rounded-xl border">
                <li
                    v-for="entry in removed"
                    :key="entry.id"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <span class="min-w-0 break-words text-muted-foreground">{{
                        entry.name
                    }}</span>
                    <Button
                        v-if="canRestore"
                        variant="outline"
                        :aria-label="`Bring back ${entry.name}`"
                        @click="bringBack(entry)"
                        >Bring back</Button
                    >
                </li>
            </ul>
        </section>

        <Dialog v-model:open="isOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? `Edit ${editing.name}` : `Add ${words.one}`
                    }}</DialogTitle>
                </DialogHeader>
                <Form
                    v-bind="
                        editing
                            ? update.form({ list, id: editing.id })
                            : store.form(list)
                    "
                    :options="{ preserveScroll: true }"
                    class="grid gap-6"
                    v-slot="{ errors, processing }"
                    @success="isOpen = false"
                >
                    <div class="grid gap-2">
                        <Label for="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            class="h-10"
                            :default-value="editing?.name"
                            required
                            maxlength="255"
                            :aria-invalid="!!errors.name"
                        />
                        <InputError :message="errors.name" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="description">Description (optional)</Label>
                        <Textarea
                            id="description"
                            name="description"
                            class="min-h-20"
                            :default-value="editing?.description ?? ''"
                            maxlength="1000"
                            :aria-invalid="!!errors.description"
                        />
                        <p
                            v-if="words.help"
                            class="text-sm text-muted-foreground"
                        >
                            {{ words.help }}
                        </p>
                        <InputError :message="errors.description" />
                    </div>
                    <div v-if="powerSources.length" class="grid gap-2">
                        <Label for="powered">Usually powered by</Label>
                        <SelectInput
                            id="powered"
                            v-model="powered"
                            name="powered"
                            required
                            :aria-invalid="!!errors.powered"
                        >
                            <option value="" disabled>Choose one</option>
                            <option
                                v-for="source in powerSources"
                                :key="source.value"
                                :value="source.value"
                            >
                                {{ source.label }}
                            </option>
                        </SelectInput>
                        <InputError :message="errors.powered" />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="isOpen = false"
                            >Go back</Button
                        >
                        <Button :disabled="processing">Save</Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</template>
