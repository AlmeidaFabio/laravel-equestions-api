<?php

namespace App\Support;

use App\Models\Subject;
use Illuminate\Validation\ValidationException;

class TaxonomyResolver
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function resolve(string $subjectInput, string $topicInput): array
    {
        $subject = Subject::where('normalized_name', TaxonomyNormalizer::key($subjectInput))->first();

        if (! $subject) {
            throw ValidationException::withMessages([
                'subject' => ['Assunto não cadastrado. Cadastre-o na área de assuntos antes de salvar a questão.'],
            ]);
        }

        $topic = $subject->topics()
            ->where('normalized_name', TaxonomyNormalizer::key($topicInput))
            ->first();

        if (! $topic) {
            throw ValidationException::withMessages([
                'topic' => ['Tópico não cadastrado para o assunto selecionado. Cadastre-o na área de assuntos antes de salvar a questão.'],
            ]);
        }

        return [$subject->name, $topic->name];
    }
}
