<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import EmptyState from '@/components/EmptyState.vue';
import ItemCard from '@/components/ItemCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import PageLinks from '@/components/PageLinks.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useFilters } from '@/composables/useFilters';
import { plural } from '@/lib/dates';
import { index } from '@/routes/admin/items';
import type { Item, Option, Pages } from '@/types';

const props = defineProps<{
    items: Item[];
    pages: Pages;
    filters: { search: string; status: string; category: string };
    statuses: Option[];
    categories: { id: number; name: string }[];
}>();

const filters = useFilters(index.url(), props.filters);
</script>

<template>
    <Head title="All items" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader title="All items" />
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
            <div class="col-span-2 grid gap-2 md:col-span-1">
                <Label for="search">Find an item</Label>
                <Input
                    id="search"
                    v-model="filters.search"
                    type="search"
                    class="h-10"
                    placeholder="Item number, words or owner"
                />
            </div>
            <div class="grid gap-2">
                <Label for="status">Status</Label>
                <SelectInput id="status" v-model="filters.status">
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
                <Label for="category">Type</Label>
                <SelectInput id="category" v-model="filters.category">
                    <option value="">Any type</option>
                    <option
                        v-for="category in categories"
                        :key="category.id"
                        :value="String(category.id)"
                    >
                        {{ category.name }}
                    </option>
                </SelectInput>
            </div>
        </div>
        <p class="text-sm text-muted-foreground" role="status">
            {{ plural(pages.total, 'item') }}
        </p>
        <div class="grid gap-4">
            <ItemCard v-for="item in items" :key="item.id" :item="item" />
            <EmptyState v-if="!items.length"
                >Nothing matches. Try changing the filters.</EmptyState
            >
        </div>
        <PageLinks :previous="pages.previous" :next="pages.next" />
    </div>
</template>
