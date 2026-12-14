<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

class RevokeAllTokens extends Command
{
    protected $signature = 'auth:revoke-all-tokens {--force : Não pedir confirmação}';

    protected $description = 'Revoga todos os tokens de acesso pessoal existentes';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Isso desconectará todos os usuários. Deseja continuar?')) {
            return self::FAILURE;
        }

        $count = PersonalAccessToken::query()->delete();

        $this->info("{$count} token(s) revogado(s).");

        return self::SUCCESS;
    }
}
