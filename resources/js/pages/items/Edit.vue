<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import ItemForm from '@/components/ItemForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { show, update } from '@/routes/items';
import type { Category, Item, Option } from '@/types';

defineProps<{
    item: Item;
    categories: Category[];
    powerSources: Option[];
    canEditVisitorName: boolean;
    visitorName: string | null;
}>();
</script>

<template>
    <Head title="Edit item" />

    <div class="mx-auto grid w-full max-w-xl gap-8 p-4 md:p-6">
        <PageHeader :title="`Edit item ${item.id}`" />
        <Form
            v-bind="update.form(item.id)"
            class="grid gap-6"
            v-slot="{ errors, processing }"
        >
            <ItemForm
                :item="item"
                :categories="categories"
                :power-sources="powerSources"
                :errors="errors"
            />
            <div v-if="canEditVisitorName" class="grid gap-2">
                <Label for="visitor_name">Visitor’s name</Label>
                <Input
                    id="visitor_name"
                    name="visitor_name"
                    class="h-10"
                    :default-value="visitorName ?? ''"
                    maxlength="255"
                    autocomplete="off"
                    aria-describedby="visitor-name-help"
                    :aria-invalid="!!errors.visitor_name"
                />
                <p id="visitor-name-help" class="text-sm text-muted-foreground">
                    This item isn’t linked to an account. Clear the name if they
                    ask us to remove it.
                </p>
                <InputError :message="errors.visitor_name" />
            </div>
            <div class="flex gap-3">
                <Button size="lg" :disabled="processing">Save changes</Button>
                <Button size="lg" variant="ghost" as-child>
                    <Link :href="show(item.id)">Cancel</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
