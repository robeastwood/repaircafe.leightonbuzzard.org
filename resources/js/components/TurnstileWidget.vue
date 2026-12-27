<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, useTemplateRef } from 'vue';
import InputError from '@/components/InputError.vue';

/**
 * Cloudflare's "are you human" check. It adds a hidden
 * `cf-turnstile-response` field to the form it is placed in.
 */
defineProps<{ error?: string }>();

type Turnstile = {
    render: (
        element: HTMLElement,
        options: Record<string, unknown>,
    ) => string | undefined;
    reset: (id: string) => void;
    remove: (id: string) => void;
};

const siteKey = usePage().props.turnstileSiteKey;
const container = useTemplateRef<HTMLElement>('container');
const source =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
let widgetId: string | undefined;
let unmounted = false;

const turnstile = () => (window as { turnstile?: Turnstile }).turnstile;

const load = () =>
    new Promise<void>((resolve, reject) => {
        if (turnstile()) {
            return resolve();
        }

        let script = document.querySelector<HTMLScriptElement>(
            `script[src="${source}"]`,
        );

        if (!script) {
            script = document.createElement('script');
            script.src = source;
            script.async = true;
            document.head.append(script);
        }

        script.addEventListener('load', () => resolve());
        script.addEventListener('error', () => reject());
    });

onMounted(async () => {
    try {
        await load();
    } catch {
        return;
    }

    if (!unmounted && container.value) {
        widgetId = turnstile()?.render(container.value, { sitekey: siteKey });
    }
});

onBeforeUnmount(() => {
    unmounted = true;

    if (widgetId) {
        turnstile()?.remove(widgetId);
    }
});

// Each token works once, so a form that comes back with errors needs a new one.
defineExpose({
    reset: () => {
        if (widgetId) {
            turnstile()?.reset(widgetId);
        }
    },
});
</script>

<template>
    <div>
        <div ref="container" class="min-h-[65px]" />
        <InputError :message="error" />
    </div>
</template>
