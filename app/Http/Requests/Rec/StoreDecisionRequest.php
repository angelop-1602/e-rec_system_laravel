<?php

namespace App\Http\Requests\Rec;

use App\DecisionResult;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision_result' => ['required', Rule::in(DecisionResult::values())],
            'decision_date' => ['required', 'date'],
            'meeting_date' => ['nullable', 'date'],
            'summary' => ['nullable', 'string', 'max:4000'],
            'payload' => ['nullable', 'array'],
        ];
    }
}
