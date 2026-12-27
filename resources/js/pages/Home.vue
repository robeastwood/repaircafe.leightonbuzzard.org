<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/composables/useAuth';
import { longDate, plural, timeRange } from '@/lib/dates';
import { login, register } from '@/routes';
import { create as contact } from '@/routes/contact';
import { index as events, show as showEvent } from '@/routes/events';
import { create as addItem } from '@/routes/items';
import { edit as volunteering } from '@/routes/volunteering';
import type { EventSummary } from '@/types';

defineProps<{ nextEvent: EventSummary | null; skills: string[] }>();

const { user } = useAuth();

const reasons = [
    [
        'Save Money',
        'We’re all looking for ways to save. Many household items are replaced unnecessarily for a minor issue that could be easily repaired for free, or for a fraction of the cost.',
    ],
    [
        'Reduce Waste',
        'On average, we each throw away 23.9kg of e-waste per year. Let’s limit the effects of our throwaway society.',
    ],
    [
        'Learn New Skills',
        'Repair cafes are all about sharing skills to maintain and repair goods. It’s amazing how much you can fix with a few tips, tricks, and a little confidence. Come share your knowledge!',
    ],
];

const canHelpWith = [
    [
        'Textiles and clothing repairs',
        'Textiles and clothing repairs, upholstery and similar',
    ],
    [
        'Household electrical and mechanical',
        'Items such as clocks, toasters, blenders, kettles, lamps, sewing machines, coffee machines, fans etc',
    ],
    [
        'Electronics',
        'Electronics such as headphones, CD/DVD Players, hi-fi systems, portable entertainment, cameras, children’s toys, etc',
    ],
    [
        'Computers',
        'Desktops and laptops; Windows or Mac. (Printers - best effort only)',
    ],
];

const cannotHelpWith = [
    [
        'Large White Goods',
        'Washing machines, dishwashers, microwaves etc. These are too big and bulky to bring in.',
    ],
    [
        'Mobile phones & TVs',
        'We’re not set up for repairing screens of any sort.',
    ],
];

const questions: [string, string[]][] = [
    [
        'How much does it cost?',
        [
            'Our Repair Café operates on a donation basis. We don’t charge for attending or repairs, as our volunteers donate their time and expertise. However, we welcome donations to help cover our running costs, such as venue hire, tools, equipment, and refreshments.',
            'If your repair requires specific replacement parts, you may need to cover those costs. We can advise you on this during the assessment of your item, and where possible we can help you find out where you can purchase the parts. You can then bring the replacement parts with you to the next Repair Café.',
        ],
    ],
    [
        'Do I need to book in advance?',
        [
            'While booking isn’t always required, we recommend registering your item through our website. This saves time when you visit, helps us ensure we have the right repairers available and can manage the flow of repairs effectively. Some items may require specific tools or expertise, so letting us know in advance helps us prepare. However, we always welcome walk-ins and will do our best to accommodate everyone.',
        ],
    ],
    [
        'How does it work on the day?',
        [
            'When you arrive, you will be required to check-in your item, and sign a disclaimer if you have not already done so online.',
            'Depending on the availability of volunteer repairers available at that time, there could be a short wait before a relevant repairer is free to look at your item. Please use this opportunity to buy a drink or some cake and have a chat with others.',
            'When a relevant repairer becomes available, you are encouraged to sit with them, watch the repair process and ask questions (and even assist, if you can). Repair Cafés are essentially about sharing skills and knowledge.',
        ],
    ],
    [
        'What if my item can’t be fixed?',
        [
            'Sometimes, despite our best efforts, items may be beyond repair or the repair might not be economically viable. In these cases, our repairers will explain the issue and might be able to suggest alternatives or recommend reliable places for replacement. The learning experience is still valuable - you’ll understand what went wrong and might be able to make a more informed decision next time you purchase a similar item. We will also help inform on how you can dispose of the item responsibly.',
        ],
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
                    Got something that’s busted?
                    <span class="block">Don’t bin it, repair it!</span>
                </h1>
                <p class="max-w-prose text-lg leading-relaxed opacity-90">
                    Have you got small household items that need some tender
                    loving care (TLC) and you haven’t got the time or skills to
                    fix them yourself? Don’t bin them, bring them to the Repair
                    Café Leighton Buzzard and let our volunteer fixers try to
                    mend them or give advice.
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

    <section class="mx-auto w-full max-w-6xl px-4 pt-14">
        <ul class="grid gap-8 md:grid-cols-3">
            <li v-for="[title, text] in reasons" :key="title">
                <h2 class="text-lg font-semibold">{{ title }}</h2>
                <p class="mt-1 leading-relaxed">{{ text }}</p>
            </li>
        </ul>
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
                What is a Repair Café?
            </h2>
            <p>
                A Repair Café is a pop-up community event that matches people
                who need stuff fixed with people who like to fix things. A key
                principle of a Repair Café is that when you bring an item to be
                repaired, you sit with the repairer whilst they attempt to carry
                out the fix, so that you learn more about the item and the
                repair process.
            </p>
            <p>
                <a
                    href="https://totallylb.wordpress.com/"
                    class="underline underline-offset-4"
                    >Totally Leighton Buzzard</a
                >
                host monthly Repair Café events in Leighton Buzzard. We bring
                the cake, you bring your broken items! Everyone brings a
                willingness to share and learn.
            </p>
            <h2 class="mt-4 text-2xl font-semibold tracking-tight">
                Why do we run a Repair Café?
            </h2>
            <p>
                Repair Cafés are part of fixing our relationship with our
                belongings and things and helping reduce waste and landfill. The
                first Repair Café started in 2009 in Amsterdam, Holland and has
                grown worldwide to over 2000 cafes in various forms.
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
                What types of items can be brought for repair?
            </h2>
            <p class="mt-2 max-w-prose">
                We welcome small household items and appliances that you can
                bring to our events. These for example include:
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
                Things we can’t help with at the moment:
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
                            We can’t accept bicycles for now, however the Buzz
                            Cycles group runs existing regular Dr Bike repair
                            sessions.
                            <a
                                href="https://www.facebook.com/Leightonbuzzcycles"
                                class="underline underline-offset-4"
                                >Find out more about Dr Bike</a
                            >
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
                Frequently Asked Questions
            </h2>
            <dl class="mt-6 grid gap-6">
                <div v-for="[question, answers] in questions" :key="question">
                    <dt class="font-semibold">{{ question }}</dt>
                    <dd class="mt-1 grid max-w-prose gap-3 leading-relaxed">
                        <p v-for="answer in answers" :key="answer">
                            {{ answer }}
                        </p>
                    </dd>
                </div>
            </dl>
        </div>
        <div class="grid gap-4 self-start rounded-xl border p-6">
            <h2 class="text-xl font-semibold">
                Can I volunteer as a repairer?
            </h2>
            <p class="leading-relaxed">
                Absolutely! We’re always looking for people with repair skills
                to join our team. Whether you’re a professional or an
                experienced hobbyist, if you have skills in electronics,
                mechanics, textiles, or general repairs, we’d love to hear from
                you. You don’t need to commit to every session - even helping
                out occasionally makes a big difference. It’s a great way to
                share your knowledge, meet like-minded people, and contribute to
                reducing waste in our community.
            </p>
            <p v-if="user" class="leading-relaxed">
                Please
                <Link
                    :href="volunteering()"
                    class="underline underline-offset-4"
                    >update your profile</Link
                >
                to register as a repairer and let us know what skills you can
                offer, or
                <Link :href="contact()" class="underline underline-offset-4"
                    >contact us</Link
                >
                for more information.
            </p>
            <p v-else class="leading-relaxed">
                Please
                <Link :href="register()" class="underline underline-offset-4"
                    >register</Link
                >
                or
                <Link :href="login()" class="underline underline-offset-4"
                    >login</Link
                >
                and let us know what skills you can donate, or
                <Link :href="contact()" class="underline underline-offset-4"
                    >contact us</Link
                >
                for more information.
            </p>
        </div>
    </section>
</template>
