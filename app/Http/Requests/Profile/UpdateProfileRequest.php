<?php

namespace App\Http\Requests\Profile;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:500'],
            'intent' => ['sometimes', 'nullable', 'string', Rule::in(User::INTENTS)],
            'interests' => ['sometimes', 'nullable', 'array', 'max:10'],
            'interests.*' => ['required', 'string', 'min:2', 'max:40'],
            'social_links' => ['sometimes', 'nullable', 'array'],
            'social_links.instagram' => ['sometimes', 'nullable', 'string', 'max:100'],
            'social_links.whatsapp' => ['sometimes', 'nullable', 'string', 'max:40'],
        ];
    }
}
