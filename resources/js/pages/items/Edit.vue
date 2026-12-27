<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import ItemForm from '@/components/ItemForm.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { show, update } from '@/routes/items';
import type { Category, Item, Option } from '@/types';

defineProps<{ item: Item; categories: Category[]; powerSources: Option[] }>();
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
            <div class="flex gap-3">
                <Button size="lg" :disabled="processing">Save changes</Button>
                <Button size="lg" variant="ghost" as-child>
                    <Link :href="show(item.id)">Cancel</Link>
                </Button>
            </div>
        </Form>
    </div>
</template>
