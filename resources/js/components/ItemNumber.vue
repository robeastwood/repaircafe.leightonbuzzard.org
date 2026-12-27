<script setup lang="ts">
/**
 * The number everyone uses to talk about an item: on its card, at check-in and
 * while it is being repaired. Show it first wherever an item appears.
 */
withDefaults(defineProps<{ id: number; size?: 'default' | 'large' }>(), {
    size: 'default',
});
</script>

<template>
    <span
        class="grid shrink-0 content-center justify-items-center rounded-lg bg-brand text-brand-foreground"
        :class="size === 'large' ? 'min-w-32 px-4 py-3' : 'min-w-20 p-2'"
    >
        <span class="text-xs leading-none">Item</span>
        {{ ' ' }}
        <span
            class="mt-1 leading-none font-semibold tabular-nums"
            :class="size === 'large' ? 'text-4xl' : 'text-2xl'"
            >{{ id }}</span
        >
    </span>
</template>
