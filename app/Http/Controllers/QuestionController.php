<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Support\TaxonomyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Question::with('options');

        if ($request->has('subject')) {
            $query->where('subject', 'like', '%' . $request->subject . '%');
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $questions = $query->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->through(fn (Question $question) => $question->toPublicArray());

        return response()->json($questions);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $this->validateQuestionData($request, true);
        $options = $this->normalizeOptions($validated['options']);
        $this->assertExactlyOneCorrectOption($options);
        [$validated['subject'], $validated['topic']] = TaxonomyResolver::resolve(
            $validated['subject'],
            $validated['topic']
        );

        $question = DB::transaction(function () use ($validated, $options) {
            $questionData = $this->questionFields($validated);
            $questionData['answer'] = $this->correctAnswerText($options);

            $question = Question::create($questionData);
            $question->editais()->sync($validated['edital_ids']);

            foreach ($options as $option) {
                $question->options()->create([
                    'text' => $option['text'],
                    'is_correct' => $option['is_correct'],
                ]);
            }

            return $question;
        });

        return response()->json($question->load('options', 'editais'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Question $question)
    {
        return response()->json($question->load('options'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Question $question)
    {
        $validated = $this->validateQuestionData($request, false);
        $options = isset($validated['options'])
            ? $this->normalizeOptions($validated['options'])
            : null;

        if ($options !== null) {
            $this->assertExactlyOneCorrectOption($options);
        }

        if (array_key_exists('subject', $validated) || array_key_exists('topic', $validated)) {
            [$validated['subject'], $validated['topic']] = TaxonomyResolver::resolve(
                $validated['subject'] ?? $question->subject,
                $validated['topic'] ?? $question->topic
            );
        }

        DB::transaction(function () use ($question, $validated, $options) {
            $questionData = $this->questionFields($validated);

            if ($options !== null) {
                $questionData['answer'] = $this->correctAnswerText($options);
            }

            $question->update($questionData);

            if (isset($validated['edital_ids'])) {
                $question->editais()->sync($validated['edital_ids']);
            }

            if ($options !== null) {
                $this->syncOptions($question, $options);
            }
        });

        return response()->json($question->refresh()->load('options', 'editais'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuestionData(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'question' => [$required, 'string'],
            'answer' => ['sometimes', 'nullable', 'string'],
            'topic' => [$required, 'string', 'max:255'],
            'subject' => [$required, 'string', 'max:255'],
            'explanation' => [$required, 'string'],
            'options' => [$required, 'array', 'min:2', 'max:10'],
            'options.*.id' => ['sometimes', 'nullable', 'integer'],
            'options.*.text' => ['required', 'string'],
            'options.*.is_correct' => ['required', 'boolean'],
            'edital_ids' => [$required, 'array', 'min:1'],
            'edital_ids.*' => ['integer', 'exists:editais,id'],
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $options
     * @return array<int, array{id?: int|null, text: string, is_correct: bool}>
     */
    private function normalizeOptions(array $options): array
    {
        return array_map(function (array $option) {
            $normalized = [
                'text' => trim((string) $option['text']),
                'is_correct' => (bool) $option['is_correct'],
            ];

            if (isset($option['id'])) {
                $normalized['id'] = (int) $option['id'];
            }

            return $normalized;
        }, $options);
    }

    /**
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     */
    private function questionFields(array $validated): array
    {
        $fields = $validated;
        unset($fields['options'], $fields['edital_ids'], $fields['answer']);

        foreach (['question', 'topic', 'subject', 'explanation'] as $field) {
            if (isset($fields[$field])) {
                $fields[$field] = trim((string) $fields[$field]);
            }
        }

        return $fields;
    }

    /**
     * @param array<int, array{id?: int|null, text: string, is_correct: bool}> $options
     */
    private function assertExactlyOneCorrectOption(array $options): void
    {
        $correctCount = count(array_filter($options, fn (array $option) => $option['is_correct']));

        if ($correctCount !== 1) {
            throw ValidationException::withMessages([
                'options' => ['Informe exatamente uma alternativa correta.'],
            ]);
        }
    }

    /**
     * @param array<int, array{id?: int|null, text: string, is_correct: bool}> $options
     */
    private function correctAnswerText(array $options): string
    {
        foreach ($options as $option) {
            if ($option['is_correct']) {
                return $option['text'];
            }
        }

        throw ValidationException::withMessages([
            'options' => ['Informe exatamente uma alternativa correta.'],
        ]);
    }

    /**
     * Atualiza as alternativas preservando os IDs enviados pelo admin.
     * Assim simulados em andamento não perdem a referência às alternativas antigas.
     *
     * @param array<int, array{id?: int|null, text: string, is_correct: bool}> $options
     */
    private function syncOptions(Question $question, array $options): void
    {
        $existing = $question->options()->get()->keyBy('id');
        $incomingIds = [];

        foreach ($options as $option) {
            if (! isset($option['id'])) {
                continue;
            }

            $optionId = $option['id'];

            if (isset($incomingIds[$optionId])) {
                throw ValidationException::withMessages([
                    'options' => ['A mesma alternativa foi enviada mais de uma vez.'],
                ]);
            }

            $incomingIds[$optionId] = true;

            if (! $existing->has($optionId)) {
                throw ValidationException::withMessages([
                    'options' => ['Uma alternativa enviada não pertence a esta questão.'],
                ]);
            }
        }

        $keptIds = [];

        foreach ($options as $option) {
            if (isset($option['id'])) {
                $existing->get($option['id'])->update([
                    'text' => $option['text'],
                    'is_correct' => $option['is_correct'],
                ]);
                $keptIds[] = $option['id'];
                continue;
            }

            $created = $question->options()->create([
                'text' => $option['text'],
                'is_correct' => $option['is_correct'],
            ]);
            $keptIds[] = $created->id;
        }

        $question->options()->whereNotIn('id', $keptIds)->delete();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Question $question)
    {
        $question->delete();
        return response()->json(null, 204);
    }

    public function bySubject($subject)
    {
        $perPage = min(max(request()->integer('per_page', 20), 1), 100);
        $questions = Question::where('subject', $subject)
            ->with('options')
            ->paginate($perPage)
            ->through(fn (Question $question) => $question->toPublicArray());

        return response()->json($questions);
    }

    /**
     * Lista as disciplinas disponíveis para o seletor de assuntos.
     */
    public function subjects()
    {
        $subjects = Question::query()
            ->select('subject')
            ->distinct()
            ->orderBy('subject')
            ->pluck('subject')
            ->values();

        return response()->json($subjects);
    }

    /**
     * Confere uma alternativa escolhida e devolve o feedback da questão.
     * A nota oficial continua sendo calculada apenas no momento de salvar o simulado.
     */
    public function check(Request $request, Question $question)
    {
        $validated = $request->validate([
            'optionId' => ['required', 'integer'],
        ]);

        $question->loadMissing('options');
        $selected = $question->options->firstWhere('id', (int) $validated['optionId']);

        if (! $selected) {
            throw ValidationException::withMessages([
                'optionId' => ['A alternativa não pertence a esta questão.'],
            ]);
        }

        $correct = $question->options->firstWhere('is_correct', true);

        if (! $correct) {
            throw ValidationException::withMessages([
                'optionId' => ['Esta questão está sem gabarito cadastrado.'],
            ]);
        }

        return response()->json([
            'correct' => (bool) $selected->is_correct,
            'correctOptionId' => $correct->id,
            'correctAnswer' => $correct->text,
            'explanation' => $question->explanation,
        ]);
    }
}
