<?php

namespace App\Http\Requests\Events;

use App\Http\Requests\Items\SaveItemRequest;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class WalkInRequest extends SaveItemRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('checkIn', $this->route('event')) ?? false;
    }

    public function rules(): array
    {
        return [
            ...Arr::except(parent::rules(), 'event_id'),
            'person_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')],
            'name' => [Rule::requiredIf(! $this->filled('person_id')), 'nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['disclaimer.accepted' => __('The visitor needs to accept the repair disclaimer first.')];
    }

    public function visitor(): ?User
    {
        return $this->filled('person_id') ? User::query()->findOrFail($this->integer('person_id')) : null;
    }
}
