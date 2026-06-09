<?php

namespace Database\Factories;

use App\Models\Chatbot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Chatbot>
 */
class ChatbotFactory extends Factory
{
    protected $model = Chatbot::class;

    public function definition(): array
    {
        $name = fake()->unique()->company().' Bot';

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'domain' => fake()->domainName(),
            'description' => fake()->sentence(),
            'is_active' => true,
            'welcome_message' => 'Hello, how can I help?',
            'fallback_message' => 'I do not have that answer yet.',
            'tone' => 'helpful',
            'model' => 'gpt-4.1-mini',
            'instructions' => 'Answer from the provided business context.',
            'company_context' => ['company' => fake()->company()],
            'widget_settings' => ['position' => 'bottom-right'],
            'last_trained_at' => now(),
        ];
    }
}
