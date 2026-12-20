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

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->makeTaxonomy('Assunto', 'Tópico');
        $this->makeTaxonomy('Assunto Importado', 'Tópico Importado');
    }

    private function makeTaxonomy(string $subjectName, string $topicName): Subject
    {
        $subject = Subject::create([
            'name' => $subjectName,
            'normalized_name' => TaxonomyNormalizer::key($subjectName),
        ]);

        $subject->topics()->create([
            'name' => $topicName,
            'normalized_name' => TaxonomyNormalizer::key($topicName),
        ]);

        return $subject;
    }

    private function makeUser(string $role = 'user'): User
    {
        return User::create([
            'name' => 'Usuário ' . $role,
            'email' => uniqid('admin_test_', true) . '@example.com',
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    private function makeEdital(string $title = 'Edital de Teste'): Edital
    {
        return Edital::create(['title' => $title, 'description' => 'Descrição do edital']);
    }

    private function makeQuestion(Edital $edital, string $label = 'Questão'): array
    {
        $question = Question::create([
            'question' => "{$label} de teste?",
            'answer' => "{$label} correta",
            'topic' => 'Tópico',
            'subject' => 'Assunto',
            'explanation' => "Explicação da {$label}.",
        ]);

        $correct = $question->options()->create(['text' => "{$label} correta", 'is_correct' => true]);
        $wrong = $question->options()->create(['text' => "{$label} incorreta", 'is_correct' => false]);
        $question->editais()->attach($edital->id);

        return [$question, $correct, $wrong];
    }

    private function importPayload(array $questions, array $editais = []): array
    {
        return [
            'version' => 1,
            'editais' => $editais,
            'questions' => $questions,
        ];
    }

    private function importQuestion(string $text = 'Nova questão de importação?', string $edital = 'Edital de Importação'): array
    {
        return [
            'question' => $text,
            'subject' => 'Assunto Importado',
            'topic' => 'Tópico Importado',
            'explanation' => 'Explicação importada.',
            'options' => [
                ['text' => 'Alternativa correta', 'is_correct' => true],
                ['text' => 'Alternativa incorreta', 'is_correct' => false],
            ],
            'editais' => [$edital],
        ];
    }

    public function test_admin_promote_command_promotes_an_existing_user(): void
    {
        $user = $this->makeUser();

        $this->artisan('admin:promote', ['email' => $user->email])->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'admin']);
        $this->artisan('admin:promote', ['email' => $user->email])->assertSuccessful();
        $this->artisan('admin:promote', ['email' => 'nao-existe@example.com'])->assertFailed();
    }

    public function test_admin_question_list_is_restricted_and_includes_secret_fields_for_staff(): void
    {
        $edital = $this->makeEdital();
        $this->makeQuestion($edital);
        $regular = $this->makeUser('user');
        $moderator = $this->makeUser('moderator');

        Sanctum::actingAs($regular);
        $this->getJson('/api/admin/questions')->assertForbidden();

        Sanctum::actingAs($moderator);
        $this->getJson('/api/admin/questions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.answer', 'Questão correta')
            ->assertJsonPath('data.0.options.0.is_correct', true)
            ->assertJsonPath('data.0.editais.0.id', $edital->id);
    }

    public function test_admin_can_create_and_update_a_question_with_preserved_option_ids(): void
    {
        $admin = $this->makeUser('admin');
        $edital = $this->makeEdital();
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/questions', [
            'question' => 'Questão criada pelo admin?',
            'subject' => 'Assunto',
            'topic' => 'Tópico',
            'explanation' => 'Explicação criada.',
            'options' => [
                ['text' => 'Correta original', 'is_correct' => true],
                ['text' => 'Errada original', 'is_correct' => false],
            ],
            'edital_ids' => [$edital->id],
        ])->assertCreated()
            ->assertJsonPath('answer', 'Correta original')
            ->assertJsonPath('options.0.text', 'Correta original');

        $questionId = $created->json('id');
        $correctId = $created->json('options.0.id');
        $wrongId = $created->json('options.1.id');

        $this->putJson("/api/questions/{$questionId}", [
            'question' => 'Questão atualizada?',
            'options' => [
                ['id' => $correctId, 'text' => 'Correta atualizada', 'is_correct' => true],
                ['text' => 'Nova errada', 'is_correct' => false],
            ],
            'edital_ids' => [$edital->id],
        ])->assertOk()
            ->assertJsonPath('answer', 'Correta atualizada')
            ->assertJsonCount(2, 'options');

        $this->assertDatabaseHas('options', [
            'id' => $correctId,
            'question_id' => $questionId,
            'text' => 'Correta atualizada',
            'is_correct' => true,
        ]);
        $this->assertDatabaseMissing('options', ['id' => $wrongId]);
    }

    public function test_question_requires_exactly_one_correct_option(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $edital = $this->makeEdital();

        $this->postJson('/api/questions', [
            'question' => 'Questão inválida?',
            'subject' => 'Assunto',
            'topic' => 'Tópico',
            'explanation' => 'Explicação.',
            'options' => [
                ['text' => 'Certa 1', 'is_correct' => true],
                ['text' => 'Certa 2', 'is_correct' => true],
            ],
            'edital_ids' => [$edital->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('options');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_moderator_can_edit_but_cannot_delete_or_import(): void
    {
        $moderator = $this->makeUser('moderator');
        $edital = $this->makeEdital();
        [$question] = $this->makeQuestion($edital);
        Sanctum::actingAs($moderator);

        $this->putJson("/api/questions/{$question->id}", [
            'question' => 'Editada pelo moderador?',
        ])->assertOk();

        $this->deleteJson("/api/questions/{$question->id}")->assertForbidden();
        $this->postJson('/api/admin/questions/import/preview', $this->importPayload([
            $this->importQuestion('Questão do moderador?', $edital->title),
        ]))->assertForbidden();
    }

    public function test_admin_can_bulk_add_replace_and_remove_editais(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $editalA = $this->makeEdital('Edital A');
        $editalB = $this->makeEdital('Edital B');
        $editalC = $this->makeEdital('Edital C');
        [$questionA] = $this->makeQuestion($editalA, 'Questão A');
        [$questionB] = $this->makeQuestion($editalA, 'Questão B');

        $this->postJson('/api/admin/questions/bulk', [
            'question_ids' => [$questionA->id, $questionB->id],
            'edital_action' => 'add',
            'edital_ids' => [$editalB->id],
        ])->assertOk()
            ->assertJsonPath('updated', 2)
            ->assertJsonPath('edital_action', 'add');

        $this->assertDatabaseHas('edital_question', ['question_id' => $questionA->id, 'edital_id' => $editalB->id]);
        $this->assertDatabaseHas('edital_question', ['question_id' => $questionB->id, 'edital_id' => $editalB->id]);
        $this->assertDatabaseCount('edital_question', 4);

        $this->postJson('/api/admin/questions/bulk', [
            'question_ids' => [$questionA->id],
            'edital_action' => 'replace',
            'edital_ids' => [$editalC->id],
        ])->assertOk()
            ->assertJsonPath('updated', 1);

        $this->assertDatabaseHas('edital_question', ['question_id' => $questionA->id, 'edital_id' => $editalC->id]);
        $this->assertDatabaseMissing('edital_question', ['question_id' => $questionA->id, 'edital_id' => $editalA->id]);
        $this->assertDatabaseMissing('edital_question', ['question_id' => $questionA->id, 'edital_id' => $editalB->id]);

        $this->postJson('/api/admin/questions/bulk', [
            'question_ids' => [$questionB->id],
            'edital_action' => 'remove',
            'edital_ids' => [$editalB->id],
        ])->assertOk()
            ->assertJsonPath('updated', 1);

        $this->assertDatabaseMissing('edital_question', ['question_id' => $questionB->id, 'edital_id' => $editalB->id]);
        $this->assertDatabaseHas('edital_question', ['question_id' => $questionB->id, 'edital_id' => $editalA->id]);

        $this->postJson('/api/admin/questions/bulk', [
            'question_ids' => [$questionB->id],
            'edital_action' => 'remove',
            'edital_ids' => [$editalA->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('edital_ids');

        $this->assertDatabaseHas('edital_question', ['question_id' => $questionB->id, 'edital_id' => $editalA->id]);
    }

    public function test_bulk_edit_can_target_filtered_questions_and_is_allowed_for_moderators(): void
    {
        $moderator = $this->makeUser('moderator');
        $editalA = $this->makeEdital('Edital A');
        $editalB = $this->makeEdital('Edital B');
        [$matching] = $this->makeQuestion($editalA, 'Correspondente');
        [$other] = $this->makeQuestion($editalA, 'Outra');
        $other->update(['subject' => 'Assunto Importado', 'topic' => 'Tópico Importado']);
        Sanctum::actingAs($moderator);

        $filters = ['subject' => 'Assunto Importado'];

        $this->postJson('/api/admin/questions/bulk', [
            'all_filtered' => true,
            'filters' => $filters,
            'edital_action' => 'add',
            'edital_ids' => [$editalB->id],
        ])->assertOk()
            ->assertJsonPath('updated', 1);

        $this->assertDatabaseHas('edital_question', ['question_id' => $other->id, 'edital_id' => $editalB->id]);
        $this->assertDatabaseMissing('edital_question', ['question_id' => $matching->id, 'edital_id' => $editalB->id]);

        Sanctum::actingAs($this->makeUser('user'));

        $this->postJson('/api/admin/questions/bulk', [
            'question_ids' => [$other->id],
            'edital_action' => 'replace',
            'edital_ids' => [$editalA->id],
        ])->assertForbidden();

        $this->assertDatabaseHas('edital_question', ['question_id' => $other->id, 'edital_id' => $editalB->id]);
    }

    public function test_admin_can_manage_editais_with_description_and_question_count(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/editais', [
            'title' => 'Edital Administrativo',
            'description' => 'Descrição administrativa.',
        ])->assertCreated()
            ->assertJsonPath('title', 'Edital Administrativo')
            ->assertJsonPath('description', 'Descrição administrativa.');

        $id = $created->json('id');

        $this->putJson("/api/editais/{$id}", [
            'title' => 'Edital Administrativo Atualizado',
            'description' => 'Descrição atualizada.',
        ])->assertOk()
            ->assertJsonPath('description', 'Descrição atualizada.');

        $this->getJson('/api/editais')
            ->assertOk()
            ->assertJsonFragment(['id' => $id, 'questions_count' => 0]);
    }

    public function test_import_preview_validates_without_writing_and_import_creates_data(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $payload = $this->importPayload(
            [$this->importQuestion()],
            [['title' => 'Edital de Importação', 'description' => 'Criado pela importação.']]
        );

        $this->postJson('/api/admin/questions/import/preview', $payload)
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('summary.questions_to_import', 1)
            ->assertJsonPath('summary.editais_to_create', 1);

        $this->assertDatabaseMissing('editais', ['title' => 'Edital de Importação']);
        $this->assertDatabaseCount('questions', 0);

        $this->postJson('/api/admin/questions/import', $payload)
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('summary.questions_imported', 1)
            ->assertJsonPath('summary.editais_created', 1);

        $edital = Edital::where('title', 'Edital de Importação')->firstOrFail();
        $question = Question::where('question', 'Nova questão de importação?')->firstOrFail();

        $this->assertDatabaseHas('edital_question', [
            'edital_id' => $edital->id,
            'question_id' => $question->id,
        ]);
        $this->assertSame('Alternativa correta', $question->answer);
        $this->assertCount(2, $question->options);
        $this->assertNotNull($question->options->firstWhere('is_correct', true));
    }

    public function test_import_rejects_undeclared_edital_and_duplicate_statements_in_file(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/admin/questions/import', $this->importPayload([
            $this->importQuestion('Questão com edital não declarado?', 'Edital Inexistente'),
        ]))->assertUnprocessable()
            ->assertJsonPath('valid', false)
            ->assertJsonPath('summary.questions_to_import', 0);

        $payload = $this->importPayload(
            [
                $this->importQuestion('Questão repetida?'),
                $this->importQuestion('Questão repetida?'),
            ],
            [['title' => 'Edital de Importação']]
        );

        $this->postJson('/api/admin/questions/import', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('valid', false);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_import_skips_existing_duplicates_and_limits_batches_to_fifty_questions(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $edital = $this->makeEdital();
        $this->makeQuestion($edital, 'Já existente');

        $this->postJson('/api/admin/questions/import/preview', $this->importPayload(
            [$this->importQuestion('Já existente de teste?', $edital->title)],
        ))->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('summary.questions_to_import', 0)
            ->assertJsonPath('summary.questions_skipped', 1);

        $questions = [];
        for ($index = 0; $index < 51; $index++) {
            $questions[] = $this->importQuestion("Questão em lote {$index}?", $edital->title);
        }

        $this->postJson('/api/admin/questions/import/preview', $this->importPayload($questions))
            ->assertUnprocessable()
            ->assertJsonPath('valid', false);
    }
}
