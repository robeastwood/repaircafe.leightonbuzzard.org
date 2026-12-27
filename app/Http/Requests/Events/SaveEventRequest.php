<?php

namespace App\Http\Requests\Events;

use App\Models\Event;
use App\Models\Venue;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->event();

        return $this->user()?->can($event ? 'update' : 'create', $event ?? Event::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->event();

        return [
            'venue_id' => [
                'required',
                'integer',
                // Keep a venue that has since been retired when editing an old event.
                $this->integer('venue_id') === $event?->venue_id
                    ? Rule::exists(Venue::class, 'id')
                    : Rule::exists(Venue::class, 'id')->withoutTrashed(),
            ],
            'date' => [
                'bail',
                'required',
                'date_format:Y-m-d',
                // Finished events can still be corrected.
                Rule::when(! $event?->hasFinished(), ['after_or_equal:today']),
            ],
            'start_time' => ['bail', 'required', 'date_format:H:i'],
            'end_time' => ['bail', 'required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.after_or_equal' => __('Choose today or a later date.'),
            'end_time.after' => __('The event must end after it starts.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['venue_id' => 'venue'];
    }

    /**
     * @return array<string, mixed>
     */
    public function eventAttributes(): array
    {
        $date = $this->string('date')->toString();

        return [
            'venue_id' => $this->integer('venue_id'),
            'starts_at' => Date::parse($date.' '.$this->string('start_time')->toString()),
            'ends_at' => Date::parse($date.' '.$this->string('end_time')->toString()),
        ];
    }

    private function event(): ?Event
    {
        $event = $this->route('event');

        return $event instanceof Event ? $event : null;
    }
}
