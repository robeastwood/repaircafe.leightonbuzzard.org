<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { longDate, plural } from '@/lib/dates';
import { show as showEvent } from '@/routes/events';
import type { EventSummary, ItemCardDetails } from '@/types';

defineProps<{ event: EventSummary; items: ItemCardDetails[] }>();

const print = () => window.print();
</script>

<template>
    <Head :title="`Item cards, ${longDate(event.starts_at)}`" />

    <main class="grid gap-6 p-4 md:p-6 print:block print:p-0">
        <header
            class="flex flex-wrap items-start justify-between gap-4 print:hidden"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Item cards
                </h1>
                <p class="mt-1 text-muted-foreground">
                    {{ longDate(event.starts_at) }}, {{ event.venue.name }}.
                    {{ plural(items.length, 'card') }}, three across on
                    landscape A4.
                </p>
            </div>
            <div class="flex gap-3">
                <Button :disabled="!items.length" @click="print"
                    ><Printer aria-hidden="true" /> Print</Button
                >
                <Button variant="ghost" as-child>
                    <Link :href="showEvent(event.id)">Back to event</Link>
                </Button>
            </div>
        </header>

        <div class="cards">
            <article v-for="item in items" :key="item.id" class="card">
                <header>
                    <h2><small>Item</small> {{ item.id }}</h2>
                    <span class="tag">{{ item.status }}</span>
                </header>
                <p class="description">{{ item.description }}</p>
                <dl>
                    <div>
                        <dt>Type</dt>
                        <dd>{{ item.category }}</dd>
                    </div>
                    <div>
                        <dt>Power</dt>
                        <dd>{{ item.powered }}</dd>
                    </div>
                    <div class="wide">
                        <dt>What’s wrong with it</dt>
                        <dd class="issue">{{ item.issue }}</dd>
                    </div>
                    <div class="wide">
                        <dt>Owner</dt>
                        <dd class="owner">{{ item.owner ?? 'Not known' }}</dd>
                    </div>
                </dl>
            </article>
        </div>
    </main>
</template>

<!-- Always black on white, so the preview matches the paper. -->
<style scoped>
.cards {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 18rem), 1fr));
    gap: 0.4cm;
    align-items: start;
}

.card {
    break-inside: avoid;
    border: 2px solid #000;
    padding: 0.3cm;
    background: #fff;
    color: #000;
    font-size: 10pt;
    line-height: 1.35;
    overflow-wrap: anywhere;
}

.card header {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.3cm;
    margin-bottom: 0.2cm;
    border-bottom: 2px solid #000;
    padding-bottom: 0.15cm;
}

.card h2 {
    font-size: 40pt;
    font-weight: 600;
    line-height: 1;
}

.card small {
    font-size: 10pt;
    font-weight: 400;
}

.tag {
    border: 1px solid #000;
    padding: 0 0.15cm;
}

.description {
    margin-bottom: 0.2cm;
    font-size: 12pt;
    font-weight: 600;
}

.card dl {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.2cm;
}

.wide {
    grid-column: 1 / -1;
}

.card dt {
    font-size: 8pt;
}

/* The full text is on the item's page; a card has to fit on one sheet. */
.issue {
    display: -webkit-box;
    overflow: hidden;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 10;
    white-space: pre-line;
}

.owner {
    font-weight: 600;
}

@media print {
    @page {
        size: A4 landscape;
        margin: 0.7cm;
    }

    .cards {
        grid-template-columns: repeat(3, 1fr);
    }
}
</style>
