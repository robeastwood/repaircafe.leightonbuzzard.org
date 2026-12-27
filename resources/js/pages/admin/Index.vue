<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { useAuth } from '@/composables/useAuth';
import { adminSections } from '@/lib/admin';

defineProps<{ applicationsToReview: number }>();

const { can } = useAuth();
const sections = adminSections.filter(({ permission }) => can(permission));
</script>

<template>
    <Head title="Admin" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader title="Admin" />
        <ul class="grid gap-3 sm:grid-cols-2">
            <li v-for="section in sections" :key="section.title">
                <Link
                    :href="section.href"
                    class="flex h-full items-start gap-3 rounded-xl border bg-card p-4 transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                >
                    <component
                        :is="section.icon"
                        class="mt-0.5 size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">{{
                            section.title
                        }}</span>
                        <span class="text-sm text-muted-foreground">{{
                            section.description
                        }}</span>
                    </span>
                    <Badge
                        v-if="
                            section.permission === 'applications.review' &&
                            applicationsToReview
                        "
                        >{{ applicationsToReview }} waiting</Badge
                    >
                </Link>
            </li>
        </ul>
    </div>
</template>
