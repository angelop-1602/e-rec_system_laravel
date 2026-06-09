<?php

namespace App\Http\Requests\Rec;

use App\ReviewKind;
use App\ReviewRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewAssignmentRequest extends FormRequest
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
            'review_route' => ['required', Rule::in(ReviewRoute::values())],
            'review_kind' => ['nullable', Rule::in(ReviewKind::values())],
            'reviewer_ids' => ['required', 'array', 'min:1'],
            'reviewer_ids.*' => ['integer', 'exists:users,id'],
            'due_at' => ['nullable', 'date', 'after:today'],
        ];
    }
}
