<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Routine\DailyRoutineService;
use Illuminate\Console\Command;

class RunDailyRoutineCommand extends Command
{
    protected $signature = 'jobpilot:daily-routine {--user= : ID do usuário específico} {--no-sync : Pula sincronização externa de feeds}';

    protected $description = 'Executa a rotina automatizada diária de 7 etapas do JobPilot';

    public function handle(DailyRoutineService $routine): int
    {
        $query = User::query()->whereHas('candidateProfile');
        if ($userId = $this->option('user')) {
            $query->where('id', $userId);
        }

        $users = $query->get();

        if ($users->isEmpty()) {
            $this->warn('Nenhum perfil de candidato encontrado.');

            return self::SUCCESS;
        }

        foreach ($users as $user) {
            $this->info("Executando rotina diária para {$user->name} ({$user->email})...");
            $run = $routine->run($user, trigger: 'scheduled', syncExternalFeeds: ! $this->option('no-sync'));
            $this->line($run->summary ?? 'Concluído.');
        }

        return self::SUCCESS;
    }
}
