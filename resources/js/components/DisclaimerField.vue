<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { show as policy } from '@/routes/policies';

/** On behalf of a visitor when a volunteer is filling in the form. */
defineProps<{ error?: string; forVisitor?: boolean }>();
</script>

<template>
    <div class="grid gap-2">
        <div class="flex items-start gap-3">
            <Checkbox
                id="disclaimer"
                name="disclaimer"
                value="1"
                class="mt-0.5 size-5"
                :aria-invalid="!!error"
            />
            <Label for="disclaimer" class="block leading-normal font-normal">
                {{
                    forVisitor
                        ? 'The visitor has read and accepts the'
                        : 'I have read and accept the'
                }}
                <a
                    :href="policy.url('repair-disclaimer')"
                    target="_blank"
                    class="underline underline-offset-4"
                    >repair disclaimer</a
                >
                and
                <a
                    :href="policy.url('health-and-safety')"
                    target="_blank"
                    class="underline underline-offset-4"
                    >health and safety policy</a
                >. Repairs are done by volunteers on a best-efforts basis, and
                {{ forVisitor ? 'they accept' : 'I accept' }} the risks.
            </Label>
        </div>
        <InputError :message="error" />
    </div>
</template>
