<?php

namespace App\Http\Requests\Settings;

use App\Models\Skill;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSkillsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'skills' => ['array', 'max:100'],
            'skills.*' => ['integer', 'distinct', Rule::exists(Skill::class, 'id')],
        ];
    }
}
