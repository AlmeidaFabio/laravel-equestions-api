<?php

namespace Tests\Feature;

use App\Models\Edital;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Support\TaxonomyNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTaxonomyTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin Taxonomy',
            'email' => uniqid('taxonomy_admin_', true) . '@example.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);
    }

    private function makeSubject(string $name): Subject
    {
        return Subject::create([
            'name' => $name,
            'normalized_name' => TaxonomyNormalizer::key($name),
        ]);
    }

    private function makeQuestion(Subject $subject, string $topicName = 'Tópico'): Question
    {
        $subject->topics()->create([
            'name' => $topicName,
            'normalized_name' => TaxonomyNormalizer::key($topicName),
        ]);

        return Question::create([
            'question' => 'Questão de teste de taxonomia?',
            'answer' => 'Certa',
            'topic' => $topicName,
            'subject' => $subject->name,
            'explanation' => 'Explicação.',
        ]);
    }

    public function test_admin_can_create_subjects_and_topics_without_spelling_variants(): void
    {
        Sanctum::actingAs($this->makeAdmin());

        $subject = $this->postJson('/api/admin/subjects', ['name' => 'Saúde Pública'])
            ->assertCreated()
            ->assertJsonPath('subject.name', 'Saúde Pública');
        $subjectId = $subject->json('subject.id');

        $this->postJson('/api/admin/subjects', ['name' => 'saude publica'])->assertUnprocessable();
        $this->assertDatabaseCount('subjects', 1);

        $topic = $this->postJson("/api/admin/subjects/{$subjectId}/topics", ['name' => 'Vigilância Sanitária'])
            ->assertCreated()
            ->assertJsonPath('topic.name', 'Vigilância Sanitária');
        $topicId = $topic->json('topic.id');

        $this->postJson("/api/admin/subjects/{$subjectId}/topics", ['name' => 'VIGILANCIA SANITARIA'])
            ->assertUnprocessable();
        $this->assertDatabaseCount('topics', 1);

        $this->getJson('/api/admin/taxonomy')
            ->assertOk()
            ->assertJsonPath('subjects.0.name', 'Saúde Pública')
            ->assertJsonPath('subjects.0.topics.0.id', $topicId)
            ->assertJsonPath('subjects.0.topics.0.name', 'Vigilância Sanitária');
    }

    public function test_renaming_taxonomy_updates_existing_questions(): void
    {
        Sanctum::actingAs($this->makeAdmin());
        $subject = $this->makeSubject('Saúde');
        $question = $this->makeQuestion($subject, 'Tópico Antigo');
        $topic = $subject->topics()->first();

        $this->putJson("/api/admin/subjects/{$subject->id}", ['name' => 'Saúde Pública'])
            ->assertOk()
            ->assertJsonPath('subject.name', 'Saúde Pública');
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'subject' => 'Saúde Pública']);

        $this->putJson("/api/admin/topics/{$topic->id}", ['name' => 'Tópico Atualizado'])
            ->assertOk()
            ->assertJsonPath('topic.name', 'Tópico Atualizado');
        $this->assertDatabaseHas('questions', ['id' => $question->id, 'topic' => 'Tópico Atualizado']);
    }

    public function test_taxonomy_deletion_is_blocked_while_questions_use_it(): void
    {
        Sanctum::actingAs($this->makeAdmin());
        $subject = $this->makeSubject('Assunto com Questão');
        $question = $this->makeQuestion($subject);
        $topic = $subject->topics()->first();

        $this->deleteJson("/api/admin/subjects/{$subject->id}")->assertUnprocessable();
        $this->deleteJson("/api/admin/topics/{$topic->id}")->assertUnprocessable();

        $question->delete();

        $this->deleteJson("/api/admin/topics/{$topic->id}")->assertNoContent();
        $this->deleteJson("/api/admin/subjects/{$subject->id}")->assertNoContent();
    }

    public function test_question_writes_require_the_subject_and_topic_catalog(): void
    {
        Sanctum::actingAs($this->makeAdmin());
        $subject = $this->makeSubject('Saúde');
        $topic = $subject->topics()->create([
            'name' => 'Tópico',
            'normalized_name' => TaxonomyNormalizer::key('Tópico'),
        ]);
        $edital = Edital::create(['title' => 'Edital de Taxonomia']);

        $payload = [
            'question' => 'Questão com grafia variante?',
            'subject' => 'saude',
            'topic' => 'topico',
            'explanation' => 'Explicação.',
            'options' => [
                ['text' => 'Certa', 'is_correct' => true],
                ['text' => 'Errada', 'is_correct' => false],
            ],
            'edital_ids' => [$edital->id],
        ];

        $this->postJson('/api/questions', $payload)
            ->assertCreated()
            ->assertJsonPath('subject', 'Saúde')
            ->assertJsonPath('topic', 'Tópico');

        $payload['question'] = 'Questão com assunto desconhecido?';
        $payload['subject'] = 'Assunto Inexistente';
        $this->postJson('/api/questions', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('subject');

        $this->assertDatabaseHas('topics', ['id' => $topic->id, 'name' => 'Tópico']);
    }

    public function test_import_auto_creates_missing_subjects_and_topics(): void
    {
        Sanctum::actingAs($this->makeAdmin());
        $edital = Edital::create(['title' => 'Edital de Importação']);

        $makeQuestion = fn (string $question, string $subject, string $topic) => [
            'question' => $question,
            'subject' => $subject,
            'topic' => $topic,
            'explanation' => 'Explicação.',
            'options' => [
                ['text' => 'Certa', 'is_correct' => true],
                ['text' => 'Errada', 'is_correct' => false],
            ],
            'editais' => [$edital->title],
        ];

        $payload = [
            'version' => 1,
            'questions' => [
                $makeQuestion('Primeira questão com assunto novo?', 'CONHECIMENTOS BANCÁRIOS', 'Sistema Financeiro Nacional'),
                $makeQuestion('Segunda questão com variante de grafia?', 'Conhecimentos Bancarios', 'SISTEMA FINANCEIRO NACIONAL'),
                $makeQuestion('Terceira questão com outro tópico?', 'CONHECIMENTOS BANCÁRIOS', 'Crédito e financiamento'),
            ],
        ];

        $this->postJson('/api/admin/questions/import/preview', $payload)
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('summary.questions_to_import', 3)
            ->assertJsonPath('summary.subjects_to_create', 1)
            ->assertJsonPath('summary.topics_to_create', 2)
            ->assertJsonPath('subjects_to_create.0.name', 'CONHECIMENTOS BANCÁRIOS');

        $this->assertDatabaseCount('subjects', 0);
        $this->assertDatabaseCount('topics', 0);
        $this->assertDatabaseCount('questions', 0);

        $this->postJson('/api/admin/questions/import', $payload)
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('summary.questions_imported', 3)
            ->assertJsonPath('summary.subjects_created', 1)
            ->assertJsonPath('summary.topics_created', 2);

        $this->assertDatabaseCount('subjects', 1);
        $this->assertDatabaseCount('topics', 2);
        $this->assertDatabaseHas('subjects', [
            'name' => 'CONHECIMENTOS BANCÁRIOS',
            'normalized_name' => 'conhecimentos bancarios',
        ]);
        $this->assertDatabaseHas('questions', [
            'question' => 'Primeira questão com assunto novo?',
            'subject' => 'CONHECIMENTOS BANCÁRIOS',
            'topic' => 'Sistema Financeiro Nacional',
        ]);
        $this->assertDatabaseHas('questions', [
            'question' => 'Terceira questão com outro tópico?',
            'subject' => 'CONHECIMENTOS BANCÁRIOS',
            'topic' => 'Crédito e financiamento',
        ]);
    }
}
