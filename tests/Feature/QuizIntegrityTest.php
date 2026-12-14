<?php

namespace Tests\Feature;

use App\Models\Edital;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuizIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Usuário de Teste',
            'email' => uniqid('quiz_', true).'@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        Sanctum::actingAs($this->user);
    }

    private function createQuestion(string $subject = 'SAÚDE', string $label = 'Questão'): array
    {
        $edital = Edital::firstOrCreate(['title' => 'Edital de Teste']);

        $question = Question::create([
            'question' => "{$label} de teste?",
            'answer' => "{$label} correta",
            'topic' => 'Tópico',
            'subject' => $subject,
            'explanation' => "Explicação da {$label}.",
        ]);

        $correct = $question->options()->create(['text' => "{$label} correta", 'is_correct' => true]);
        $wrong = $question->options()->create(['text' => "{$label} incorreta", 'is_correct' => false]);

        $question->editais()->attach($edital->id);

        return [$question, $correct, $wrong, $edital];
    }

    public function test_server_selects_quiz_questions_without_exposing_the_answer_key(): void
    {
        [$question, $correct, $wrong, $edital] = $this->createQuestion();

        $response = $this->postJson('/api/quizzes/start', [
            'editalId' => $edital->id,
            'subjects' => ['SAÚDE'],
            'questionCount' => 10,
        ]);

        $response->assertOk()
            ->assertJsonCount(1, 'questions')
            ->assertJsonPath('questions.0.id', $question->id);

        $selected = $response->json('questions.0');

        $this->assertArrayNotHasKey('answer', $selected);
        $this->assertArrayNotHasKey('explanation', $selected);
        $this->assertCount(2, $selected['options']);
        $this->assertArrayNotHasKey('is_correct', $selected['options'][0]);
        $this->assertContains($correct->id, array_column($selected['options'], 'id'));
        $this->assertContains($wrong->id, array_column($selected['options'], 'id'));
    }

    public function test_check_endpoint_returns_feedback_for_the_selected_option(): void
    {
        [$question, $correct, $wrong] = $this->createQuestion();

        $this->postJson("/api/questions/{$question->id}/check", [
            'optionId' => $correct->id,
        ])->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('correctOptionId', $correct->id)
            ->assertJsonPath('correctAnswer', 'Questão correta')
            ->assertJsonPath('explanation', 'Explicação da Questão.');

        $this->postJson("/api/questions/{$question->id}/check", [
            'optionId' => $wrong->id,
        ])->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('correctOptionId', $correct->id);
    }

    public function test_start_returns_an_empty_list_when_filters_have_no_questions(): void
    {
        $this->createQuestion('SAÚDE');

        $this->postJson('/api/quizzes/start', [
            'subjects' => ['MATEMÁTICA'],
            'questionCount' => 10,
        ])->assertOk()
            ->assertJsonCount(0, 'questions');
    }

    public function test_quiz_score_and_stats_are_calculated_from_option_ids_on_the_server(): void
    {
        [$questionOne, $correctOne] = $this->createQuestion('SAÚDE', 'Primeira');
        [$questionTwo, , $wrongTwo] = $this->createQuestion('SAÚDE', 'Segunda');

        $response = $this->postJson('/api/quizzes', [
            'id' => 'quiz_integrity_1',
            'date' => now()->toIso8601String(),
            'questionIds' => [$questionOne->id, $questionTwo->id],
            'answers' => [$correctOne->id, $wrongTwo->id],
            'timeSpent' => 1234,
        ]);

        $response->assertCreated()
            ->assertJsonPath('score', 1)
            ->assertJsonPath('totalQuestions', 2)
            ->assertJsonPath('answers.0', 'Primeira correta')
            ->assertJsonPath('answers.1', 'Segunda incorreta');

        $this->assertDatabaseHas('quizzes', [
            'user_id' => $this->user->id,
            'client_id' => 'quiz_integrity_1',
            'score' => 1,
            'total_questions' => 2,
        ]);

        $stats = $this->getJson('/api/stats')->assertOk()->json();

        $this->assertSame(1, $stats['totalQuizzes']);
        $this->assertSame(2, $stats['totalQuestions']);
        $this->assertSame(1, $stats['totalCorrect']);
        $this->assertSame(50, $stats['averageScore']);
        $this->assertSame(1, $stats['subjectsProgress']['SAÚDE']['correctAnswers']);
        $this->assertSame(2, $stats['subjectsProgress']['SAÚDE']['totalQuestions']);
    }

    public function test_quiz_store_rejects_an_option_that_does_not_belong_to_the_question(): void
    {
        [$questionOne] = $this->createQuestion('SAÚDE', 'Primeira');
        [$questionTwo, $correctTwo] = $this->createQuestion('SAÚDE', 'Segunda');

        $this->postJson('/api/quizzes', [
            'id' => 'quiz_integrity_invalid',
            'date' => now()->toIso8601String(),
            'questionIds' => [$questionOne->id, $questionTwo->id],
            'answers' => [$correctTwo->id, null],
            'timeSpent' => 10,
        ])->assertStatus(422);

        $this->assertDatabaseCount('quizzes', 0);
    }

    public function test_legacy_quizzes_with_answer_text_remain_compatible(): void
    {
        $this->user->quizzes()->create([
            'client_id' => 'legacy_quiz_1',
            'completed_at' => now(),
            'questions' => [[
                'id' => 1,
                'question' => 'Questão antiga?',
                'answer' => 'Alternativa certa',
                'topic' => 'Tópico',
                'subject' => 'SAÚDE',
                'explanation' => 'Explicação antiga.',
                'options' => [
                    ['id' => 10, 'text' => 'Alternativa certa', 'is_correct' => true],
                    ['id' => 11, 'text' => 'Alternativa errada', 'is_correct' => false],
                ],
            ]],
            'answers' => ['0' => 'Alternativa certa'],
            'subjects' => ['SAÚDE'],
            'score' => 1,
            'total_questions' => 1,
            'time_spent' => 100,
        ]);

        $quizzes = $this->getJson('/api/quizzes')->assertOk()->json();
        $stats = $this->getJson('/api/stats')->assertOk()->json();

        $this->assertSame('Alternativa certa', $quizzes['data'][0]['answers']['0']);
        $this->assertSame(10, $quizzes['data'][0]['answerOptionIds']['0']);
        $this->assertSame(1, $stats['totalCorrect']);
        $this->assertSame(1, $stats['subjectsProgress']['SAÚDE']['correctAnswers']);
    }

    public function test_public_question_listing_is_paginated_and_does_not_expose_answers(): void
    {
        $this->createQuestion('SAÚDE', 'Primeira');
        $this->createQuestion('SAÚDE', 'Segunda');
        $this->createQuestion('SAÚDE', 'Terceira');

        $response = $this->getJson('/api/questions?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 3);

        $first = $response->json('data.0');

        $this->assertArrayNotHasKey('answer', $first);
        $this->assertArrayNotHasKey('explanation', $first);
        $this->assertArrayNotHasKey('is_correct', $first['options'][0]);
    }

    public function test_regular_user_cannot_manage_questions_or_editais(): void
    {
        $this->postJson('/api/questions', [])->assertForbidden();
        $this->postJson('/api/editais', ['title' => 'Edital indevido'])->assertForbidden();
    }

    public function test_user_cannot_see_or_delete_another_users_quiz(): void
    {
        $otherUser = User::create([
            'name' => 'Outro Usuário',
            'email' => uniqid('other_', true).'@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $otherUser->quizzes()->create([
            'client_id' => 'other_user_quiz',
            'completed_at' => now(),
            'questions' => [],
            'answers' => [],
            'subjects' => [],
            'score' => 0,
            'total_questions' => 0,
            'time_spent' => 0,
        ]);

        $this->getJson('/api/quizzes')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->deleteJson('/api/quizzes/other_user_quiz')->assertNotFound();
        $this->assertDatabaseHas('quizzes', ['client_id' => 'other_user_quiz']);
    }
}
