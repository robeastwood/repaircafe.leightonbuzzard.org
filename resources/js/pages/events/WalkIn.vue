<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import DisclaimerField from '@/components/DisclaimerField.vue';
import InputError from '@/components/InputError.vue';
import ItemForm from '@/components/ItemForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as checkIn } from '@/routes/events/check-in';
import { store } from '@/routes/events/walk-in';
import type { Category, EventSummary, Option } from '@/types';

defineProps<{
    event: EventSummary;
    person: { id: number; name: string; email: string } | null;
    categories: Category[];
    powerSources: Option[];
}>();
</script>

<template>
    <Head title="Check in a new item" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 py-8 md:p-6">
        <PageHeader
            title="Check in a new item"
            :description="person ? `For ${person.name}` : undefined"
        />
        <Form
            v-bind="store.form(event.id)"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <input
                v-if="person"
                type="hidden"
                name="person_id"
                :value="person.id"
            />
            <template v-else>
                <div class="grid gap-2">
                    <Label for="name">Visitor’s name</Label>
                    <Input
                        id="name"
                        name="name"
                        class="h-10"
                        required
                        maxlength="255"
                        autocomplete="off"
                        :aria-invalid="!!errors.name"
                    />
                    <InputError :message="errors.name" />
                </div>
                <div class="grid gap-2">
                    <Label for="email">Their email address (optional)</Label>
                    <Input
                        id="email"
                        name="email"
                        type="email"
                        class="h-10"
                        maxlength="255"
                        autocomplete="off"
                        aria-describedby="email-help"
                        :aria-invalid="!!errors.email"
                    />
                    <p id="email-help" class="text-sm text-muted-foreground">
                        This gives them an account, so they can follow the
                        repair. If they already have one, the item is added to
                        it.
                    </p>
                    <InputError :message="errors.email" />
                </div>
            </template>
            <ItemForm
                :categories="categories"
                :power-sources="powerSources"
                :errors="errors"
            />
            <DisclaimerField for-visitor :error="errors.disclaimer" />
            <InputError :message="errors.event" />
            <div class="flex gap-3">
                <Button size="lg" :disabled="processing">Check in</Button>
                <Button size="lg" variant="ghost" as-child>
                    <Link :href="checkIn(event.id)">Go back</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
