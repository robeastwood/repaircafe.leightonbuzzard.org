<script setup lang="ts">
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EventFormValues, Venue } from '@/types';

/** The fields shared by adding and editing an event. */
const props = defineProps<{
    venues: Venue[];
    errors: Partial<Record<string, string>>;
    values?: EventFormValues;
}>();

const venueId = ref(
    String(
        props.values?.venue_id ??
            (props.venues.length === 1 ? props.venues[0].id : ''),
    ),
);
</script>

<template>
    <div class="grid gap-6">
        <div class="grid gap-2">
            <Label for="venue_id">Venue</Label>
            <SelectInput
                id="venue_id"
                v-model="venueId"
                name="venue_id"
                required
                :aria-invalid="!!errors.venue_id"
            >
                <option value="" disabled>Choose a venue</option>
                <option
                    v-for="venue in venues"
                    :key="venue.id"
                    :value="String(venue.id)"
                >
                    {{ venue.name }}
                </option>
            </SelectInput>
            <InputError :message="errors.venue_id" />
        </div>
        <div class="grid gap-2">
            <Label for="date">Date</Label>
            <Input
                id="date"
                name="date"
                type="date"
                class="h-10"
                :default-value="values?.date"
                required
                :aria-invalid="!!errors.date"
            />
            <InputError :message="errors.date" />
        </div>
        <div class="grid grid-cols-2 items-start gap-4">
            <div class="grid gap-2">
                <Label for="start_time">Starts at</Label>
                <Input
                    id="start_time"
                    name="start_time"
                    type="time"
                    class="h-10"
                    :default-value="values?.start_time ?? '10:30'"
                    required
                    :aria-invalid="!!errors.start_time"
                />
                <InputError :message="errors.start_time" />
            </div>
            <div class="grid gap-2">
                <Label for="end_time">Ends at</Label>
                <Input
                    id="end_time"
                    name="end_time"
                    type="time"
                    class="h-10"
                    :default-value="values?.end_time ?? '13:30'"
                    required
                    :aria-invalid="!!errors.end_time"
                />
                <InputError :message="errors.end_time" />
            </div>
        </div>
    </div>
</template>
