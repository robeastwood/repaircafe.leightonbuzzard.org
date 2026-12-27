<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EditableRole, PermissionOption } from '@/types';

/** The fields shared by adding and editing a role. */
defineProps<{
    permissions: PermissionOption[];
    errors: Partial<Record<string, string>>;
    role?: EditableRole;
}>();
</script>

<template>
    <div class="grid gap-6">
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input
                id="name"
                name="name"
                class="h-10"
                :default-value="role?.name"
                required
                maxlength="255"
                :aria-invalid="!!errors.name"
            />
            <InputError :message="errors.name" />
        </div>
        <div class="grid gap-2">
            <Label for="description">Description</Label>
            <Input
                id="description"
                name="description"
                class="h-10"
                :default-value="role?.description ?? ''"
                maxlength="255"
                :aria-invalid="!!errors.description"
            />
            <InputError :message="errors.description" />
        </div>
        <div class="flex items-start gap-3">
            <Checkbox
                id="is_open_to_applications"
                name="is_open_to_applications"
                value="1"
                :default-value="role?.is_open_to_applications"
                class="mt-0.5 size-5"
            />
            <Label for="is_open_to_applications" class="grid gap-1">
                People can offer to take on this role
                <span class="font-normal text-muted-foreground"
                    >It appears under Volunteering in everyone’s settings. You
                    still approve each person.</span
                >
            </Label>
        </div>
        <fieldset class="grid gap-4">
            <legend class="mb-4 font-medium">What it allows</legend>
            <div
                v-for="permission in permissions"
                :key="permission.value"
                class="flex items-start gap-3"
            >
                <Checkbox
                    :id="permission.value"
                    name="permissions[]"
                    :value="permission.value"
                    :default-value="
                        role?.permissions.includes(permission.value)
                    "
                    :disabled="!permission.can_grant"
                    class="size-5"
                />
                <Label :for="permission.value" class="leading-normal">{{
                    permission.label
                }}</Label>
            </div>
            <InputError :message="errors.permissions" />
        </fieldset>
    </div>
</template>
