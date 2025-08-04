<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Cria a tabela pivot
        Schema::create('edital_question', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('questions')->onDelete('cascade');
            $table->foreignId('edital_id')->constrained('editais')->onDelete('cascade');
            $table->timestamps();
        });

        // 2. Copia os vínculos existentes
        $questions = DB::table('questions')->select('id', 'edital_id')->get();
        foreach ($questions as $question) {
            if ($question->edital_id) {
                DB::table('edital_question')->insert([
                    'question_id' => $question->id,
                    'edital_id' => $question->edital_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 3. (Opcional) Remover a coluna edital_id da tabela questions
        Schema::table('questions', function (Blueprint $table) {
            $table->dropForeign(['edital_id']);
            $table->dropColumn('edital_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. (Opcional) Adiciona a coluna edital_id de volta
        // Schema::table('questions', function (Blueprint $table) {
        //     $table->foreignId('edital_id')->nullable()->constrained('editais')->onDelete('cascade');
        // });

        // 2. Remove a tabela pivot
        Schema::dropIfExists('edital_question');
    }
}; 