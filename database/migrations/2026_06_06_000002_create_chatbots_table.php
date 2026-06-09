<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chatbots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('domain');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('welcome_message')->nullable();
            $table->text('fallback_message')->nullable();
            $table->string('tone')->nullable();
            $table->string('model')->nullable();
            $table->text('instructions')->nullable();
            $table->json('company_context')->nullable();
            $table->json('widget_settings')->nullable();
            $table->string('embed_token')->unique();
            $table->timestamp('last_trained_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'slug']);
            $table->index(['user_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chatbots');
    }
};
