<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('client_id', 100);
            $table->timestamp('completed_at');
            $table->json('questions');
            $table->json('answers');
            $table->json('subjects');
            $table->unsignedInteger('score');
            $table->unsignedInteger('total_questions');
            $table->unsignedBigInteger('time_spent')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'client_id']);
            $table->index(['user_id', 'completed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quizzes');
    }
};
