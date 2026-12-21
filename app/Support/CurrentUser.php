<?php

namespace App\Support;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CurrentUser
{
    public static function resolve(): User
    {
        if (app()->bound('request') && request()->attributes->has('jobpilot.current_user')) {
            $cached = request()->attributes->get('jobpilot.current_user');
            if ($cached instanceof User && $cached->exists) {
                return $cached;
            }
        }

        $user = auth()->user();

        if (! $user) {
            $user = User::with('candidateProfile')->first();
        }

        if (! $user) {
            $user = User::create([
                'name' => 'Gabriel Oliveira',
                'email' => 'gabriel@jobpilot.test',
                'password' => Hash::make('jobpilot-local'),
            ]);
        }

        if (! $user->relationLoaded('candidateProfile')) {
            $user->load('candidateProfile');
        }

        if (! $user->candidateProfile) {
            CandidateProfile::create([
                'user_id' => $user->id,
                'headline' => 'Desenvolvedor Full Stack Sênior (PHP / Laravel / React / TypeScript)',
                'summary' => 'Profissional com experiência em arquitetura web escalável, APIs REST, automação de processos, bancos relacionais e integrações com IA.',
                'target_roles' => ['Desenvolvedor Full Stack', 'Engenheiro de Software Backend', 'Tech Lead PHP/Laravel'],
                'areas' => ['Tecnologia da Informação', 'Engenharia de Software', 'Produtos Digitais'],
                'years_experience' => 6,
                'technical_skills' => ['PHP', 'Laravel', 'TypeScript', 'React', 'MySQL', 'PostgreSQL', 'Redis', 'Docker', 'REST', 'Tailwind', 'Git', 'Testes automatizados'],
                'behavioral_skills' => ['Comunicação', 'Autonomia', 'Resolução de problemas', 'Colaboração em equipe'],
                'languages' => [
                    ['name' => 'Português', 'level' => 'Nativo'],
                    ['name' => 'Inglês', 'level' => 'Avançado'],
                ],
                'education' => [
                    ['institution' => 'Universidade Federal', 'degree' => 'Bacharelado', 'field' => 'Ciência da Computação', 'period' => '2016 - 2020'],
                ],
                'experiences' => [
                    [
                        'company' => 'TechNova Soluções',
                        'role' => 'Engenheiro de Software Sênior',
                        'period' => '2022 - Atual',
                        'highlights' => 'Arquitetura de APIs Laravel, redução de 45% no tempo de resposta e liderança técnica de squad com 5 devs.',
                    ],
                    [
                        'company' => 'InovaWeb Digital',
                        'role' => 'Desenvolvedor Full Stack Pleno',
                        'period' => '2020 - 2022',
                        'highlights' => 'Desenvolvimento de plataformas SaaS em React, TypeScript, PHP e PostgreSQL com CI/CD.',
                    ],
                ],
                'preferred_locations' => ['Brasil', 'São Paulo', 'Remoto'],
                'work_models' => ['remoto', 'hibrido'],
                'contract_types' => ['CLT', 'PJ'],
                'desired_salary_min' => 12000,
                'desired_salary_max' => 18000,
                'autonomy_mode' => 'semiautomatico',
                'min_auto_apply_score' => 78,
                'daily_apply_limit' => 10,
                'ai_provider' => 'local',
                'lgpd_consent_at' => now(),
            ]);
            $user->refresh()->load('candidateProfile');
        }

        if (app()->bound('request')) {
            request()->attributes->set('jobpilot.current_user', $user);
        }

        return $user;
    }
}
