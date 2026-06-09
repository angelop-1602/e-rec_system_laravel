<?php

namespace App\Http\Requests\Rec;

use App\DecisionResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'recommendation' => ['required', Rule::in(DecisionResult::values())],
            'payload' => ['nullable', 'array'],
            'is_final' => ['boolean'],
            'issues' => ['nullable', 'array'],
            'issues.*.issue' => ['required_with:issues', 'string', 'max:2000'],
            'issues.*.evidence' => ['nullable', 'string', 'max:2000'],
            'issues.*.required_action' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
