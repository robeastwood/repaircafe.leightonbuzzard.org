<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/composables/useAuth';
import { longDate, plural, timeRange } from '@/lib/dates';
import { register } from '@/routes';
import { create as contact } from '@/routes/contact';
import { index as events, show as showEvent } from '@/routes/events';
import { create as addItem } from '@/routes/items';
import { edit as volunteering } from '@/routes/volunteering';
import type { EventSummary } from '@/types';

defineProps<{ nextEvent: EventSummary | null; skills: string[] }>();

const { user } = useAuth();

const canHelpWith = [
    [
        'Textiles and clothing',
        'Clothes, bags, curtains, upholstery and similar',
    ],
    [
        'Household electrical and mechanical',
        'Clocks, toasters, blenders, kettles, lamps, sewing machines, coffee machines and fans',
    ],
    [
        'Electronics',
        'Headphones, CD and DVD players, hi-fi, cameras and children’s toys',
    ],
    ['Computers', 'Windows and Mac desktops and laptops. Printers if we can'],
];

const cannotHelpWith = [
    [
        'Large white goods',
        'Washing machines, dishwashers and microwaves are too big to bring in',
    ],
    ['Mobile phones and TVs', 'We are not set up to repair screens'],
];

const questions = [
    [
        'How much does it cost?',
        'Repairs are free. Our fixers give their time, and we welcome donations towards the venue, insurance and tools. If your repair needs new parts, you pay for those: we will help you work out what to buy, and you can bring them to the next event.',
    ],
    [
        'Do I need to book?',
        'Walk-ins are welcome, but adding your item here first saves time on the day and helps us have the right fixer and tools ready.',
    ],
    [
        'What happens on the day?',
        'Check your item in when you arrive. There may be a short wait, so have a drink and some cake. When a fixer is free, sit with them while they work: ask questions, watch, and help if you like.',
    ],
    [
        'What if it can’t be fixed?',
        'Sometimes an item is beyond repair. Your fixer will explain why and suggest how to dispose of it responsibly. You need to take it home with you, as we can’t dispose of items.',
    ],
];
</script>

<template>
    <Head title="Don’t bin it, repair it" />

    <section class="bg-brand text-brand-foreground">
        <div
            class="mx-auto grid w-full max-w-6xl items-center gap-8 px-4 py-10 md:grid-cols-2 md:py-16"
        >
            <div class="grid gap-5">
                <h1
                    class="text-4xl font-semibold tracking-tight text-balance md:text-5xl"
                >
                    Got something that’s busted? Don’t bin it, repair it!
                </h1>
                <p class="max-w-prose text-lg leading-relaxed opacity-90">
                    Bring your broken household items to Repair Cafe Leighton
                    Buzzard. Our volunteer fixers will try to mend them with
                    you, for free.
                </p>
            </div>
            <div
                class="rounded-xl bg-background p-6 text-foreground"
                aria-labelledby="next-event"
            >
                <template v-if="nextEvent">
                    <h2
                        id="next-event"
                        class="text-sm font-medium text-muted-foreground"
                    >
                        Our next event
                    </h2>
                    <p class="mt-1 text-2xl font-semibold text-balance">
                        {{ longDate(nextEvent.starts_at) }}
                    </p>
                    <p class="mt-1">
                        {{ timeRange(nextEvent.starts_at, nextEvent.ends_at) }}
                        at {{ nextEvent.venue.name }}
                    </p>
                    <p
                        v-if="nextEvent.venue.description"
                        class="text-sm text-muted-foreground"
                    >
                        {{ nextEvent.venue.description }}
                    </p>
                    <p v-if="skills.length" class="mt-3 text-sm">
                        {{ plural(nextEvent.fixers_count ?? 0, 'fixer') }}
                        coming so far, with skills in
                        {{ skills.join(', ') }}.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <Button size="lg" as-child>
                            <Link
                                :href="
                                    user
                                        ? addItem({
                                              query: { event: nextEvent.id },
                                          })
                                        : register()
                                "
                                >{{
                                    user
                                        ? 'Book in an item'
                                        : 'Register to book in an item'
                                }}</Link
                            >
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <Link :href="showEvent(nextEvent.id)"
                                >Event details</Link
                            >
                        </Button>
                    </div>
                </template>
                <template v-else>
                    <h2 id="next-event" class="text-xl font-semibold">
                        Our next event is being planned
                    </h2>
                    <p class="mt-1 text-muted-foreground">
                        Check back soon for the date.
                    </p>
                </template>
            </div>
        </div>
    </section>

    <section
        class="mx-auto grid w-full max-w-6xl items-center gap-8 px-4 py-14 md:grid-cols-2"
    >
        <img
            src="/images/repair-cafe.jpg"
            alt="Volunteers and visitors mending things together around a table of tools"
            class="aspect-[4/3] w-full rounded-xl object-cover"
            loading="lazy"
        />
        <div class="grid gap-4 leading-relaxed">
            <h2 class="text-2xl font-semibold tracking-tight">
                What is a repair cafe?
            </h2>
            <p>
                A pop-up community event that matches people who need things
                fixed with people who like fixing things. You sit with the fixer
                while they work, so you learn about your item and how it was
                mended.
            </p>
            <p>
                It saves you money, keeps useful things out of landfill and
                passes on skills. We bring the cake, you bring the broken items.
            </p>
            <Link
                :href="events()"
                class="font-medium underline underline-offset-4"
                >See all upcoming events</Link
            >
        </div>
    </section>

    <section class="bg-muted">
        <div class="mx-auto w-full max-w-6xl px-4 py-14">
            <h2 class="text-2xl font-semibold tracking-tight">
                What you can bring
            </h2>
            <p class="mt-2 max-w-prose">
                Small household items you can carry in, such as:
            </p>
            <ul class="mt-6 grid gap-x-10 gap-y-5 md:grid-cols-2">
                <li
                    v-for="[name, examples] in canHelpWith"
                    :key="name"
                    class="flex gap-3"
                >
                    <Check
                        class="mt-0.5 size-5 shrink-0 text-green-700 dark:text-green-400"
                        aria-hidden="true"
                    />
                    <span>
                        <strong class="font-semibold">{{ name }}</strong>
                        <span class="block text-muted-foreground">{{
                            examples
                        }}</span>
                    </span>
                </li>
            </ul>
            <h3 class="mt-10 text-lg font-semibold">
                What we can’t help with at the moment
            </h3>
            <ul class="mt-4 grid gap-x-10 gap-y-5 md:grid-cols-2">
                <li
                    v-for="[name, reason] in cannotHelpWith"
                    :key="name"
                    class="flex gap-3"
                >
                    <X
                        class="mt-0.5 size-5 shrink-0 text-destructive"
                        aria-hidden="true"
                    />
                    <span>
                        <strong class="font-semibold">{{ name }}</strong>
                        <span class="block text-muted-foreground">{{
                            reason
                        }}</span>
                    </span>
                </li>
                <li class="flex gap-3">
                    <X
                        class="mt-0.5 size-5 shrink-0 text-destructive"
                        aria-hidden="true"
                    />
                    <span>
                        <strong class="font-semibold">Bicycles</strong>
                        <span class="block text-muted-foreground">
                            <a
                                href="https://www.facebook.com/Leightonbuzzcycles"
                                class="underline underline-offset-4"
                                >Buzz Cycles</a
                            >
                            run regular Dr Bike repair sessions
                        </span>
                    </span>
                </li>
            </ul>
        </div>
    </section>

    <section
        class="mx-auto grid w-full max-w-6xl gap-10 px-4 py-14 md:grid-cols-[2fr_1fr]"
    >
        <div>
            <h2 class="text-2xl font-semibold tracking-tight">
                Common questions
            </h2>
            <dl class="mt-6 grid gap-6">
                <div v-for="[question, answer] in questions" :key="question">
                    <dt class="font-semibold">{{ question }}</dt>
                    <dd class="mt-1 max-w-prose leading-relaxed">
                        {{ answer }}
                    </dd>
                </div>
            </dl>
        </div>
        <div class="grid content-start gap-4 rounded-xl border p-6">
            <h2 class="text-xl font-semibold">Could you help?</h2>
            <p class="leading-relaxed">
                We’re always looking for people who can fix things, and people
                who can welcome visitors and serve tea. Come once or come every
                month.
            </p>
            <Button as-child>
                <Link :href="user ? volunteering() : register()">{{
                    user ? 'Offer to help' : 'Register to help'
                }}</Link>
            </Button>
            <Link :href="contact()" class="text-sm underline underline-offset-4"
                >Ask us a question</Link
            >
        </div>
    </section>
</template>
