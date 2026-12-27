<?php

namespace App\Http\Requests\Settings;

use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ApplyForRoleRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role_id' => ['bail', 'required', 'integer', Rule::exists(Role::class, 'id')->where('is_open_to_applications', true)],
            'message' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $user = $this->user();
                $roleId = $this->integer('role_id');

                if ($user?->roles()->whereKey($roleId)->exists()) {
                    $validator->errors()->add('role_id', __('You already have this role.'));
                } elseif ($user?->roleApplications()->pending()->where('role_id', $roleId)->exists()) {
                    $validator->errors()->add('role_id', __('You have already applied. An organiser will be in touch.'));
                }
            },
        ];
    }
}
