<?php

namespace App\Services\Automation;

use App\Enums\ApplicationStage;
use App\Enums\AutonomyMode;
use App\Models\AuditLog;
use App\Models\CandidateProfile;
use App\Models\JobApplication;
use App\Models\JobOpportunity;
use App\Models\PendingApproval;

class ApplicationAutomationService
{
    /**
     * Prepare or submit an application respecting autonomy rules, deduplication, and truthful profile data.
     *
     * @return array{status: string, message: string, application: JobApplication, approval?: PendingApproval}
     */
    public function processApplication(
        CandidateProfile $profile,
        JobOpportunity $opportunity,
        bool $forceUserSubmission = false,
        array $answeredQuestions = []
    ): array {
        $application = $opportunity->application()->firstOrCreate(
            ['job_opportunity_id' => $opportunity->id],
            [
                'user_id' => $opportunity->user_id,
                'stage' => ApplicationStage::VagaAnalisada,
                'submission_mode' => $profile->autonomy_mode->value,
                'last_activity_at' => now(),
            ]
        );

        // Guard against duplicate submissions
        if ($application->stage->isSubmitted()) {
            return [
                'status' => 'already_submitted',
                'message' => 'Candidatura já realizada anteriormente — duplicidade evitada.',
                'application' => $application,
            ];
        }

        $formPayload = $this->buildVerifiedFormPayload($profile, $opportunity, $answeredQuestions);
        $unknownQuestions = $this->detectUnknownQuestions($profile, $opportunity, $answeredQuestions);

        $application->form_payload = $formPayload;
        $application->unknown_questions = $unknownQuestions ?: null;
        $application->submission_mode = $forceUserSubmission ? 'manual' : $profile->autonomy_mode->value;
        $application->save();

        // If user explicitly confirmed submission and no unknown questions remain, submit immediately
        if ($forceUserSubmission && $unknownQuestions === []) {
            $application->transitionTo(
                ApplicationStage::CandidaturaRealizada,
                actor: 'user',
                reason: 'Candidatura confirmada e registrada pelo usuário com dados verificados do perfil.'
            );

            return [
                'status' => 'submitted',
                'message' => 'Candidatura registrada com sucesso.',
                'application' => $application->fresh(),
            ];
        }

        // If there are unknown/sensitive questions, ALWAYS request user authorization (never invent!)
        if ($unknownQuestions !== []) {
            $application->transitionTo(
                ApplicationStage::CandidaturaPendente,
                actor: 'agent',
                reason: 'Aguardando confirmação humana para perguntas desconhecidas ou sensíveis.'
            );

            $approval = $this->createOrReuseApproval(
                application: $application,
                type: 'unknown_question',
                title: "Confirmar respostas: {$opportunity->title} ({$opportunity->company})",
                description: 'A vaga possui perguntas que exigem confirmação ou dados adicionais não presentes no perfil.',
                payload: [
                    'form_payload' => $formPayload,
                    'unknown_questions' => $unknownQuestions,
                    'job_url' => $opportunity->url,
                ]
            );

            return [
                'status' => 'needs_approval',
                'message' => 'Perguntas adicionais detectadas — autorização do usuário solicitada.',
                'application' => $application->fresh(),
                'approval' => $approval,
            ];
        }

        // Mode: Assistido — only suggests, never submits automatically
        if ($profile->autonomy_mode === AutonomyMode::Assistido && ! $forceUserSubmission) {
            $application->transitionTo(
                ApplicationStage::CandidaturaPendente,
                actor: 'agent',
                reason: 'Modo Assistido: candidatura sugerida para revisão manual.'
            );

            return [
                'status' => 'suggested',
                'message' => 'Modo Assistido ativo: vaga preparada para sua revisão e envio manual.',
                'application' => $application->fresh(),
            ];
        }

        // Mode: Semiautomático — prepares payload & requests explicit approval
        if ($profile->autonomy_mode === AutonomyMode::Semiautomatico && ! $forceUserSubmission) {
            $application->transitionTo(
                ApplicationStage::CandidaturaPendente,
                actor: 'agent',
                reason: 'Modo Semiautomático: rascunho pronto aguardando aprovação do usuário.'
            );

            $approval = $this->createOrReuseApproval(
                application: $application,
                type: 'application_submit',
                title: "Aprovar candidatura: {$opportunity->title} — {$opportunity->company}",
                description: "Compatibilidade de {$opportunity->compatibility_score}%. Formulário preenchido exclusivamente com dados confirmados do seu perfil.",
                payload: [
                    'form_payload' => $formPayload,
                    'compatibility_score' => $opportunity->compatibility_score,
                    'job_url' => $opportunity->url,
                ]
            );

            return [
                'status' => 'needs_approval',
                'message' => 'Candidatura preparada e enviada para sua fila de aprovação.',
                'application' => $application->fresh(),
                'approval' => $approval,
            ];
        }

        // Mode: Automático — respect minimum score & daily limit guardrails
        $todaySubmitted = JobApplication::where('user_id', $profile->user_id)
            ->whereDate('applied_at', today())
            ->count();

        if ($todaySubmitted >= $profile->daily_apply_limit) {
            $application->transitionTo(
                ApplicationStage::CandidaturaPendente,
                actor: 'agent',
                reason: "Limite diário de {$profile->daily_apply_limit} candidaturas automáticas atingido."
            );

            return [
                'status' => 'limit_reached',
                'message' => 'Limite diário de candidaturas automáticas atingido.',
                'application' => $application->fresh(),
            ];
        }

        if (($opportunity->compatibility_score ?? 0) < $profile->min_auto_apply_score) {
            return [
                'status' => 'below_threshold',
                'message' => "Compatibilidade abaixo do mínimo configurado ({$profile->min_auto_apply_score}%).",
                'application' => $application->fresh(),
            ];
        }

        $application->transitionTo(
            ApplicationStage::CandidaturaRealizada,
            actor: 'agent',
            reason: "Modo Automático: candidatura executada dentro das regras (score {$opportunity->compatibility_score}%)."
        );

        AuditLog::record(
            userId: $profile->user_id,
            actor: 'agent',
            action: 'application.auto_submitted',
            description: "Candidatura automática registrada para {$opportunity->title} em {$opportunity->company}.",
            entityType: JobApplication::class,
            entityId: $application->id,
            context: ['score' => $opportunity->compatibility_score]
        );

        return [
            'status' => 'submitted',
            'message' => 'Candidatura automática executada e registrada.',
            'application' => $application->fresh(),
        ];
    }

    /**
     * Complete a pending application approval once the user approves (and optionally answers extra questions).
     */
    public function approveApplicationRequest(PendingApproval $approval, array $userAnswers = []): JobApplication
    {
        $application = $approval->application()->with('opportunity')->firstOrFail();

        $mergedPayload = array_merge($application->form_payload ?? [], ['respostas_confirmadas' => $userAnswers]);
        $application->form_payload = $mergedPayload;
        $application->unknown_questions = null;
        $application->save();

        $application->transitionTo(
            ApplicationStage::CandidaturaRealizada,
            actor: 'user',
            reason: 'Candidatura aprovada pelo usuário na central de autorizações.'
        );

        $approval->update([
            'status' => 'approved',
            'user_response' => $userAnswers ?: ['confirmed' => true],
            'decided_at' => now(),
        ]);

        AuditLog::record(
            userId: $approval->user_id,
            actor: 'user',
            action: 'approval.approved',
            description: "Autorização aprovada: {$approval->title}",
            entityType: PendingApproval::class,
            entityId: $approval->id
        );

        return $application->fresh();
    }

    private function buildVerifiedFormPayload(CandidateProfile $profile, JobOpportunity $opportunity, array $answeredQuestions): array
    {
        return array_filter([
            'nome_completo' => $profile->user?->name,
            'email' => $profile->user?->email,
            'telefone' => $profile->phone,
            'titulo_profissional' => $profile->headline,
            'anos_experiencia' => $profile->years_experience,
            'pretensao_salarial' => $profile->desired_salary_min
                ? 'R$ '.number_format($profile->desired_salary_min, 0, ',', '.').($profile->desired_salary_max ? ' - R$ '.number_format($profile->desired_salary_max, 0, ',', '.') : '+')
                : null,
            'modelo_trabalho' => implode(', ', (array) $profile->work_models),
            'tipo_contratacao' => implode(', ', (array) $profile->contract_types),
            'linkedin' => $profile->linkedin_url,
            'github' => $profile->github_url,
            'portfolio' => $profile->portfolio_url,
            'curriculo_anexado' => $profile->resume_path ?: 'Perfil estruturado JobPilot',
            'competencias_destaque' => array_slice((array) $opportunity->matched_skills, 0, 8),
            'respostas_confirmadas' => $answeredQuestions ?: null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * Detect sensitive or missing information that must never be guessed by the agent.
     *
     * @return array<int, string>
     */
    private function detectUnknownQuestions(CandidateProfile $profile, JobOpportunity $opportunity, array $answeredQuestions): array
    {
        $questions = [];
        $desc = mb_strtolower($opportunity->description);

        if (! $profile->desired_salary_min && str_contains($desc, 'pretensão salarial') && empty($answeredQuestions['pretensao_salarial'])) {
            $questions[] = 'Qual a sua pretensão salarial exata para esta vaga?';
        }

        if (str_contains($desc, 'disponibilidade para mudança') || str_contains($desc, 'viagens')) {
            if (empty($answeredQuestions['disponibilidade_viagens'])) {
                $questions[] = 'A vaga menciona viagens ou mudança presencial. Confirma disponibilidade?';
            }
        }

        if (str_contains($desc, 'cnh') && empty($answeredQuestions['cnh'])) {
            $questions[] = 'A vaga solicita informação sobre CNH. Deseja confirmar?';
        }

        return $questions;
    }

    private function createOrReuseApproval(
        JobApplication $application,
        string $type,
        string $title,
        string $description,
        array $payload
    ): PendingApproval {
        $existing = PendingApproval::where('user_id', $application->user_id)
            ->where('job_application_id', $application->id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            $existing->update([
                'type' => $type,
                'title' => $title,
                'description' => $description,
                'payload' => $payload,
            ]);

            return $existing;
        }

        return PendingApproval::create([
            'user_id' => $application->user_id,
            'type' => $type,
            'status' => 'pending',
            'title' => $title,
            'description' => $description,
            'job_application_id' => $application->id,
            'payload' => $payload,
        ]);
    }
}
