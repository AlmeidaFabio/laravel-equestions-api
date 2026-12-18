<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;

class AdminQuestionController extends Controller
{
    public function index(Request $request)
    {
        $query = Question::with(['options', 'editais']);

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($query) use ($search) {
                $query->where('question', 'like', "%{$search}%")
                    ->orWhere('topic', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        if ($request->filled('subject')) {
            $query->where('subject', (string) $request->query('subject'));
        }

        if ($request->filled('edital_id')) {
            $editalId = $request->integer('edital_id');
            if ($editalId > 0) {
                $query->whereHas('editais', fn ($query) => $query->where('editais.id', $editalId));
            }
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        $questions = $query->orderByDesc('id')
            ->paginate($perPage)
            ->through(fn (Question $question) => $this->serialize($question));

        return response()->json($questions);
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
