<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UpdateSubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $updated = DB::table('questions')
            ->where('subject', 'EIXO 1 - DESENVOLVIMENTO, SUSTENTABILIDADE E INCLUSÃO')
            ->update(['subject' => 'EIXO 1 – DESENVOLVIMENTO, SUSTENTABILIDADE E INCLUSÃO']);

        $this->command->info("Registros atualizados: {$updated}");
    }
}