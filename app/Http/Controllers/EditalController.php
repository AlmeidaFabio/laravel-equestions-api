<?php

namespace App\Http\Controllers;

use App\Models\Edital;
use Illuminate\Http\Request;

class EditalController extends Controller
{
    public function index()
    {
        return response()->json(
            Edital::withCount('questions')->orderBy('title')->get()
        );
    }

    public function show($id)
    {
        $edital = Edital::withCount('questions')->findOrFail($id);
        return response()->json($edital);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);
        $edital = Edital::create($validated);
        return response()->json($edital->loadCount('questions'), 201);
    }

    public function update(Request $request, $id)
    {
        $edital = Edital::findOrFail($id);
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
        ]);
        $edital->update($validated);
        return response()->json($edital->loadCount('questions'));
    }

    public function destroy($id)
    {
        $edital = Edital::findOrFail($id);
        $edital->delete();
        return response()->json(null, 204);
    }

    public function subjects($id)
    {
        $edital = Edital::findOrFail($id);
        $subjects = $edital->questions()->pluck('subject')->unique()->sort()->values();
        return response()->json($subjects);
    }

    public function questions(Request $request, $id)
    {
        $edital = \App\Models\Edital::findOrFail($id);
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $questions = $edital->questions()
            ->with('options')
            ->paginate($perPage)
            ->through(fn (\App\Models\Question $question) => $question->toPublicArray());

        return response()->json($questions);
    }

    public function questionsBySubject(Request $request, $id, $subject)
    {
        $edital = \App\Models\Edital::findOrFail($id);
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $questions = $edital->questions()
            ->where('subject', $subject)
            ->with('options')
            ->paginate($perPage)
            ->through(fn (\App\Models\Question $question) => $question->toPublicArray());

        return response()->json($questions);
    }
} 
