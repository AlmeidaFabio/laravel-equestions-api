<?php

namespace App\Http\Controllers;

use App\Models\Edital;
use App\Models\Question;
use App\Models\Subject;
use App\Support\TaxonomyNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AdminQuestionImportController extends Controller
{
    private const MAX_QUESTIONS = 50;

    public function preview(Request $request)
    {
        return $this->handle($request, false);
    }

    public function import(Request $request)
    {
        return $this->handle($request, true);
    }

    private function handle(Request $request, bool $execute)
    {
        $validator = Validator::make($request->all(), [
            'version' => ['required', 'integer', 'in:1'],
            'editais' => ['sometimes', 'array', 'max:50'],
            'editais.*.title' => ['required', 'string', 'max:255'],
            'editais.*.description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'questions' => ['required', 'array', 'min:1', 'max:' . self::MAX_QUESTIONS],
            'questions.*.question' => ['required', 'string'],
            'questions.*.subject' => ['required', 'string', 'max:255'],
            'questions.*.topic' => ['required', 'string', 'max:255'],
            'questions.*.explanation' => ['required', 'string'],
            'questions.*.answer' => ['sometimes', 'nullable', 'string'],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:10'],
            'questions.*.options.*.text' => ['required', 'string'],
            'questions.*.options.*.is_correct' => ['required', 'boolean'],
            'questions.*.editais' => ['required', 'array', 'min:1'],
            'questions.*.editais.*' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'valid' => false,
                'message' => 'O arquivo de importação contém erros de formato.',
                'errors' => $this->flattenValidationErrors($validator->errors()->toArray()),
                'skipped' => [],
                'editais_to_create' => [],
                'summary' => [
                    'questions_in_file' => is_array($request->input('questions')) ? count($request->input('questions')) : 0,
                    'questions_to_import' => 0,
                    'questions_skipped' => 0,
                    'editais_to_create' => 0,
                ],
            ], 422);
        }

        $data = $validator->validated();
        $analysis = $this->analyze($data);

        if (! $analysis['valid']) {
            return response()->json($this->responsePayload($analysis, 'O arquivo contém erros. Nenhuma questão foi importada.'), 422);
        }

        if (! $execute) {
            return response()->json($this->responsePayload($analysis, 'Arquivo válido. Confira o resumo antes de importar.'));
        }

        $result = DB::transaction(function () use ($data, $analysis) {
            $editalIdsByKey = Edital::all()
                ->mapWithKeys(fn (Edital $edital) => [$this->normalizeKey($edital->title) => $edital->id])
                ->all();

            foreach ($analysis['new_editais'] as $key => $editalData) {
                $edital = Edital::create([
                    'title' => trim((string) $editalData['title']),
                    'description' => isset($editalData['description'])
                        ? trim((string) $editalData['description'])
                        : null,
                ]);
                $editalIdsByKey[$key] = $edital->id;
            }

            $skipped = array_fill_keys(array_column($analysis['skipped'], 'index'), true);
            $imported = 0;

            foreach ($data['questions'] as $index => $questionData) {
                if (isset($skipped[$index])) {
                    continue;
                }

                $options = array_map(fn (array $option) => [
                    'text' => trim((string) $option['text']),
                    'is_correct' => (bool) $option['is_correct'],
                ], $questionData['options']);

                $correct = collect($options)->firstWhere('is_correct', true);
                $taxonomy = $analysis['question_taxonomy'][$index];

                $question = Question::create([
                    'question' => trim((string) $questionData['question']),
                    'answer' => $correct['text'],
                    'subject' => $taxonomy['subject'],
                    'topic' => $taxonomy['topic'],
                    'explanation' => trim((string) $questionData['explanation']),
                ]);

                $editalIds = array_map(
                    fn (string $title) => $editalIdsByKey[$this->normalizeKey($title)],
                    $questionData['editais']
                );
                $question->editais()->sync($editalIds);

                foreach ($options as $option) {
                    $question->options()->create($option);
                }

                $imported++;
            }

            return [
                'questions_imported' => $imported,
                'editais_created' => count($analysis['new_editais']),
            ];
        });

        $summary = array_merge($analysis['summary'], $result);

        return response()->json([
            'valid' => true,
            'message' => 'Importação concluída.',
            'summary' => $summary,
            'errors' => [],
            'skipped' => $analysis['skipped'],
            'editais_to_create' => array_values($analysis['new_editais']),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function analyze(array $data): array
    {
        $errors = [];
        $skipped = [];
        $questions = $data['questions'];
        $existingEditais = Edital::all();
        $existingEditaisByKey = $existingEditais
            ->mapWithKeys(fn (Edital $edital) => [$this->normalizeKey($edital->title) => $edital])
            ->all();

        $newEditais = [];
        $declaredEditais = [];

        foreach ($data['editais'] ?? [] as $index => $editalData) {
            $title = trim((string) $editalData['title']);

            if ($title === '') {
                $errors[] = [
                    'index' => $index,
                    'field' => "editais.{$index}.title",
                    'message' => 'Informe o título do edital.',
                ];
                continue;
            }

            $key = $this->normalizeKey($title);

            if (isset($declaredEditais[$key])) {
                $errors[] = [
                    'index' => $index,
                    'field' => "editais.{$index}.title",
                    'message' => "O edital \"{$title}\" foi declarado mais de uma vez.",
                ];
                continue;
            }

            $declaredEditais[$key] = true;

            if (! isset($existingEditaisByKey[$key])) {
                $newEditais[$key] = [
                    'title' => $title,
                    'description' => isset($editalData['description']) ? trim((string) $editalData['description']) : null,
                ];
            }
        }

        $existingQuestionKeys = Question::query()
            ->pluck('question')
            ->mapWithKeys(fn (string $text) => [$this->normalizeKey($text) => true])
            ->all();

        $fileQuestionKeys = [];
        $questionErrorIndexes = [];
        $questionTaxonomy = [];
        $subjectsByKey = Subject::with('topics')
            ->get()
            ->keyBy('normalized_name')
            ->all();

        foreach ($questions as $index => $questionData) {
            $questionText = trim((string) $questionData['question']);
            $key = $this->normalizeKey($questionText);
            $hasError = false;

            if ($questionText === '') {
                $errors[] = [
                    'index' => $index,
                    'field' => "questions.{$index}.question",
                    'message' => 'Informe o enunciado da questão.',
                ];
                $hasError = true;
            } elseif (isset($fileQuestionKeys[$key])) {
                $errors[] = [
                    'index' => $index,
                    'field' => "questions.{$index}.question",
                    'message' => 'Este enunciado aparece mais de uma vez no arquivo.',
                ];
                $hasError = true;
            } else {
                $fileQuestionKeys[$key] = true;
            }

            $correctCount = count(array_filter(
                $questionData['options'],
                fn (array $option) => (bool) $option['is_correct']
            ));

            if ($correctCount !== 1) {
                $errors[] = [
                    'index' => $index,
                    'field' => "questions.{$index}.options",
                    'message' => 'Informe exatamente uma alternativa correta.',
                ];
                $hasError = true;
            }

            foreach ($questionData['options'] as $optionIndex => $option) {
                if (trim((string) $option['text']) === '') {
                    $errors[] = [
                        'index' => $index,
                        'field' => "questions.{$index}.options.{$optionIndex}.text",
                        'message' => 'O texto da alternativa não pode ficar vazio.',
                    ];
                    $hasError = true;
                }
            }

            foreach ($questionData['editais'] as $editalIndex => $editalTitle) {
                $editalKey = $this->normalizeKey((string) $editalTitle);

                if (
                    ! isset($existingEditaisByKey[$editalKey])
                    && ! isset($declaredEditais[$editalKey])
                ) {
                    $errors[] = [
                        'index' => $index,
                        'field' => "questions.{$index}.editais.{$editalIndex}",
                        'message' => "O edital \"{$editalTitle}\" não existe e não foi declarado na seção \"editais\" do arquivo.",
                    ];
                    $hasError = true;
                }
            }

            if ($hasError) {
                $questionErrorIndexes[$index] = true;
                continue;
            }

            if (isset($existingQuestionKeys[$key])) {
                $skipped[] = [
                    'index' => $index,
                    'question' => $questionText,
                    'reason' => 'Já existe uma questão com este enunciado.',
                ];
                continue;
            }

            $subject = $subjectsByKey[TaxonomyNormalizer::key((string) $questionData['subject'])] ?? null;

            if (! $subject) {
                $errors[] = [
                    'index' => $index,
                    'field' => "questions.{$index}.subject",
                    'message' => "O assunto \"{$questionData['subject']}\" não está cadastrado. Cadastre-o na área de assuntos antes de importar.",
                ];
                $questionErrorIndexes[$index] = true;
                continue;
            }

            $topic = $subject->topics->firstWhere(
                'normalized_name',
                TaxonomyNormalizer::key((string) $questionData['topic'])
            );

            if (! $topic) {
                $errors[] = [
                    'index' => $index,
                    'field' => "questions.{$index}.topic",
                    'message' => "O tópico \"{$questionData['topic']}\" não está cadastrado no assunto \"{$subject->name}\".",
                ];
                $questionErrorIndexes[$index] = true;
                continue;
            }

            $questionTaxonomy[$index] = [
                'subject' => $subject->name,
                'topic' => $topic->name,
            ];
        }

        $questionsToImport = count($questions) - count($skipped) - count($questionErrorIndexes);

        return [
            'valid' => count($errors) === 0,
            'errors' => $errors,
            'skipped' => $skipped,
            'new_editais' => $newEditais,
            'question_taxonomy' => $questionTaxonomy,
            'summary' => [
                'questions_in_file' => count($questions),
                'questions_to_import' => max(0, $questionsToImport),
                'questions_skipped' => count($skipped),
                'editais_to_create' => count($newEditais),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $analysis
     * @return array<string, mixed>
     */
    private function responsePayload(array $analysis, string $message): array
    {
        return [
            'valid' => $analysis['valid'],
            'message' => $message,
            'summary' => $analysis['summary'],
            'errors' => $analysis['errors'],
            'skipped' => $analysis['skipped'],
            'editais_to_create' => array_values($analysis['new_editais']),
        ];
    }

    /**
     * @param array<string, array<int, string>> $errors
     * @return array<int, array{index: int|null, field: string, message: string}>
     */
    private function flattenValidationErrors(array $errors): array
    {
        $flattened = [];

        foreach ($errors as $field => $messages) {
            $index = null;

            if (preg_match('/^questions\.(\d+)/', $field, $matches)) {
                $index = (int) $matches[1];
            } elseif (preg_match('/^editais\.(\d+)/', $field, $matches)) {
                $index = (int) $matches[1];
            }

            foreach ($messages as $message) {
                $flattened[] = [
                    'index' => $index,
                    'field' => $field,
                    'message' => $message,
                ];
            }
        }

        return $flattened;
    }

    private function normalizeKey(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return mb_strtolower($value);
    }
}
