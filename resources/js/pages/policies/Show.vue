<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{ title: string; html: string }>();
</script>

<template>
    <Head :title="title" />

    <!-- Our own Markdown files, with any HTML in them escaped on the server. -->
    <!-- oxlint-disable-next-line vue/no-v-html -->
    <article class="prose p-4 py-8 md:p-6" v-html="html" />
</template>
