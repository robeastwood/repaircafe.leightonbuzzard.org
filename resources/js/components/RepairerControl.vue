<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Button } from '@/components/ui/button';
import { useAuth } from '@/composables/useAuth';
import { repairer as assignRepairer } from '@/routes/events/items';
import type { Person } from '@/types';

/**
 * Who is repairing an item. Anyone running check-in can choose from the
 * fixers at the event; a fixer can take a free item or hand back their own.
 */
const props = defineProps<{
    eventId: number;
    itemId: number;
    repairer: Person | null;
    canTake: boolean;
    canAssign?: boolean;
    fixers?: Person[];
}>();

const { user } = useAuth();

const isMine = computed(() => props.repairer?.id === user.value?.id);

// Someone who has taken an item without signing up to fix is still an option.
const choices = computed(() => {
    const fixers = props.fixers ?? [];
    const { repairer } = props;

    return repairer && !fixers.some((fixer) => fixer.id === repairer.id)
        ? [...fixers, repairer]
        : fixers;
});

const saving = ref(false);
const error = ref<string>();

const assign = (repairerId: number | null) => {
    router.put(
        assignRepairer.url({ event: props.eventId, item: props.itemId }),
        { repairer_id: repairerId },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                saving.value = true;
                error.value = undefined;
            },
            onFinish: () => (saving.value = false),
            onError: (errors) => (error.value = errors.repairer_id),
        },
    );
};
</script>

<template>
    <div class="grid gap-2">
        <div class="flex flex-wrap items-center gap-3">
            <SelectInput
                v-if="canAssign"
                :key="repairer?.id ?? 0"
                class="max-w-56"
                :aria-label="`Fixer for item ${itemId}`"
                :model-value="String(repairer?.id ?? '')"
                :disabled="saving"
                @update:model-value="
                    (id) => assign(id === '' ? null : Number(id))
                "
            >
                <option value="">No fixer yet</option>
                <option
                    v-for="fixer in choices"
                    :key="fixer.id"
                    :value="String(fixer.id)"
                >
                    {{ fixer.name }}
                </option>
            </SelectInput>
            <p v-else-if="repairer" class="text-sm">
                {{ isMine ? 'You are fixing this' : `With ${repairer.name}` }}
            </p>
            <Button
                v-if="canTake && !repairer"
                variant="outline"
                :disabled="saving"
                @click="assign(user!.id)"
                >I’ll take this</Button
            >
            <Button
                v-if="canTake && isMine"
                variant="ghost"
                :disabled="saving"
                @click="assign(null)"
                >Hand it back</Button
            >
        </div>
        <InputError :message="error" />
    </div>
</template>
