<?php

namespace App\Http\Requests\Admin;

use App\Enums\PowerSource;
use App\Enums\ReferenceList;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveReferenceDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Adding and editing need the same permission.
        return $this->user()?->can('create', $this->list()->model()) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique($this->list()->model(), 'name')->ignore($this->route('id')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            ...$this->list() === ReferenceList::Categories
                ? ['powered' => ['required', Rule::enum(PowerSource::class)]]
                : [],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => __('There is already one with this name. It may have been removed, in which case you can bring it back.')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['powered' => 'usual power source'];
    }

    private function list(): ReferenceList
    {
        $list = $this->route('list');

        return $list instanceof ReferenceList ? $list : ReferenceList::from((string) $list);
    }
}
