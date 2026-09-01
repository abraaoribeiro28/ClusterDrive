<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SetupToken;
use Illuminate\Console\Command;

class SetupTokenCommand extends Command
{
    protected $signature = 'app:setup-token {--new : Descarta o token atual e gera outro}';

    protected $description = 'Mostra o token necessário para criar o primeiro administrador';

    public function handle(): int
    {
        if (User::exists()) {
            $this->components->error('O setup já foi concluído: o painel já tem administrador.');

            return self::FAILURE;
        }

        $token = $this->option('new') ? SetupToken::issue() : SetupToken::currentOrIssue();

        $this->newLine();
        $this->components->info('Token de setup (abra /setup no navegador e cole abaixo):');
        $this->line("  <fg=yellow;options=bold>{$token}</>");
        $this->newLine();

        return self::SUCCESS;
    }
}
