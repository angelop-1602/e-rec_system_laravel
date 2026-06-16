<?php

namespace App\Http\Requests\Rec;

use App\CompletenessScreeningItemStatus;
use App\CompletenessScreeningItemType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'risk_level' => ['nullable', Rule::in(['minimal', 'more_than_minimal'])],
            'summary_note' => ['nullable', 'string', 'max:4000'],
            'items' => ['nullable', 'array'],
            'items.*.item_type' => ['required_with:items', Rule::in(CompletenessScreeningItemType::values())],
            'items.*.item_key' => ['required_with:items', 'string', 'max:160'],
            'items.*.section_key' => ['nullable', 'string', 'max:160'],
            'items.*.label_snapshot' => ['required_with:items', 'string', 'max:300'],
            'items.*.file_id' => ['nullable', 'integer', 'exists:protocol_files,id'],
            'items.*.status' => ['required_with:items', Rule::in(CompletenessScreeningItemStatus::values())],
            'items.*.chair_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $protocol = $this->route('protocol');

                $items = collect($this->input('items', []))
                    ->filter(fn (mixed $item): bool => is_array($item));

                if ($items->isEmpty()) {
                    return;
                }

                $actionableItems = $items->filter(fn (array $item): bool => in_array($item['status'] ?? null, [
                    CompletenessScreeningItemStatus::Returned->value,
                    CompletenessScreeningItemStatus::Missing->value,
                ], true));
                $pendingItems = $items->filter(fn (array $item): bool => ($item['status'] ?? null) === CompletenessScreeningItemStatus::Pending->value);

                foreach ($actionableItems as $index => $item) {
                    if (trim((string) ($item['chair_note'] ?? '')) === '') {
                        $validator->errors()->add("items.$index.chair_note", 'Add a chair note before returning or requiring this document.');
                    }
                }

                if ($this->input('action') === 'accept' && $actionableItems->isNotEmpty()) {
                    $validator->errors()->add('action', 'Accept the initial check only after all returned or missing documents are cleared.');
                }

                if ($this->input('action') === 'accept' && $pendingItems->isNotEmpty()) {
                    $validator->errors()->add('action', 'Review all pending submitted documents before accepting the initial check.');
                }

                if ($this->input('action') === 'return_for_changes' && $actionableItems->isEmpty()) {
                    $validator->errors()->add('action', 'Mark at least one document as returned or missing before returning the submission.');
                }
            },
        ];
    }
}
