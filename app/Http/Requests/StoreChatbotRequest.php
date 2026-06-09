<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChatbotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'domain' => ['required', 'string', 'max:255'],
            'welcome_message' => ['nullable', 'string'],
            'fallback_message' => ['nullable', 'string'],
            'tone' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string'],
            'company_context' => ['nullable'],
            'faqs' => ['sometimes', 'array'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'company_context' => $this->normalizeCompanyContext($this->input('company_context')),
            'faqs' => $this->normalizeFaqs($this->input('faqs', [])),
        ]);
    }

    protected function normalizeFaqs(mixed $faqs): array
    {
        return collect(is_array($faqs) ? $faqs : [])
            ->map(fn (mixed $faq) => [
                'question' => trim((string) data_get($faq, 'question', '')),
                'answer' => trim((string) data_get($faq, 'answer', '')),
            ])
            ->values()
            ->all();
    }

    protected function normalizeCompanyContext(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return '';
        }

        $decoded = json_decode($trimmed, true);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded)
            ? $decoded
            : $trimmed;
    }
}
