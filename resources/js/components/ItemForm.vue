<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Category, Item, Option } from '@/types';

/** The fields shared by adding and editing an item. */
const props = defineProps<{
    categories: Category[];
    powerSources: Option[];
    errors: Partial<Record<string, string>>;
    item?: Item;
}>();

const categoryId = ref(props.item ? String(props.item.category.id) : '');
const powered = ref(props.item?.powered.value ?? '');

const usualPowerSource = computed(
    () =>
        props.categories.find(
            (category) => String(category.id) === categoryId.value,
        )?.powered,
);

// Most things in a category are powered the same way, so fill that in.
watch(usualPowerSource, (value) => {
    if (value) {
        powered.value = value;
    }
});
</script>

<template>
    <div class="grid gap-6">
        <div class="grid gap-2">
            <Label for="description">What is it?</Label>
            <Input
                id="description"
                name="description"
                class="h-10"
                :default-value="item?.description"
                required
                maxlength="255"
                aria-describedby="description-help"
                :aria-invalid="!!errors.description"
            />
            <p id="description-help" class="text-sm text-muted-foreground">
                Include the make and model if you can, for example “Kenwood Chef
                KM200 food mixer”.
            </p>
            <InputError :message="errors.description" />
        </div>

        <div class="grid gap-2">
            <Label for="category_id">Type of item</Label>
            <SelectInput
                id="category_id"
                v-model="categoryId"
                name="category_id"
                required
                :aria-invalid="!!errors.category_id"
            >
                <option value="" disabled>Choose a type</option>
                <option
                    v-for="category in categories"
                    :key="category.id"
                    :value="String(category.id)"
                >
                    {{ category.name }}
                </option>
            </SelectInput>
            <InputError :message="errors.category_id" />
        </div>

        <div class="grid gap-2">
            <Label for="issue">What’s wrong with it?</Label>
            <Textarea
                id="issue"
                name="issue"
                :default-value="item?.issue"
                required
                maxlength="5000"
                aria-describedby="issue-help"
                :aria-invalid="!!errors.issue"
            />
            <p id="issue-help" class="text-sm text-muted-foreground">
                The more detail, the better prepared our fixers will be. For
                example “It buzzes when switched on, but the mixer doesn’t
                turn”.
            </p>
            <InputError :message="errors.issue" />
        </div>

        <div class="grid gap-2">
            <Label for="powered">How is it powered?</Label>
            <SelectInput
                id="powered"
                v-model="powered"
                name="powered"
                required
                :aria-invalid="!!errors.powered"
            >
                <option value="" disabled>Choose one</option>
                <option
                    v-for="source in powerSources"
                    :key="source.value"
                    :value="source.value"
                >
                    {{ source.label }}
                </option>
            </SelectInput>
            <InputError :message="errors.powered" />
        </div>
    </div>
</template>
