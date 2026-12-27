<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { useAuth } from '@/composables/useAuth';
import { dashboard, home, login, register } from '@/routes';
import { create as contact } from '@/routes/contact';
import { index as events } from '@/routes/events';
import { index as policies, show as policy } from '@/routes/policies';

const { user } = useAuth();
</script>

<template>
    <div class="flex min-h-svh flex-col">
        <a
            href="#content"
            class="sr-only focus:not-sr-only focus:absolute focus:z-30 focus:bg-background focus:p-3"
            >Skip to content</a
        >
        <header class="border-b bg-background">
            <div
                class="mx-auto flex w-full max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3"
            >
                <Link :href="home()" class="mr-auto flex items-center gap-1">
                    <AppLogo />
                </Link>
                <nav
                    aria-label="Main"
                    class="order-last flex w-full gap-6 text-sm font-medium sm:order-none sm:w-auto"
                >
                    <Link
                        :href="events()"
                        class="py-2 underline-offset-4 hover:underline"
                        >Events</Link
                    >
                    <Link
                        :href="contact()"
                        class="py-2 underline-offset-4 hover:underline"
                        >Contact us</Link
                    >
                    <Link
                        :href="policy('volunteer-policy')"
                        class="py-2 underline-offset-4 hover:underline"
                        >Volunteering</Link
                    >
                </nav>
                <div class="flex items-center gap-2">
                    <Button v-if="user" as-child>
                        <Link :href="dashboard()">My account</Link>
                    </Button>
                    <template v-else>
                        <Button variant="ghost" as-child>
                            <Link :href="login()">Log in</Link>
                        </Button>
                        <Button as-child>
                            <Link :href="register()">Register</Link>
                        </Button>
                    </template>
                </div>
            </div>
        </header>

        <main id="content" class="flex-1">
            <slot />
        </main>

        <footer class="bg-brand text-brand-foreground">
            <div
                class="mx-auto flex w-full max-w-6xl flex-wrap justify-between gap-x-8 gap-y-4 px-4 py-8 text-sm"
            >
                <p>
                    Repair Cafe Leighton Buzzard is run by volunteers from
                    <a
                        href="https://totallylb.wordpress.com/"
                        class="underline underline-offset-4"
                        >Totally Leighton Buzzard</a
                    >.
                </p>
                <nav aria-label="Policies" class="flex flex-wrap gap-x-6">
                    <Link
                        :href="policy('privacy-policy')"
                        class="underline-offset-4 hover:underline"
                        >Privacy</Link
                    >
                    <Link
                        :href="policy('repair-disclaimer')"
                        class="underline-offset-4 hover:underline"
                        >Repair disclaimer</Link
                    >
                    <Link
                        :href="policies()"
                        class="underline-offset-4 hover:underline"
                        >All policies</Link
                    >
                </nav>
            </div>
        </footer>
        <Toaster position="top-center" />
    </div>
</template>
