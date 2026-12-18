<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AdminPromote extends Command
{
    protected $signature = 'admin:promote {email}';

    protected $description = 'Promove um usuário existente para o papel de administrador';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("Usuário não encontrado para o e-mail: {$email}");

            return self::FAILURE;
        }

        if ($user->role === 'admin') {
            $this->info("O usuário {$user->email} já é administrador.");

            return self::SUCCESS;
        }

        $user->role = 'admin';
        $user->save();

        $this->info("O usuário {$user->email} foi promovido a administrador.");

        return self::SUCCESS;
    }
}
