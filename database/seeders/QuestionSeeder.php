<?php
namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Question;
use App\Models\Option;
use App\Models\Edital;
use App\Models\Subject;
use App\Models\Topic;
use App\Support\TaxonomyNormalizer;

class QuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Listar editais disponíveis
        $editais = Edital::all();
        
        if ($editais->isEmpty()) {
            $this->command->error('Nenhum edital encontrado! Crie editais primeiro.');
            return;
        }

        $this->command->info('Editais disponíveis:');
        $this->command->info('==================');

        $headers = ['ID', 'Título', 'Criado em'];
        $rows = [];

        foreach ($editais as $edital) {
            $rows[] = [
                $edital->id,
                $edital->title,
                $edital->created_at->format('d/m/Y H:i')
            ];
        }

        $this->command->table($headers, $rows);

        // Perguntar quais editais usar (aceita múltiplos IDs separados por vírgula)
        $selectedIdsInput = $this->command->ask('Digite os IDs dos editais para as questões (separados por vírgula):', '1');
        $selectedIds = collect(explode(',', $selectedIdsInput))
            ->map(fn($id) => trim($id))
            ->filter()
            ->unique()
            ->values();
        $selectedEditais = Edital::whereIn('id', $selectedIds)->get();
        if ($selectedEditais->isEmpty()) {
            $this->command->error("Nenhum edital válido encontrado para os IDs informados!");
            return;
        }
        $this->command->info("Usando editais: " . $selectedEditais->pluck('title')->join(', ') . " (IDs: " . $selectedEditais->pluck('id')->join(', ') . ")");

        // Carregar questões do arquivo de dados
        $questions = require database_path('data/questions.php');

        $createdCount = 0;
        $skippedCount = 0;

        foreach ($questions as $questionData) {
            $options = $questionData['options'];
            unset($questionData['options']);
            
            // Verifica se a questão já existe (mesmo texto e algum dos editais)
            $exists = Question::where('question', $questionData['question'])
                ->whereHas('editais', function($q) use ($selectedEditais) {
                    $q->whereIn('editais.id', $selectedEditais->pluck('id'));
                })
                ->exists();
            if ($exists) {
                $skippedCount++;
                continue;
            }

            $subjectName = TaxonomyNormalizer::clean((string) $questionData['subject']);
            $subject = Subject::firstOrCreate(
                ['normalized_name' => TaxonomyNormalizer::key($subjectName)],
                ['name' => $subjectName]
            );

            $topicName = TaxonomyNormalizer::clean((string) $questionData['topic']);
            $topic = Topic::firstOrCreate(
                [
                    'subject_id' => $subject->id,
                    'normalized_name' => TaxonomyNormalizer::key($topicName),
                ],
                ['name' => $topicName]
            );

            $questionData['subject'] = $subject->name;
            $questionData['topic'] = $topic->name;

            $question = Question::create($questionData);
            $createdCount++;

            // Associar todos os editais à questão
            $question->editais()->attach($selectedEditais->pluck('id')->toArray());
            
            foreach ($options as $optionData) {
                $optionData['question_id'] = $question->id;
                Option::create($optionData);
            }
        }

        $this->command->info("Processo concluído!");
        $this->command->info("Questões criadas: {$createdCount}");
        $this->command->info("Questões ignoradas (já existiam): {$skippedCount}");
    }
}
