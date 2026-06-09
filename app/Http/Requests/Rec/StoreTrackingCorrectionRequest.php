<?php

namespace App\Http\Requests\Rec;

use Illuminate\Foundation\Http\FormRequest;

class StoreTrackingCorrectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'pi_response_note' => ['required', 'string', 'max:4000'],
            'documents' => ['nullable', 'array'],
            'documents.*' => [
                'file',
                'mimetypes:application/msword,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,image/jpeg,image/png',
                'max:51200',
            ],
        ];
    }
}
