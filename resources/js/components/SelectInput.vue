<script setup lang="ts">
// A native select: phones show their own full-size picker for it.
const model = defineModel<string>();
</script>

<template>
    <select
        v-model="model"
        class="h-10 w-full rounded-md border border-input bg-background px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm"
    >
        <slot />
    </select>
</template>
