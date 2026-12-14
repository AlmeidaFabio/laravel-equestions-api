<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;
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
        $validated = $request->validate([
            'question' => 'required|string',
            'answer' => 'required|string',
            'topic' => 'required|string',
            'subject' => 'required|string',
            'explanation' => 'required|string',
            'options' => 'required|array|min:2',
            'options.*.text' => 'required|string',
            'options.*.is_correct' => 'required|boolean',
            'edital_ids' => 'required|array|min:1',
            'edital_ids.*' => 'integer|exists:editais,id',
        ]);

        $questionData = $validated;
        unset($questionData['options'], $questionData['edital_ids']);
        $question = Question::create($questionData);

        // Associar editais
        $question->editais()->sync($validated['edital_ids']);

        foreach ($validated['options'] as $option) {
            $question->options()->create($option);
        }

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
        $validated = $request->validate([
            'question' => 'string',
            'answer' => 'string',
            'topic' => 'string',
            'subject' => 'string',
            'explanation' => 'string',
            'options' => 'array|min:2',
            'options.*.text' => 'string',
            'options.*.is_correct' => 'boolean',
            'edital_ids' => 'array',
            'edital_ids.*' => 'integer|exists:editais,id',
        ]);

        $questionData = $validated;
        unset($questionData['options'], $questionData['edital_ids']);
        $question->update($questionData);

        // Atualizar editais se enviados
        if (isset($validated['edital_ids'])) {
            $question->editais()->sync($validated['edital_ids']);
        }

        if (isset($validated['options'])) {
            $question->options()->delete();
            foreach ($validated['options'] as $option) {
                $question->options()->create($option);
            }
        }

        return response()->json($question->load('options', 'editais'));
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
