<?php

namespace App\Http\Requests;

class UpdateChatbotRequest extends StoreChatbotRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
