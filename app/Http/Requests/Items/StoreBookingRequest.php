<?php

namespace App\Http\Requests\Items;

use App\Models\Event;
use App\Models\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('item')) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Item $item */
        $item = $this->route('item');

        return [
            'event_id' => ['required', 'integer', Rule::exists(Event::class, 'id')->withoutTrashed()],
            // Items brought over from the old site have no record of this.
            'disclaimer' => [Rule::when($item->disclaimer_accepted_at === null, ['accepted'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'disclaimer.accepted' => __('Please read and accept the repair disclaimer.'),
        ];
    }
}
