<?php

namespace App\Http\Requests\Items;

use App\Enums\ItemStatus;
use App\Models\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('addNote', $this->route('item')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Item $item */
        $item = $this->route('item');
        $mayChangeStatus = $this->user()?->can('updateStatus', $item) ?? false;

        return [
            'status' => $mayChangeStatus ? ['nullable', Rule::enum(ItemStatus::class)] : ['prohibited'],
            // A change of status can speak for itself.
            'note' => [Rule::requiredIf(! $this->filled('status')), 'nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required' => __('Write a note or choose a new status.')];
    }

    public function status(): ?ItemStatus
    {
        return $this->enum('status', ItemStatus::class);
    }
}
