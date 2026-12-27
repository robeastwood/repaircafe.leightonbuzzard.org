<script setup lang="ts">
import {
    CircleCheck,
    CircleX,
    Hourglass,
    Search,
    TriangleAlert,
} from '@lucide/vue';
import type { ItemStatus, Option } from '@/types';

defineProps<{ status: Option<ItemStatus> }>();

const styles = {
    broken: {
        icon: TriangleAlert,
        class: 'bg-stone-200 text-stone-800 dark:bg-stone-700 dark:text-stone-100',
    },
    assessed: {
        icon: Search,
        class: 'bg-sky-100 text-sky-900 dark:bg-sky-900 dark:text-sky-100',
    },
    fixed: {
        icon: CircleCheck,
        class: 'bg-green-100 text-green-900 dark:bg-green-900 dark:text-green-100',
    },
    awaitingparts: {
        icon: Hourglass,
        class: 'bg-amber-100 text-amber-900 dark:bg-amber-900 dark:text-amber-100',
    },
    unfixable: {
        icon: CircleX,
        class: 'bg-red-100 text-red-900 dark:bg-red-900 dark:text-red-100',
    },
};
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
        :class="styles[status.value].class"
    >
        <component
            :is="styles[status.value].icon"
            class="size-3.5"
            aria-hidden="true"
        />
        {{ status.label }}
    </span>
</template>
