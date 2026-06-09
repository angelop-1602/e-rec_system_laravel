<?php

namespace App\Http\Requests\Rec;

use App\CompletenessScreeningItemStatus;
use App\CompletenessScreeningItemType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompletenessScreeningRequest extends FormRequest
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
            'action' => ['required', Rule::in(['accept', 'return_for_changes'])],
            'summary_note' => ['nullable', 'string', 'max:4000'],
            'items' => ['nullable', 'array'],
            'items.*.item_type' => ['required_with:items', Rule::in(CompletenessScreeningItemType::values())],
            'items.*.item_key' => ['required_with:items', 'string', 'max:160'],
            'items.*.section_key' => ['nullable', 'string', 'max:160'],
            'items.*.label_snapshot' => ['required_with:items', 'string', 'max:300'],
            'items.*.status' => ['required_with:items', Rule::in(CompletenessScreeningItemStatus::values())],
            'items.*.chair_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
