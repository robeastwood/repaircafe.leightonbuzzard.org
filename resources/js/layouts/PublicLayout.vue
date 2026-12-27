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

const pages = [
    { title: 'Repair Disclaimer', href: policy('repair-disclaimer') },
    { title: 'Privacy Policy', href: policy('privacy-policy') },
    { title: 'Policies', href: policies() },
    { title: 'Contact Us', href: contact() },
];

const otherSites = [
    {
        title: 'Totally Leighton Buzzard',
        href: 'https://totallylb.wordpress.com',
    },
    { title: 'Repair Cafe movement', href: 'https://www.repaircafe.org/en/' },
    {
        title: 'Restarters group',
        href: 'https://restarters.net/group/view/821',
    },
];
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
                class="mx-auto grid w-full max-w-6xl gap-8 px-4 py-10 text-sm md:grid-cols-[2fr_1fr_1fr]"
            >
                <div class="grid content-start gap-2">
                    <h2 class="text-lg font-semibold">Let’s keep in touch!</h2>
                    <p>
                        Find us on social media.
                        <a
                            href="https://www.facebook.com/groups/repaircafelb"
                            class="underline underline-offset-4"
                            >Join our Facebook group</a
                        >
                    </p>
                </div>
                <nav aria-labelledby="find-out-more">
                    <h2 id="find-out-more" class="font-semibold">
                        Find out more
                    </h2>
                    <ul class="mt-2 grid gap-1">
                        <li v-for="link in pages" :key="link.title">
                            <Link
                                :href="link.href"
                                class="inline-block py-1 underline-offset-4 hover:underline"
                                >{{ link.title }}</Link
                            >
                        </li>
                    </ul>
                </nav>
                <nav aria-labelledby="helpful-links">
                    <h2 id="helpful-links" class="font-semibold">
                        Helpful Links
                    </h2>
                    <ul class="mt-2 grid gap-1">
                        <li v-for="link in otherSites" :key="link.title">
                            <a
                                :href="link.href"
                                class="inline-block py-1 underline-offset-4 hover:underline"
                                >{{ link.title }}</a
                            >
                        </li>
                    </ul>
                </nav>
            </div>
        </footer>
        <Toaster position="top-center" />
    </div>
</template>
