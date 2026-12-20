<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminQuestionController extends Controller
{
    public function index(Request $request)
    {
        $query = Question::with(['options', 'editais']);

        $this->applyQuestionFilters($query, [
            'search' => $request->query('search'),
            'subject' => $request->query('subject'),
            'edital_id' => $request->query('edital_id'),
        ]);

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $questions = $query->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn (Question $question) => $this->serialize($question));

        return response()->json($questions);
    }

    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'all_filtered' => ['sometimes', 'boolean'],
            'question_ids' => ['required_unless:all_filtered,true', 'array', 'max:5000'],
            'question_ids.*' => ['integer', 'distinct', 'exists:questions,id'],
            'filters' => ['sometimes', 'array'],
            'filters.search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filters.subject' => ['sometimes', 'nullable', 'string', 'max:255'],
            'filters.edital_id' => ['sometimes', 'nullable', 'integer', 'exists:editais,id'],
            'edital_action' => ['required', 'string', 'in:add,remove,replace'],
            'edital_ids' => ['required', 'array', 'min:1'],
            'edital_ids.*' => ['integer', 'distinct', 'exists:editais,id'],
        ]);

        $query = Question::with('editais');

        if ($validated['all_filtered'] ?? false) {
            $this->applyQuestionFilters($query, $validated['filters'] ?? []);
        } else {
            $query->whereIn('id', $validated['question_ids'] ?? []);
        }

        $questions = $query->get();

        if ($questions->isEmpty()) {
            throw ValidationException::withMessages([
                'question_ids' => ['Nenhuma questão foi encontrada para a seleção atual.'],
            ]);
        }

        $action = $validated['edital_action'];
        $editalIds = array_map('intval', $validated['edital_ids']);

        if ($action === 'remove') {
            $withoutEdital = $questions->filter(function (Question $question) use ($editalIds) {
                return $question->editais->whereIn('id', $editalIds)->isNotEmpty()
                    && $question->editais->whereNotIn('id', $editalIds)->isEmpty();
            })->count();

            if ($withoutEdital > 0) {
                throw ValidationException::withMessages([
                    'edital_ids' => ["A remoção deixaria {$withoutEdital} questão(ões) sem edital. Selecione outros editais ou use a opção de substituir."],
                ]);
            }
        }

        DB::transaction(function () use ($questions, $action, $editalIds) {
            foreach ($questions as $question) {
                if ($action === 'add') {
                    $question->editais()->syncWithoutDetaching($editalIds);
                } elseif ($action === 'replace') {
                    $question->editais()->sync($editalIds);
                } else {
                    $question->editais()->detach($editalIds);
                }
            }
        });

        $count = $questions->count();
        $message = match ($action) {
            'add' => $count === 1
                ? 'Editais adicionados à questão selecionada.'
                : "Editais adicionados às {$count} questões selecionadas.",
            'replace' => $count === 1
                ? 'Editais da questão selecionada substituídos.'
                : "Editais das {$count} questões selecionadas substituídos.",
            default => $count === 1
                ? 'Editais removidos da questão selecionada.'
                : "Editais removidos das {$count} questões selecionadas.",
        };

        return response()->json([
            'message' => $message,
            'updated' => $count,
            'edital_action' => $action,
        ]);
    }

    /**
     * @param Builder<Question> $query
     * @param array<string, mixed> $filters
     */
    private function applyQuestionFilters(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('question', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $subject = trim((string) ($filters['subject'] ?? ''));

        if ($subject !== '') {
            $query->where('subject', $subject);
        }

        $editalId = (int) ($filters['edital_id'] ?? 0);

        if ($editalId > 0) {
            $query->whereHas('editais', fn (Builder $query) => $query->where('editais.id', $editalId));
        }
    }

    public function show(Question $question)
    {
        $question->load(['options', 'editais']);

        return response()->json(['question' => $this->serialize($question)]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Question $question): array
    {
        return [
            'id' => $question->id,
            'question' => $question->question,
            'answer' => $question->answer,
            'topic' => $question->topic,
            'subject' => $question->subject,
            'explanation' => $question->explanation,
            'options' => $question->options
                ->sortBy('id')
                ->values()
                ->map(fn ($option) => [
                    'id' => $option->id,
                    'text' => $option->text,
                    'is_correct' => (bool) $option->is_correct,
                ])
                ->all(),
            'editais' => $question->editais
                ->sortBy('title')
                ->values()
                ->map(fn ($edital) => [
                    'id' => $edital->id,
                    'title' => $edital->title,
                ])
                ->all(),
            'created_at' => $question->created_at?->toISOString(),
            'updated_at' => $question->updated_at?->toISOString(),
        ];
    }
}
