<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useMainNavigation } from '@/composables/useMainNavigation';
import { toUrl } from '@/lib/utils';

const items = useMainNavigation();
const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <nav
        aria-label="Main"
        class="sticky bottom-0 z-20 grid auto-cols-fr grid-flow-col border-t bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
    >
        <Link
            v-for="item in items"
            :key="toUrl(item.href)"
            :href="item.href"
            :aria-current="isCurrentOrParentUrl(item.href) ? 'page' : undefined"
            class="grid min-h-14 place-items-center content-center gap-1 text-xs text-muted-foreground aria-[current=page]:font-semibold aria-[current=page]:text-primary"
        >
            <component :is="item.icon" class="size-5" aria-hidden="true" />
            {{ item.title }}
        </Link>
    </nav>
</template>
