<?php

namespace Tests\Feature;

use App\Enums\ApplicationStage;
use App\Models\AuditLog;
use App\Models\JobOpportunity;
use App\Models\PendingApproval;
use App\Models\RoutineRun;
use App\Support\CurrentUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobPilotCoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_all_main_pages_render_successfully(): void
    {
        $this->seed();

        foreach (['/', '/vagas', '/candidaturas', '/aprovacoes', '/comunicacoes', '/rotina', '/configuracoes'] as $uri) {
            $response = $this->get($uri);
            $response->assertStatus(200);
        }
    }

    public function test_job_creation_runs_ai_analysis_and_prevents_duplicates(): void
    {
        $this->seed();

        $payload = [
            'title' => 'Engenheiro Laravel Sênior',
            'company' => 'Acme Tech Brasil',
            'location' => 'Remoto',
            'work_model' => 'remoto',
            'contract_type' => 'CLT',
            'salary_min' => 14000,
            'salary_max' => 17000,
            'url' => 'https://careers.acmetech.example.com/jobs/laravel-sr',
            'description' => 'Buscamos dev experiente em PHP, Laravel, React, TypeScript, MySQL e Redis.',
            'requirements_text' => 'PHP, Laravel, React, TypeScript, MySQL, Kubernetes',
        ];

        $this->post('/vagas', $payload)->assertRedirect();

        $opp = JobOpportunity::where('company', 'Acme Tech Brasil')->first();
        $this->assertNotNull($opp);
        $this->assertNotNull($opp->compatibility_score);
        $this->assertGreaterThanOrEqual(70, $opp->compatibility_score);
        $this->assertContains('Laravel', $opp->matched_skills);
        $this->assertContains('Kubernetes', $opp->missing_skills);
        $this->assertSame(ApplicationStage::VagaAnalisada, $opp->application->stage);

        // Posting the exact same job URL must not duplicate
        $countBefore = JobOpportunity::where('company', 'Acme Tech Brasil')->count();
        $this->post('/vagas', $payload)->assertRedirect();
        $this->assertSame($countBefore, JobOpportunity::where('company', 'Acme Tech Brasil')->count());
    }

    public function test_semiautomatic_application_creates_approval_and_submits_on_approval(): void
    {
        $this->seed();
        $user = CurrentUser::resolve();
        $user->candidateProfile->update(['autonomy_mode' => 'semiautomatico']);

        $opp = JobOpportunity::whereHas('application', fn ($q) => $q->where('stage', ApplicationStage::VagaAnalisada->value))
            ->firstOrFail();

        $this->post("/vagas/{$opp->id}/candidatar")->assertRedirect();

        $app = $opp->application->fresh();
        $this->assertSame(ApplicationStage::CandidaturaPendente, $app->stage);

        $approval = PendingApproval::where('job_application_id', $app->id)->where('status', 'pending')->first();
        $this->assertNotNull($approval);

        // Approve the pending request
        $this->post("/aprovacoes/{$approval->id}/aprovar")->assertRedirect();

        $this->assertSame(ApplicationStage::CandidaturaRealizada, $app->fresh()->stage);
        $this->assertSame('approved', $approval->fresh()->status);
    }

    public function test_email_and_whatsapp_webhooks_classify_update_stage_and_require_reply_approval(): void
    {
        $this->seed();

        $opp = JobOpportunity::where('company', 'EduPrime Sistemas')->firstOrFail();

        // Inbound email inviting to interview
        $emailRes = $this->postJson('/api/webhooks/email', [
            'sender_name' => 'Ana RH EduPrime',
            'sender_email' => 'ana@eduprime.example.com',
            'subject' => 'Convite para entrevista — EduPrime Sistemas',
            'body' => 'Olá! Gostaríamos de agendar uma entrevista técnica amanhã às 15h. Pode confirmar disponibilidade?',
        ]);

        $emailRes->assertStatus(201)
            ->assertJson([
                'classification' => 'convite_entrevista',
                'requires_reply' => true,
                'detected_stage' => 'entrevista_agendada',
            ]);

        $this->assertSame(ApplicationStage::EntrevistaAgendada, $opp->application->fresh()->stage);

        // Inbound WhatsApp webhook in Meta Cloud API format
        $waRes = $this->postJson('/api/webhooks/whatsapp', [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'contacts' => [['wa_id' => '5511999990000', 'profile' => ['name' => 'Recrutador EduPrime']]],
                        'messages' => [[
                            'id' => 'wamid.test123',
                            'from' => '5511999990000',
                            'text' => ['body' => 'Oi! Aqui da EduPrime Sistemas, você foi aprovado para a etapa final com o gestor!'],
                        ]],
                    ],
                ]],
            ]],
        ]);

        $waRes->assertStatus(200);
        $this->assertNotEmpty($waRes->json('processed_ids'));
    }

    public function test_daily_routine_command_and_lgpd_export_work(): void
    {
        $this->seed();

        $this->artisan('jobpilot:daily-routine', ['--no-sync' => true])
            ->assertExitCode(0);

        $latestRun = RoutineRun::latest('id')->first();
        $this->assertNotNull($latestRun);
        $this->assertSame('completed', $latestRun->status);
        $this->assertCount(7, $latestRun->steps);

        $export = $this->get('/configuracoes/lgpd/exportar');
        $export->assertStatus(200);
        $this->assertTrue(AuditLog::where('action', 'lgpd.exported')->exists());
    }
}
