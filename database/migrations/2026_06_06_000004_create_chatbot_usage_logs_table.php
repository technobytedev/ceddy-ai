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
        Schema::create('chatbot_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('chatbot_id')->constrained()->cascadeOnDelete();
            $table->date('event_date');
            $table->unsignedInteger('conversations_count')->default(0);
            $table->unsignedInteger('messages_count')->default(0);
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->decimal('estimated_cost', 10, 4)->nullable();
            $table->timestamps();

            $table->unique(['chatbot_id', 'event_date']);
            $table->index(['user_id', 'event_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chatbot_usage_logs');
    }
};
