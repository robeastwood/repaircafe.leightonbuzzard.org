<script setup lang="ts">
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <header class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-balance">
                {{ title }}
            </h1>
            <p v-if="description" class="mt-1 text-muted-foreground">
                {{ description }}
            </p>
        </div>
        <slot />
    </header>
</template>
