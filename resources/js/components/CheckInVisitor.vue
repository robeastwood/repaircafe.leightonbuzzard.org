<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CircleCheck, Plus, Printer } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import ItemNumber from '@/components/ItemNumber.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useAuth } from '@/composables/useAuth';
import { time } from '@/lib/dates';
import { cards } from '@/routes/events';
import { destroy, store } from '@/routes/events/check-in';
import { create as walkIn } from '@/routes/events/walk-in';
import { show as showItem } from '@/routes/items';
import { show as policy } from '@/routes/policies';
import type { CheckInItem, Visitor } from '@/types';

/** Someone at the check-in desk, with the items they may have brought. */
const props = defineProps<{
    visitor: Visitor;
    eventId: number;
    isOpen: boolean;
}>();

const { can } = useAuth();

const saving = ref(false);
const error = ref<string>();
const askingAbout = ref<CheckInItem>();

const options = {
    preserveScroll: true,
    preserveState: true,
    onStart: () => {
        saving.value = true;
        error.value = undefined;
    },
    onFinish: () => {
        saving.value = false;
        askingAbout.value = undefined;
    },
    onError: (errors: Record<string, string>) =>
        (error.value = Object.values(errors)[0]),
};

const url = (item: CheckInItem) => ({ event: props.eventId, item: item.id });

const checkIn = (item: CheckInItem) => {
    // Items from the old site have no record of the disclaimer.
    if (!item.disclaimer_accepted) {
        askingAbout.value = item;

        return;
    }

    router.put(store.url(url(item)), {}, options);
};

const confirmDisclaimer = () => {
    if (askingAbout.value) {
        router.put(
            store.url(url(askingAbout.value)),
            { disclaimer: true },
            options,
        );
    }
};

const undo = (item: CheckInItem) =>
    router.delete(destroy.url(url(item)), options);
</script>

<template>
    <article class="grid gap-3 rounded-xl border bg-card p-4">
        <div>
            <h3 class="font-semibold break-words">
                {{ visitor.name ?? 'Name not known' }}
            </h3>
            <p class="text-sm break-all text-muted-foreground">
                {{ visitor.email ?? 'No email address' }}
            </p>
        </div>

        <ul v-if="visitor.items.length" class="divide-y border-t">
            <li
                v-for="item in visitor.items"
                :key="item.id"
                class="flex flex-wrap items-center justify-between gap-3 py-3"
            >
                <div class="flex min-w-0 flex-1 basis-56 items-start gap-3">
                    <ItemNumber :id="item.id" />
                    <div class="min-w-0">
                        <Link
                            :href="showItem(item.id)"
                            class="font-medium break-words underline underline-offset-4"
                            >{{ item.description }}</Link
                        >
                        <p class="text-sm text-muted-foreground">
                            {{ item.category
                            }}<template v-if="!item.is_booked"
                                >. Not booked in</template
                            >
                        </p>
                    </div>
                </div>
                <div
                    v-if="item.checked_in_at"
                    class="flex flex-wrap items-center gap-2"
                >
                    <span
                        class="flex items-center gap-1.5 text-sm font-medium text-green-800 dark:text-green-300"
                    >
                        <CircleCheck class="size-4" aria-hidden="true" />
                        Checked in at {{ time(item.checked_in_at) }}
                    </span>
                    <Button
                        v-if="can('events.print-cards')"
                        variant="ghost"
                        size="icon"
                        as-child
                    >
                        <a
                            :href="
                                cards.url(eventId, { query: { item: item.id } })
                            "
                            target="_blank"
                            :aria-label="`Print the card for item ${item.id}`"
                            ><Printer aria-hidden="true"
                        /></a>
                    </Button>
                    <Button
                        v-if="item.can_undo"
                        variant="ghost"
                        :disabled="saving"
                        :aria-label="`Undo check-in of item ${item.id}`"
                        @click="undo(item)"
                        >Undo</Button
                    >
                </div>
                <Button
                    v-else-if="isOpen"
                    size="lg"
                    :disabled="saving"
                    :aria-label="`Check in item ${item.id}`"
                    @click="checkIn(item)"
                    >Check in</Button
                >
            </li>
        </ul>

        <InputError :message="error" />

        <Button
            v-if="isOpen && visitor.id"
            variant="outline"
            class="justify-self-start"
            as-child
        >
            <Link :href="walkIn(eventId, { query: { person: visitor.id } })"
                ><Plus aria-hidden="true" /> Add another item</Link
            >
        </Button>

        <Dialog
            :open="!!askingAbout"
            @update:open="(open) => !open && (askingAbout = undefined)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle
                        >Have they accepted the disclaimer?</DialogTitle
                    >
                    <DialogDescription>
                        We have no record of it for this item. Please ask
                        {{ visitor.name ?? 'the visitor' }} to read the
                        <a
                            :href="policy.url('repair-disclaimer')"
                            target="_blank"
                            class="underline underline-offset-4"
                            >repair disclaimer</a
                        >
                        and
                        <a
                            :href="policy.url('health-and-safety')"
                            target="_blank"
                            class="underline underline-offset-4"
                            >health and safety policy</a
                        >
                        before checking it in.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button variant="outline">Go back</Button>
                    </DialogClose>
                    <Button :disabled="saving" @click="confirmDisclaimer"
                        >They accept, check in</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </article>
</template>
