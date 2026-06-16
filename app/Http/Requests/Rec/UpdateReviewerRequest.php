<?php

namespace App\Http\Requests\Rec;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateReviewerRequest extends FormRequest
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
        $reviewer = $this->route('reviewer');
        $reviewerId = $reviewer instanceof User ? $reviewer->id : $reviewer;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($reviewerId)],
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
        ];
    }
}
