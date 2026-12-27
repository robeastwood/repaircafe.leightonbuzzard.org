<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const props = defineProps<{ status: number }>();

const message = computed(
    () =>
        ({
            403: {
                title: 'You can’t open this page',
                text: 'It’s only for certain people. If you think you should be able to see it, ask an organiser, or check that you’re logged in with the right account.',
            },
            404: {
                title: 'We can’t find that page',
                text: 'It may have been moved or removed, or the address may have a mistake in it.',
            },
            429: {
                title: 'Too many tries',
                text: 'Please wait a minute, then try again.',
            },
            503: {
                title: 'We’ll be back soon',
                text: 'The website is being updated. Please try again in a few minutes.',
            },
        })[props.status] ?? {
            title: 'Something went wrong',
            text: 'It’s our fault, not yours. Please try again in a few minutes.',
        },
);
</script>

<template>
    <Head :title="message.title" />

    <main
        class="mx-auto grid min-h-svh max-w-md content-center justify-items-start gap-6 p-6"
    >
        <AppLogoIcon class="size-16" />
        <div class="grid gap-2">
            <h1 class="text-2xl font-semibold tracking-tight text-balance">
                {{ message.title }}
            </h1>
            <p class="text-muted-foreground">{{ message.text }}</p>
        </div>
        <!-- A full page load, in case the page itself is what broke. -->
        <Button size="lg" as-child>
            <a :href="home.url()">Go to the home page</a>
        </Button>
    </main>
</template>
