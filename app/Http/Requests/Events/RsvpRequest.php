<?php

namespace App\Http\Requests\Events;

use App\Enums\Attendance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RsvpRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attendance' => ['required', Rule::enum(Attendance::class)],
        ];
    }

    public function attendance(): Attendance
    {
        return Attendance::from($this->string('attendance')->toString());
    }
}
