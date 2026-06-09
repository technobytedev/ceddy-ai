<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'embed_token' => ['required', 'string', 'max:255'],
            'visitor_token' => ['required', 'string', 'max:120'],
            'conversation_token' => ['nullable', 'string', 'max:80'],
            'origin_host' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ];
    }
}
