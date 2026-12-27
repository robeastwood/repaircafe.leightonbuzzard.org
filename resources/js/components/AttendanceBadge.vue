<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { Attendance } from '@/types';

defineProps<{ attendance: Attendance }>();

const labels: Record<Attendance, string> = {
    visiting: 'You’re going',
    helping: 'You’re helping',
    fixing: 'You’re fixing',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2.5 py-1 text-xs font-medium text-green-900 dark:bg-green-900 dark:text-green-100"
    >
        <Check class="size-3.5" aria-hidden="true" />
        {{ labels[attendance] }}
    </span>
</template>
