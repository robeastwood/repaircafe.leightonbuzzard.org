<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

defineProps<{ previous: string | null; next: string | null }>();
</script>

<template>
    <nav
        v-if="previous || next"
        aria-label="More results"
        class="flex justify-between gap-3"
    >
        <Button v-if="previous" variant="outline" as-child>
            <Link :href="previous">Previous page</Link>
        </Button>
        <Button v-if="next" variant="outline" class="ml-auto" as-child>
            <Link :href="next">Next page</Link>
        </Button>
    </nav>
</template>
