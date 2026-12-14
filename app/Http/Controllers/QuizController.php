<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Quiz;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    /**
     * Seleciona as questões do simulado no servidor, sem revelar o gabarito.
     */
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'editalId' => ['nullable', 'integer', 'exists:editais,id'],
            'subjects' => ['sometimes', 'array'],
            'subjects.*' => ['string', 'max:255'],
            'questionCount' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Question::query()
            ->with('options')
            ->whereHas('options', fn ($options) => $options->where('is_correct', true));

        if (! empty($validated['editalId'])) {
            $query->whereHas('editais', fn ($editais) => $editais->where('editais.id', $validated['editalId']));
        }

        if (! empty($validated['subjects'])) {
            $query->whereIn('subject', $validated['subjects']);
        }

        $questions = $query->inRandomOrder()
            ->limit((int) $validated['questionCount'])
            ->get();

        return response()->json([
            'questions' => $questions->map(function (Question $question) {
                return [
                    'id' => $question->id,
                    'question' => $question->question,
                    'topic' => $question->topic,
                    'subject' => $question->subject,
                    'options' => $question->options
                        ->shuffle()
                        ->map(fn ($option) => [
                            'id' => $option->id,
                            'text' => $option->text,
                        ])
                        ->values()
                        ->all(),
                ];
            })->values()->all(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $quizzes = $request->user()->quizzes()
            ->orderByDesc('completed_at')
            ->paginate(min($request->integer('per_page', 50), 100));

        return response()->json([
            'data' => $quizzes->getCollection()->map(fn (Quiz $quiz) => $this->serializeQuiz($quiz)),
            'current_page' => $quizzes->currentPage(),
            'last_page' => $quizzes->lastPage(),
            'per_page' => $quizzes->perPage(),
            'total' => $quizzes->total(),
        ]);
    }

    /**
     * Salva o simulado a partir dos IDs das questões e das alternativas escolhidas.
     * O gabarito, a nota, os assuntos e o snapshot são calculados no servidor.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['required', 'string', 'max:100'],
            'date' => ['required', 'date'],
            'questionIds' => ['required', 'array', 'min:1', 'max:500'],
            'questionIds.*' => ['required', 'integer', 'distinct', 'exists:questions,id'],
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'integer', 'min:1'],
            'timeSpent' => ['required', 'integer', 'min:0'],
        ]);

        $questionIds = array_values($validated['questionIds']);
        $answers = $validated['answers'];

        if (! array_is_list($answers) || count($answers) !== count($questionIds)) {
            throw ValidationException::withMessages([
                'answers' => ['É necessário enviar uma resposta para cada questão, na mesma ordem.'],
            ]);
        }

        $questions = Question::with('options')
            ->whereIn('id', $questionIds)
            ->get()
            ->keyBy('id');

        $snapshot = [];
        $storedAnswers = [];
        $score = 0;

        foreach ($questionIds as $index => $questionId) {
            $question = $questions->get($questionId);
            $correctOption = $question->options->firstWhere('is_correct', true);

            if (! $correctOption) {
                throw ValidationException::withMessages([
                    'questionIds' => ["A questão {$questionId} está sem gabarito cadastrado."],
                ]);
            }

            $selectedOptionId = $answers[$index] === null ? null : (int) $answers[$index];

            if ($selectedOptionId !== null) {
                $selectedOption = $question->options->firstWhere('id', $selectedOptionId);

                if (! $selectedOption) {
                    throw ValidationException::withMessages([
                        'answers' => ["A alternativa informada para a questão {$questionId} não pertence a ela."],
                    ]);
                }

                if ((int) $correctOption->id === $selectedOptionId) {
                    $score++;
                }
            }

            $storedAnswers[] = $selectedOptionId;
            $snapshot[] = [
                'id' => $question->id,
                'question' => $question->question,
                'answer' => $correctOption->text,
                'correct_option_id' => $correctOption->id,
                'topic' => $question->topic,
                'subject' => $question->subject,
                'explanation' => $question->explanation,
                'options' => $question->options
                    ->map(fn ($option) => [
                        'id' => $option->id,
                        'text' => $option->text,
                        'is_correct' => (bool) $option->is_correct,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        $subjects = collect($snapshot)->pluck('subject')->unique()->values()->all();

        $quiz = DB::transaction(fn () => $request->user()->quizzes()->updateOrCreate(
            ['client_id' => $validated['id']],
            [
                'completed_at' => $validated['date'],
                'questions' => $snapshot,
                'answers' => $storedAnswers,
                'subjects' => $subjects,
                'score' => $score,
                'total_questions' => count($snapshot),
                'time_spent' => $validated['timeSpent'],
            ]
        ));

        return response()->json($this->serializeQuiz($quiz), $quiz->wasRecentlyCreated ? 201 : 200);
    }

    public function stats(Request $request): JsonResponse
    {
        $quizzes = $request->user()->quizzes()->orderBy('completed_at')->get();
        $totalQuestions = (int) $quizzes->sum('total_questions');
        $totalCorrect = (int) $quizzes->sum('score');
        $subjectsProgress = [];

        foreach ($quizzes as $quiz) {
            foreach ($quiz->questions as $index => $question) {
                $subject = $question['subject'] ?? null;
                if (! $subject) {
                    continue;
                }

                $subjectsProgress[$subject] ??= [
                    'totalQuestions' => 0,
                    'correctAnswers' => 0,
                    'averageScore' => 0,
                    'lastQuizDate' => null,
                ];
                $subjectsProgress[$subject]['totalQuestions']++;
                if ($this->isCorrectAnswer($quiz, $question, (int) $index)) {
                    $subjectsProgress[$subject]['correctAnswers']++;
                }
                $subjectsProgress[$subject]['lastQuizDate'] = $quiz->completed_at->toISOString();
            }
        }

        foreach ($subjectsProgress as &$progress) {
            $progress['averageScore'] = $this->percentage($progress['correctAnswers'], $progress['totalQuestions']);
        }

        return response()->json([
            'totalQuizzes' => $quizzes->count(),
            'totalQuestions' => $totalQuestions,
            'totalCorrect' => $totalCorrect,
            'averageScore' => $this->percentage($totalCorrect, $totalQuestions),
            'totalTimeSpent' => (int) $quizzes->sum('time_spent'),
            'lastQuizDate' => $quizzes->last()?->completed_at->toISOString(),
            'subjectsProgress' => $subjectsProgress,
        ]);
    }

    public function destroy(Request $request, string $clientId): JsonResponse
    {
        $deleted = $request->user()->quizzes()
            ->where('client_id', $clientId)
            ->delete();

        abort_unless($deleted, 404, 'Simulado não encontrado.');

        return response()->json(['message' => 'Simulado removido com sucesso.']);
    }

    private function serializeQuiz(Quiz $quiz): array
    {
        $answers = [];
        $answerOptionIds = [];

        foreach ($quiz->questions as $index => $question) {
            $stored = $quiz->answers[$index] ?? null;
            $selectedOption = $this->findSelectedOption($question, $stored);

            if ($selectedOption !== null) {
                $selectedOptionId = $this->selectedOptionId($stored, $selectedOption);
                $answers[(string) $index] = $selectedOption['text'] ?? $stored;
                if ($selectedOptionId !== null) {
                    $answerOptionIds[(string) $index] = $selectedOptionId;
                }
            } else {
                $answers[(string) $index] = $stored;
            }
        }

        return [
            'id' => $quiz->client_id,
            'date' => $quiz->completed_at->toISOString(),
            'questions' => $quiz->questions,
            'answers' => $answers,
            'answerOptionIds' => $answerOptionIds,
            'score' => $quiz->score,
            'totalQuestions' => $quiz->total_questions,
            'subjects' => $quiz->subjects,
            'timeSpent' => $quiz->time_spent,
        ];
    }

    private function findSelectedOption(array $question, mixed $stored): ?array
    {
        $options = $question['options'] ?? [];

        // Registros antigos guardavam o texto da alternativa; novos guardam o ID.
        if (is_string($stored)) {
            foreach ($options as $option) {
                if (($option['text'] ?? null) === $stored) {
                    return $option;
                }
            }
        }

        foreach ($options as $option) {
            if ($stored !== null && (string) ($option['id'] ?? '') === (string) $stored) {
                return $option;
            }
        }

        return null;
    }

    private function selectedOptionId(mixed $stored, array $selectedOption): ?int
    {
        if (is_int($stored)) {
            return (int) $stored;
        }

        return isset($selectedOption['id']) ? (int) $selectedOption['id'] : null;
    }

    private function isCorrectAnswer(Quiz $quiz, array $question, int $index): bool
    {
        $stored = $quiz->answers[$index] ?? null;

        if (array_key_exists('correct_option_id', $question)) {
            return $stored !== null && (int) $stored === (int) $question['correct_option_id'];
        }

        // Compatibilidade com simulados antigos, salvos antes de o servidor
        // passar a calcular a nota a partir dos IDs das alternativas.
        return $stored !== null && $stored === ($question['answer'] ?? null);
    }

    private function percentage(int $correct, int $total): int
    {
        return $total > 0 ? (int) round(($correct / $total) * 100) : 0;
    }
}
