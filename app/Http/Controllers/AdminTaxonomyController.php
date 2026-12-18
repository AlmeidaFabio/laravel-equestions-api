<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Support\TaxonomyNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminTaxonomyController extends Controller
{
    public function index()
    {
        $subjects = Subject::withCount('questions')
            ->with(['topics' => fn ($query) => $query->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(fn (Subject $subject) => $this->serializeSubject($subject));

        return response()->json(['subjects' => $subjects]);
    }

    public function storeSubject(Request $request)
    {
        $data = $this->validateName($request);
        $name = TaxonomyNormalizer::clean($data['name']);
        $key = TaxonomyNormalizer::key($name);

        if ($key === '') {
            throw ValidationException::withMessages(['name' => ['Informe o nome do assunto.']]);
        }

        if (Subject::where('normalized_name', $key)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['Já existe um assunto com esse nome ou uma variação de grafia.'],
            ]);
        }

        $subject = Subject::create(['name' => $name, 'normalized_name' => $key]);
        $subject->load('topics');

        return response()->json(['subject' => $this->serializeSubject($subject)], 201);
    }

    public function updateSubject(Request $request, Subject $subject)
    {
        $data = $this->validateName($request);
        $name = TaxonomyNormalizer::clean($data['name']);
        $key = TaxonomyNormalizer::key($name);

        if ($key === '') {
            throw ValidationException::withMessages(['name' => ['Informe o nome do assunto.']]);
        }

        if (Subject::where('normalized_name', $key)->whereKeyNot($subject->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['Já existe outro assunto com esse nome ou uma variação de grafia.'],
            ]);
        }

        $oldName = $subject->name;

        DB::transaction(function () use ($subject, $name, $key, $oldName) {
            if ($oldName !== $name) {
                Question::where('subject', $oldName)->update(['subject' => $name]);
            }

            $subject->update(['name' => $name, 'normalized_name' => $key]);
        });

        $subject->refresh()->load(['topics' => fn ($query) => $query->orderBy('name')]);
        $subject->loadCount('questions');

        return response()->json(['subject' => $this->serializeSubject($subject)]);
    }

    public function destroySubject(Subject $subject)
    {
        if (Question::where('subject', $subject->name)->exists()) {
            throw ValidationException::withMessages([
                'subject' => ['Não é possível excluir o assunto enquanto existirem questões vinculadas a ele.'],
            ]);
        }

        $subject->delete();

        return response()->json(null, 204);
    }

    public function storeTopic(Request $request, Subject $subject)
    {
        $data = $this->validateName($request);
        $name = TaxonomyNormalizer::clean($data['name']);
        $key = TaxonomyNormalizer::key($name);

        if ($key === '') {
            throw ValidationException::withMessages(['name' => ['Informe o nome do tópico.']]);
        }

        if ($subject->topics()->where('normalized_name', $key)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['Já existe um tópico com esse nome ou uma variação de grafia neste assunto.'],
            ]);
        }

        $topic = $subject->topics()->create(['name' => $name, 'normalized_name' => $key]);

        return response()->json(['topic' => ['id' => $topic->id, 'name' => $topic->name]], 201);
    }

    public function updateTopic(Request $request, Topic $topic)
    {
        $data = $this->validateName($request);
        $name = TaxonomyNormalizer::clean($data['name']);
        $key = TaxonomyNormalizer::key($name);

        if ($key === '') {
            throw ValidationException::withMessages(['name' => ['Informe o nome do tópico.']]);
        }

        if ($topic->subject->topics()->where('normalized_name', $key)->whereKeyNot($topic->id)->exists()) {
            throw ValidationException::withMessages([
                'name' => ['Já existe outro tópico com esse nome ou uma variação de grafia neste assunto.'],
            ]);
        }

        $oldName = $topic->name;
        $subjectName = $topic->subject->name;

        DB::transaction(function () use ($topic, $name, $key, $oldName, $subjectName) {
            if ($oldName !== $name) {
                Question::where('subject', $subjectName)
                    ->where('topic', $oldName)
                    ->update(['topic' => $name]);
            }

            $topic->update(['name' => $name, 'normalized_name' => $key]);
        });

        return response()->json(['topic' => ['id' => $topic->id, 'name' => $topic->name]]);
    }

    public function destroyTopic(Topic $topic)
    {
        $subjectName = $topic->subject->name;

        if (Question::where('subject', $subjectName)->where('topic', $topic->name)->exists()) {
            throw ValidationException::withMessages([
                'topic' => ['Não é possível excluir o tópico enquanto existirem questões vinculadas a ele.'],
            ]);
        }

        $topic->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array{name: string}
     */
    private function validateName(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSubject(Subject $subject): array
    {
        return [
            'id' => $subject->id,
            'name' => $subject->name,
            'questions_count' => $subject->questions_count ?? null,
            'topics' => $subject->topics
                ->sortBy('name')
                ->values()
                ->map(fn (Topic $topic) => [
                    'id' => $topic->id,
                    'name' => $topic->name,
                ])
                ->all(),
        ];
    }
}
