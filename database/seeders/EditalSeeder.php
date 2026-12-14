<?php

namespace Database\Seeders;

use App\Models\Edital;
use Illuminate\Database\Seeder;

class EditalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            'CNU 2025 - BLOCO 01',
            'CNU 2025 - BLOCO 02',
            'CNU 2025 - BLOCO 03',
            'CNU 2025 - BLOCO 04',
        ] as $title) {
            Edital::firstOrCreate(['title' => $title]);
        }
    }
}
