<?php

namespace App\Services\Routine;

use App\Enums\ApplicationStage;
use App\Models\AuditLog;
use App\Models\CommunicationMessage;
use App\Models\JobOpportunity;
use App\Models\PendingApproval;
use App\Models\RoutineRun;
use App\Models\User;
use App\Services\AI\AiProviderService;
use App\Services\Automation\ApplicationAutomationService;
use App\Services\Communication\CommunicationMonitorService;
use App\Services\Connectors\JobPlatformConnectorManager;
use Throwable;

class DailyRoutineService
{
    public function __construct(
        private readonly JobPlatformConnectorManager $connectors,
        private readonly AiProviderService $ai,
        private readonly ApplicationAutomationService $automation,
        private readonly CommunicationMonitorService $communications,
    ) {}

    /**
     * Execute the 7-step automated daily routine described in Section 3 of the spec.
     */
    public function run(User $user, string $trigger = 'manual', bool $syncExternalFeeds = true): RoutineRun
    {
        $profile = $user->candidateProfile()->with('user')->firstOrFail();

        $run = RoutineRun::create([
            'user_id' => $user->id,
            'trigger' => $trigger,
            'status' => 'running',
            'steps' => [],
            'started_at' => now(),
        ]);

        $steps = [];
        $jobsFound = 0;
        $jobsAnalyzed = 0;
        $appsSubmitted = 0;
        $approvalsCreated = 0;
        $emailsProcessed = 0;
        $whatsappProcessed = 0;
        $stagesUpdated = 0;

        try {
            // Etapa 1 — Busca
            $syncResult = $syncExternalFeeds
                ? $this->connectors->syncEnabledPublicFeeds($user, $profile, 4)
                : ['fetched' => 0, 'created' => 0, 'errors' => []];
            $jobsFound = $syncResult['created'];
            $steps[] = [
                'number' => 1,
                'name' => 'Busca',
                'status' => 'completed',
                'detail' => $jobsFound > 0
                    ? "{$jobsFound} nova(s) vaga(s) encontrada(s) nas plataformas integradas."
                    : 'Nenhuma vaga duplicada inserida; base atualizada.',
            ];

            // Etapa 2 — Análise
            $unanalyzed = JobOpportunity::where('user_id', $user->id)
                ->where('is_archived', false)
                ->whereNull('analyzed_at')
                ->with('application')
                ->get();

            foreach ($unanalyzed as $opp) {
                $analysis = $this->ai->analyzeJob($profile, $opp);
                $opp->update([
                    'compatibility_score' => $analysis['compatibility_score'],
                    'adherence_level' => $analysis['adherence_level'],
                    'matched_skills' => $analysis['matched_skills'],
                    'missing_skills' => $analysis['missing_skills'],
                    'recommendation_reason' => $analysis['recommendation_reason'],
                    'analyzed_at' => now(),
                    'analysis_provider' => $analysis['provider'],
                ]);
                if ($opp->application && $opp->application->stage === ApplicationStage::VagaIdentificada) {
                    $opp->application->transitionTo(
                        ApplicationStage::VagaAnalisada,
                        actor: 'agent',
                        reason: "Compatibilidade calculada em {$analysis['compatibility_score']}% ({$analysis['adherence_level']})."
                    );
                    $stagesUpdated++;
                }
                $jobsAnalyzed++;
            }

            $steps[] = [
                'number' => 2,
                'name' => 'Análise',
                'status' => 'completed',
                'detail' => "{$jobsAnalyzed} vaga(s) avaliada(s) quanto à compatibilidade com o perfil.",
            ];

            // Etapa 3 — Candidaturas
            $candidatesForApply = JobOpportunity::where('user_id', $user->id)
                ->where('is_archived', false)
                ->where('compatibility_score', '>=', $profile->min_auto_apply_score)
                ->whereHas('application', fn ($q) => $q->whereIn('stage', [
                    ApplicationStage::VagaIdentificada->value,
                    ApplicationStage::VagaAnalisada->value,
                ]))
                ->orderByDesc('compatibility_score')
                ->limit($profile->daily_apply_limit)
                ->get();

            foreach ($candidatesForApply as $opp) {
                $res = $this->automation->processApplication($profile, $opp);
                if ($res['status'] === 'submitted') {
                    $appsSubmitted++;
                    $stagesUpdated++;
                } elseif ($res['status'] === 'needs_approval') {
                    $approvalsCreated++;
                    $stagesUpdated++;
                }
            }

            $steps[] = [
                'number' => 3,
                'name' => 'Candidaturas',
                'status' => 'completed',
                'detail' => "Modo {$profile->autonomy_mode->label()}: {$appsSubmitted} candidatura(s) enviada(s), {$approvalsCreated} aprovação(ões) gerada(s).",
            ];

            // Etapa 4 — E-mails
            $unclassifiedEmails = CommunicationMessage::where('user_id', $user->id)
                ->where('channel', 'email')
                ->whereNull('classification')
                ->get();

            foreach ($unclassifiedEmails as $email) {
                $beforeStage = $email->application?->stage;
                $processed = $this->communications->processMessage($profile, $email);
                $emailsProcessed++;
                if ($processed->detected_stage && $processed->detected_stage !== $beforeStage?->value) {
                    $stagesUpdated++;
                }
            }

            $pendingEmailReplies = CommunicationMessage::where('user_id', $user->id)
                ->where('channel', 'email')
                ->where('requires_reply', true)
                ->whereNull('replied_at')
                ->count();

            $steps[] = [
                'number' => 4,
                'name' => 'E-mails',
                'status' => 'completed',
                'detail' => "{$emailsProcessed} novo(s) e-mail(s) classificado(s); {$pendingEmailReplies} aguardando resposta.",
            ];

            // Etapa 5 — WhatsApp
            $unclassifiedWhatsapp = CommunicationMessage::where('user_id', $user->id)
                ->where('channel', 'whatsapp')
                ->whereNull('classification')
                ->get();

            foreach ($unclassifiedWhatsapp as $wa) {
                $beforeStage = $wa->application?->stage;
                $processed = $this->communications->processMessage($profile, $wa);
                $whatsappProcessed++;
                if ($processed->detected_stage && $processed->detected_stage !== $beforeStage?->value) {
                    $stagesUpdated++;
                }
            }

            $pendingWaReplies = CommunicationMessage::where('user_id', $user->id)
                ->where('channel', 'whatsapp')
                ->where('requires_reply', true)
                ->whereNull('replied_at')
                ->count();

            $steps[] = [
                'number' => 5,
                'name' => 'WhatsApp',
                'status' => 'completed',
                'detail' => "{$whatsappProcessed} mensagem(ns) processada(s); {$pendingWaReplies} pendência(s) de resposta.",
            ];

            // Etapa 6 — Atualização do painel e recomendações de perfil
            $recentOpps = JobOpportunity::where('user_id', $user->id)->latest()->limit(20)->get();
            $tips = $this->ai->generateProfileTips($profile, $recentOpps);
            $profile->update(['profile_improvement_tips' => $tips]);

            $steps[] = [
                'number' => 6,
                'name' => 'Atualização',
                'status' => 'completed',
                'detail' => "{$stagesUpdated} atualização(ões) de etapa no painel e recomendações de currículo recalculadas.",
            ];

            // Etapa 7 — Notificação / Resumo Diário
            $totalPendingApprovals = PendingApproval::where('user_id', $user->id)->where('status', 'pending')->count();
            $totalPendingReplies = $pendingEmailReplies + $pendingWaReplies;

            $summary = implode("\n", [
                'Resumo da Rotina Diária — '.now()->format('d/m/Y H:i'),
                "• Vagas novas encontradas: {$jobsFound}",
                "• Vagas analisadas pela IA: {$jobsAnalyzed}",
                "• Candidaturas realizadas: {$appsSubmitted}",
                "• Aprovações pendentes para sua atenção: {$totalPendingApprovals}",
                "• Mensagens que precisam de resposta: {$totalPendingReplies} ({$pendingEmailReplies} e-mail, {$pendingWaReplies} WhatsApp)",
                "• Atualizações de etapas no funil: {$stagesUpdated}",
            ]);

            $steps[] = [
                'number' => 7,
                'name' => 'Notificação',
                'status' => 'completed',
                'detail' => 'Resumo diário gerado e disponibilizado no painel.',
            ];

            $run->update([
                'status' => 'completed',
                'steps' => $steps,
                'summary' => $summary,
                'jobs_found' => $jobsFound,
                'jobs_analyzed' => $jobsAnalyzed,
                'applications_submitted' => $appsSubmitted,
                'approvals_created' => $approvalsCreated,
                'emails_processed' => $emailsProcessed,
                'whatsapp_processed' => $whatsappProcessed,
                'stages_updated' => $stagesUpdated,
                'finished_at' => now(),
            ]);

            AuditLog::record(
                userId: $user->id,
                actor: $trigger === 'scheduled' ? 'system' : 'user',
                action: 'routine.completed',
                description: "Rotina diária ({$trigger}) concluída: {$jobsFound} vagas novas, {$jobsAnalyzed} analisadas, {$appsSubmitted} candidaturas.",
                entityType: RoutineRun::class,
                entityId: $run->id
            );

            return $run->fresh();
        } catch (Throwable $e) {
            $run->update([
                'status' => 'failed',
                'steps' => $steps,
                'summary' => 'Erro na execução da rotina: '.$e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }
}
