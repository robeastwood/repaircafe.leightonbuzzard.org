<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { plural, shortDate } from '@/lib/dates';
import { index as admin } from '@/routes/admin';
import { index, review } from '@/routes/admin/applications';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin', href: admin() },
            { title: 'Offers to help', href: index() },
        ],
    },
});

const props = defineProps<{
    applications: {
        id: number;
        role: string;
        message: string | null;
        created_at: string;
        name: string;
        email: string;
        is_verified: boolean;
        skills: string[];
        helped_count: number;
        can_approve: boolean;
    }[];
}>();

const chosen = ref<number[]>([]);
const saving = ref(false);
const error = ref<string>();

const approvable = computed(() =>
    props.applications.filter((application) => application.can_approve),
);
const allChosen = computed(
    () =>
        approvable.value.length > 0 &&
        chosen.value.length === approvable.value.length,
);

const toggle = (id: number, on: boolean) => {
    chosen.value = on
        ? [...chosen.value, id]
        : chosen.value.filter((other) => other !== id);
};
const toggleAll = (on: boolean) => {
    chosen.value = on ? approvable.value.map(({ id }) => id) : [];
};

const decide = (decision: 'approved' | 'declined', applications: number[]) => {
    router.post(
        review.url(),
        { decision, applications },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                saving.value = true;
                error.value = undefined;
            },
            onFinish: () => (saving.value = false),
            onSuccess: () => {
                chosen.value = chosen.value.filter((id) =>
                    props.applications.some((other) => other.id === id),
                );
            },
            onError: (errors) => (error.value = Object.values(errors)[0]),
        },
    );
};
</script>

<template>
    <Head title="Offers to help" />

    <div class="mx-auto grid w-full max-w-4xl gap-6 p-4 md:p-6">
        <PageHeader
            title="Offers to help"
            description="Approving someone gives them the role straight away."
        />

        <div
            v-if="approvable.length > 1"
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-muted p-4"
        >
            <label class="flex items-center gap-3">
                <Checkbox
                    :model-value="allChosen"
                    class="size-5 bg-background"
                    @update:model-value="(on) => toggleAll(on === true)"
                />
                Choose all {{ approvable.length }}
            </label>
            <Button
                :disabled="!chosen.length || saving"
                @click="decide('approved', chosen)"
                >Approve {{ chosen.length || 'chosen' }}</Button
            >
        </div>
        <InputError :message="error" />

        <ul v-if="applications.length" class="grid gap-4">
            <li
                v-for="application in applications"
                :key="application.id"
                class="flex items-start gap-3 rounded-xl border bg-card p-4"
            >
                <Checkbox
                    v-if="approvable.length > 1"
                    :model-value="chosen.includes(application.id)"
                    :disabled="!application.can_approve"
                    :aria-label="`Choose ${application.name}, ${application.role}`"
                    class="mt-0.5 size-5"
                    @update:model-value="
                        (on) => toggle(application.id, on === true)
                    "
                />
                <div class="grid min-w-0 flex-1 gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-semibold break-words">
                                {{ application.name }}
                            </h2>
                            <p class="text-sm break-all text-muted-foreground">
                                {{ application.email }}
                            </p>
                        </div>
                        <Badge variant="secondary">{{
                            application.role
                        }}</Badge>
                    </div>
                    <p
                        v-if="application.message"
                        class="max-w-prose break-words whitespace-pre-line"
                    >
                        {{ application.message }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Offered {{ shortDate(application.created_at) }}.
                        {{
                            application.helped_count
                                ? `Has helped at ${plural(application.helped_count, 'event')}.`
                                : 'Has not helped at an event yet.'
                        }}
                        <template v-if="application.skills.length"
                            >Skills:
                            {{ application.skills.join(', ') }}.</template
                        >
                        <template v-if="!application.is_verified">
                            Email address not confirmed.</template
                        >
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <Button
                            v-if="application.can_approve"
                            :variant="
                                approvable.length > 1 ? 'outline' : 'default'
                            "
                            :disabled="saving"
                            :aria-label="`Approve ${application.name} as ${application.role}`"
                            @click="decide('approved', [application.id])"
                            >Approve</Button
                        >
                        <Button
                            variant="ghost"
                            :disabled="saving"
                            :aria-label="`Decline ${application.name} as ${application.role}`"
                            @click="decide('declined', [application.id])"
                            >Decline</Button
                        >
                    </div>
                </div>
            </li>
        </ul>
        <EmptyState v-else>Nobody is waiting for an answer.</EmptyState>
    </div>
</template>
