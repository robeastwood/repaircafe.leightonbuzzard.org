<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '@/components/PageHeader.vue';
import { show } from '@/routes/policies';

defineProps<{ policies: { slug: string; title: string }[] }>();
</script>

<template>
    <Head title="Policies" />

    <div class="grid gap-6 p-4 py-8 md:p-6">
        <PageHeader title="Policies" />
        <ul class="divide-y rounded-xl border">
            <li v-for="policy in policies" :key="policy.slug">
                <Link
                    :href="show(policy.slug)"
                    class="block p-4 font-medium underline-offset-4 hover:underline"
                    >{{ policy.title }}</Link
                >
            </li>
        </ul>
    </div>
</template>
