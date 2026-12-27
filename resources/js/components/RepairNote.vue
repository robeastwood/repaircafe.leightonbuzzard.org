<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmButton from '@/components/ConfirmButton.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { shortDate } from '@/lib/dates';
import { destroy, update } from '@/routes/items/notes';
import type { Note } from '@/types';

/** One entry in an item's repair history. */
defineProps<{ note: Note; itemId: number; canManage: boolean }>();

const isEditing = ref(false);
</script>

<template>
    <article class="rounded-xl border p-4">
        <p
            v-if="note.note"
            class="mb-2 max-w-prose break-words whitespace-pre-line"
        >
            {{ note.note }}
        </p>
        <p class="text-sm text-muted-foreground">
            {{ note.author ?? 'A former volunteer' }},
            {{ shortDate(note.created_at)
            }}{{ note.new_status ? `. Marked as ${note.new_status}` : '' }}
        </p>

        <div v-if="canManage" class="mt-3 flex gap-2">
            <Button
                variant="outline"
                size="sm"
                :aria-label="`Edit the note from ${shortDate(note.created_at)}`"
                @click="isEditing = true"
                >Edit</Button
            >
            <ConfirmButton
                :url="destroy.url({ item: itemId, note: note.id })"
                title="Delete this note?"
                :description="`This can’t be undone.${
                    note.new_status ? ' The item keeps its current status.' : ''
                } If it has already been emailed, it can’t be taken back from there.`"
                confirm-label="Delete note"
            >
                <Button
                    variant="ghost"
                    size="sm"
                    :aria-label="`Delete the note from ${shortDate(note.created_at)}`"
                    >Delete</Button
                >
            </ConfirmButton>
        </div>

        <Dialog v-model:open="isEditing">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Edit note</DialogTitle>
                    <DialogDescription>
                        The author and date stay as they are. Nobody is emailed
                        about the change.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    v-bind="update.form({ item: itemId, note: note.id })"
                    :options="{ preserveScroll: true }"
                    class="grid gap-6"
                    v-slot="{ errors, processing }"
                    @success="isEditing = false"
                >
                    <div class="grid gap-2">
                        <Label :for="`note-${note.id}`">Note</Label>
                        <Textarea
                            :id="`note-${note.id}`"
                            name="note"
                            class="min-h-40"
                            :default-value="note.note"
                            maxlength="5000"
                            :aria-invalid="!!errors.note"
                        />
                        <InputError :message="errors.note" />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            @click="isEditing = false"
                            >Go back</Button
                        >
                        <Button :disabled="processing">Save</Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </article>
</template>
