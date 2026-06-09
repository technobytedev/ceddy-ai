<?php

namespace Tests\Unit\Runtime;

use App\Models\Chatbot;
use App\Models\User;
use App\Support\Runtime\DomainValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainValidatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_matches_the_exact_host_case_insensitively(): void
    {
        $chatbot = Chatbot::factory()->for(User::factory())->create([
            'domain' => 'support.example.com',
        ]);

        $validator = new DomainValidator();

        $this->assertTrue($validator->matches($chatbot, 'SUPPORT.EXAMPLE.COM'));
        $this->assertTrue($validator->matches($chatbot, 'https://support.example.com/widget'));
        $this->assertFalse($validator->matches($chatbot, 'www.example.com'));
        $this->assertFalse($validator->matches($chatbot, 'sales.example.com'));
    }
}
