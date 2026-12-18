<?php

use App\Support\TaxonomyNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('normalized_name', 255)->unique();
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name', 255);
            $table->string('normalized_name', 255);
            $table->timestamps();
            $table->unique(['subject_id', 'normalized_name']);
        });

        $this->seedFromQuestions();
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
        Schema::dropIfExists('subjects');
    }

    private function seedFromQuestions(): void
    {
        $questions = DB::table('questions')->get(['id', 'subject', 'topic']);

        if ($questions->isEmpty()) {
            return;
        }

        $subjectVariants = [];
        $topicVariants = [];
        $questionKeys = [];

        foreach ($questions as $question) {
            $subjectKey = TaxonomyNormalizer::key((string) $question->subject);
            $topicKey = TaxonomyNormalizer::key((string) $question->topic);

            if ($subjectKey === '') {
                continue;
            }

            $subjectName = TaxonomyNormalizer::clean((string) $question->subject);
            $topicName = TaxonomyNormalizer::clean((string) $question->topic);
            $subjectVariants[$subjectKey][$subjectName] = ($subjectVariants[$subjectKey][$subjectName] ?? 0) + 1;

            if ($topicKey !== '') {
                $topicVariants[$subjectKey][$topicKey][$topicName] = ($topicVariants[$subjectKey][$topicKey][$topicName] ?? 0) + 1;
            }

            $questionKeys[$question->id] = [$subjectKey, $topicKey];
        }

        $canonicalSubjects = [];
        foreach ($subjectVariants as $key => $variants) {
            $canonicalSubjects[$key] = $this->pickCanonicalName($variants);
        }

        $canonicalTopics = [];
        foreach ($topicVariants as $subjectKey => $topics) {
            foreach ($topics as $topicKey => $variants) {
                $canonicalTopics[$subjectKey][$topicKey] = $this->pickCanonicalName($variants);
            }
        }

        $now = now();
        $subjectIds = [];

        DB::transaction(function () use (
            $canonicalSubjects,
            $canonicalTopics,
            $questionKeys,
            $questions,
            $now,
            &$subjectIds
        ) {
            foreach ($canonicalSubjects as $subjectKey => $name) {
                $subjectIds[$subjectKey] = DB::table('subjects')->insertGetId([
                    'name' => $name,
                    'normalized_name' => $subjectKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($canonicalTopics ?? [] as $subjectKey => $topics) {
                foreach ($topics as $topicKey => $name) {
                    if (! isset($subjectIds[$subjectKey])) {
                        continue;
                    }

                    DB::table('topics')->insert([
                        'subject_id' => $subjectIds[$subjectKey],
                        'name' => $name,
                        'normalized_name' => $topicKey,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach ($questions as $question) {
                [$subjectKey, $topicKey] = $questionKeys[$question->id] ?? [null, null];

                if ($subjectKey === null || ! isset($canonicalSubjects[$subjectKey])) {
                    continue;
                }

                DB::table('questions')->where('id', $question->id)->update([
                    'subject' => $canonicalSubjects[$subjectKey],
                    'topic' => $canonicalTopics[$subjectKey][$topicKey] ?? $question->topic,
                ]);
            }
        });
    }

    /**
     * @param array<string, int> $variants
     */
    private function pickCanonicalName(array $variants): string
    {
        $names = array_keys($variants);

        usort($names, function (string $left, string $right) use ($variants) {
            if ($variants[$left] !== $variants[$right]) {
                return $variants[$right] <=> $variants[$left];
            }

            $leftMixed = $left !== mb_strtoupper($left) && $left !== mb_strtolower($left);
            $rightMixed = $right !== mb_strtoupper($right) && $right !== mb_strtolower($right);

            if ($leftMixed !== $rightMixed) {
                return $rightMixed <=> $leftMixed;
            }

            if (strlen($left) !== strlen($right)) {
                return strlen($right) <=> strlen($left);
            }

            return strcmp($left, $right);
        });

        return $names[0];
    }
};
