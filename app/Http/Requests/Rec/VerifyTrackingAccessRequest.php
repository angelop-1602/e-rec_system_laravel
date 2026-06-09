<?php

namespace App\Http\Requests\Rec;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTrackingAccessRequest extends FormRequest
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
            'tracking_code' => ['required', 'string', 'max:40'],
            'pin' => ['required', 'digits:6'],
        ];
    }
}
