<script setup lang="ts">
import { useAuth } from '@/composables/useAuth';
import AppLayout from '@/layouts/AppLayout.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

/** For pages open to everyone: keeps signed-in people inside the app. */
const { user } = useAuth();
</script>

<template>
    <component :is="user ? AppLayout : PublicLayout">
        <div class="mx-auto w-full max-w-4xl">
            <slot />
        </div>
    </component>
</template>
