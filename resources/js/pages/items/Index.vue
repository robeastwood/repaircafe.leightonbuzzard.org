<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import EmptyState from '@/components/EmptyState.vue';
import ItemCard from '@/components/ItemCard.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/composables/useAuth';
import { index as allItems } from '@/routes/admin/items';
import { create } from '@/routes/items';
import type { Item } from '@/types';

defineProps<{ items: Item[] }>();

const { can } = useAuth();
</script>

<template>
    <Head title="My items" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader title="My items">
            <Button as-child>
                <Link :href="create()"
                    ><Plus aria-hidden="true" /> Add an item</Link
                >
            </Button>
        </PageHeader>
        <div class="grid gap-4">
            <ItemCard v-for="item in items" :key="item.id" :item="item" />
            <EmptyState v-if="!items.length">
                You haven’t added anything yet. Tell us about something that
                needs mending, then book it into an event.
            </EmptyState>
        </div>
        <Link
            v-if="can('items.view-any')"
            :href="allItems()"
            class="justify-self-start underline underline-offset-4"
            >See everyone’s items</Link
        >
    </div>
</template>
