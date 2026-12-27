<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        return $this->user()?->can($role ? 'update' : 'create', $role ?? Role::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Role::class)->ignore($this->route('role'))],
            'description' => ['nullable', 'string', 'max:255'],
            'is_open_to_applications' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => [Rule::enum(Permission::class)],
        ];
    }

    /**
     * @return array{name: string, description: string|null, is_open_to_applications: bool}
     */
    public function roleAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->input('description'),
            'is_open_to_applications' => $this->boolean('is_open_to_applications'),
        ];
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return array_values($this->enums('permissions', Permission::class));
    }
}
