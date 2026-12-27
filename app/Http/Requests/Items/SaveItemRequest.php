<?php

namespace App\Http\Requests\Items;

use App\Enums\Permission;
use App\Enums\PowerSource;
use App\Models\Category;
use App\Models\Event;
use App\Models\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        return $item instanceof Item
            ? $this->user()?->can('update', $item) ?? false
            : $this->user()?->can('create', Item::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'category_id' => ['required', 'integer', Rule::exists(Category::class, 'id')->withoutTrashed()],
            'description' => ['required', 'string', 'max:255'],
            'issue' => ['required', 'string', 'max:5000'],
            'powered' => ['required', Rule::enum(PowerSource::class)],
        ];

        if ($this->isMethod('POST')) {
            $rules['disclaimer'] = ['accepted'];
            $rules['event_id'] = [
                'nullable',
                'integer',
                Rule::exists(Event::class, 'id')->withoutTrashed()->where(fn ($query) => $query->where('ends_at', '>=', now())),
            ];
        }

        if ($this->mayChangeVisitorName()) {
            // Present, so that leaving it out by mistake does not clear it.
            $rules['visitor_name'] = ['present', 'nullable', 'string', 'max:255'];
        }

        // Keep a category that has since been retired when editing an old item.
        $item = $this->route('item');

        if ($item instanceof Item && $this->integer('category_id') === $item->category_id) {
            $rules['category_id'] = ['required', 'integer'];
        }

        return $rules;
    }

    /**
     * The name of a visitor without an account, which organisers may correct
     * or clear.
     */
    public function mayChangeVisitorName(): bool
    {
        $item = $this->route('item');

        return $item instanceof Item
            && $item->user_id === null
            && ($this->user()?->can(Permission::ManageItems) ?? false);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'disclaimer.accepted' => __('Please read and accept the repair disclaimer.'),
            'event_id.exists' => __('That event is no longer available.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['category_id' => 'type of item', 'issue' => 'problem', 'powered' => 'power source'];
    }

    /**
     * @return array<string, mixed>
     */
    public function itemAttributes(): array
    {
        return $this->safe(['category_id', 'description', 'issue', 'powered']);
    }
}
