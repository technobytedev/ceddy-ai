<?php

namespace App\Support\Runtime;

use App\Models\Chatbot;

class DomainValidator
{
    public function matches(Chatbot $chatbot, string $originHost): bool
    {
        return $this->normalize($chatbot->domain) === $this->normalize($originHost);
    }

    private function normalize(string $value): string
    {
        $trimmed = trim(strtolower($value));

        $host = parse_url($trimmed, PHP_URL_HOST);

        return $host !== null ? $host : $trimmed;
    }
}
