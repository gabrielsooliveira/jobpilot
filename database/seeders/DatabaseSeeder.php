<?php

namespace Database\Seeders;

use App\Enums\ApplicationStage;
use App\Models\AuditLog;
use App\Models\CommunicationMessage;
use App\Models\JobApplication;
use App\Models\JobOpportunity;
use App\Models\JobPlatform;
use App\Models\PendingApproval;
use App\Models\RoutineRun;
use App\Services\AI\AiProviderService;
use App\Support\CurrentUser;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        // 1. Seed all platforms specified in Section 2.1 + official public APIs
        $platformsData = [
            [
                'slug' => 'linkedin',
                'name' => 'LinkedIn Jobs',
                'category' => 'manual_assistido',
                'integration_mode' => 'Importação por URL / JSON-LD + Alerta de E-mail (respeitando ToS)',
                'base_url' => 'https://www.linkedin.com/jobs',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'gupy',
                'name' => 'Gupy',
                'category' => 'site_carreiras',
                'integration_mode' => 'Portal de Carreiras / Importação estruturada + Acompanhamento via e-mail',
                'base_url' => 'https://portal.gupy.io',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'indeed',
                'name' => 'Indeed',
                'category' => 'manual_assistido',
                'integration_mode' => 'Importação por URL / Feeds autorizados',
                'base_url' => 'https://br.indeed.com',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'infojobs',
                'name' => 'InfoJobs',
                'category' => 'manual_assistido',
                'integration_mode' => 'Importação por URL + Acompanhamento de e-mails',
                'base_url' => 'https://www.infojobs.com.br',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'glassdoor',
                'name' => 'Glassdoor',
                'category' => 'manual_assistido',
                'integration_mode' => 'Importação por URL + Faixas salariais',
                'base_url' => 'https://www.glassdoor.com.br',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'catho',
                'name' => 'Catho',
                'category' => 'manual_assistido',
                'integration_mode' => 'Importação por URL + Monitoramento de retornos',
                'base_url' => 'https://www.catho.com.br',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'trabalha-brasil',
                'name' => 'Trabalha Brasil',
                'category' => 'manual_assistido',
                'integration_mode' => 'Importação por URL / Cadastro rápido',
                'base_url' => 'https://www.trabalhabrasil.com.br',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'company-careers',
                'name' => 'Sites de Carreiras',
                'category' => 'site_carreiras',
                'integration_mode' => 'Schema.org JobPosting (JSON-LD) / Greenhouse / Lever',
                'base_url' => null,
                'is_active' => true,
                'supports_auto_apply' => true,
            ],
            [
                'slug' => 'remotive',
                'name' => 'Remotive (API Pública)',
                'category' => 'feed_publico',
                'integration_mode' => 'API JSON Oficial Aberta (remotive.com/api/remote-jobs)',
                'base_url' => 'https://remotive.com',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
            [
                'slug' => 'arbeitnow',
                'name' => 'Arbeitnow (API Pública)',
                'category' => 'feed_publico',
                'integration_mode' => 'API JSON Oficial Aberta (arbeitnow.com/api/job-board-api)',
                'base_url' => 'https://www.arbeitnow.com',
                'is_active' => true,
                'supports_auto_apply' => false,
            ],
        ];

        $platforms = [];
        foreach ($platformsData as $pData) {
            $p = JobPlatform::updateOrCreate(['slug' => $pData['slug']], $pData);
            $platforms[$p->slug] = $p;
        }

        // Only seed demo records if no opportunities exist yet
        if (JobOpportunity::where('user_id', $user->id)->exists()) {
            return;
        }

        $ai = app(AiProviderService::class);

        $sampleJobs = [
            [
                'platform' => 'linkedin',
                'title' => 'Engenheiro de Software Full Stack Sênior (Laravel + React)',
                'company' => 'Nubank Partner Labs',
                'location' => 'São Paulo, SP (Remoto)',
                'work_model' => 'remoto',
                'contract_type' => 'CLT',
                'salary_min' => 15000,
                'salary_max' => 19500,
                'url' => 'https://www.linkedin.com/jobs/view/jobpilot-demo-1',
                'description' => 'Buscamos pessoa engenheira full stack sênior para atuar na evolução de plataforma financeira construída com PHP, Laravel, React, TypeScript, MySQL, Redis e testes automatizados.',
                'requirements' => ['PHP', 'Laravel', 'React', 'TypeScript', 'MySQL', 'Redis', 'Testes automatizados', 'Docker'],
                'stage' => ApplicationStage::EntrevistaAgendada,
                'recruiter_name' => 'Mariana Costa',
                'recruiter_email' => 'mariana.costa@nubanklabs.example.com',
                'next_step_at' => now()->addDays(2)->setHour(14)->setMinute(0),
                'next_step_description' => 'Entrevista técnica por vídeo com Tech Lead',
                'days_ago' => 5,
            ],
            [
                'platform' => 'gupy',
                'title' => 'Desenvolvedor Backend Sênior PHP / Laravel',
                'company' => 'FinFlow Pagamentos',
                'location' => 'Remoto — Brasil',
                'work_model' => 'remoto',
                'contract_type' => 'CLT',
                'salary_min' => 13500,
                'salary_max' => 16500,
                'url' => 'https://finflow.gupy.io/jobs/jobpilot-demo-2',
                'description' => 'Desenvolvimento de APIs de alta disponibilidade em Laravel, filas com Redis, PostgreSQL, Docker e boas práticas de arquitetura limpa.',
                'requirements' => ['PHP', 'Laravel', 'PostgreSQL', 'Redis', 'Docker', 'REST', 'AWS'],
                'stage' => ApplicationStage::TesteTecnico,
                'recruiter_name' => 'Lucas Mendes',
                'recruiter_email' => 'lucas.mendes@finflow.example.com',
                'recruiter_phone' => '+55 11 99812-4401',
                'next_step_at' => now()->addDays(3)->setHour(18)->setMinute(0),
                'next_step_description' => 'Entrega do desafio técnico de API de conciliação',
                'days_ago' => 7,
            ],
            [
                'platform' => 'company-careers',
                'title' => 'Tech Lead Full Stack (PHP, React & Arquitetura Cloud)',
                'company' => 'VeloCloud Brasil',
                'location' => 'Híbrido — São Paulo, SP',
                'work_model' => 'hibrido',
                'contract_type' => 'PJ',
                'salary_min' => 17000,
                'salary_max' => 21000,
                'url' => 'https://careers.velocloud.example.com/jobs/tech-lead-fullstack',
                'description' => 'Liderança técnica de squad de produto digital usando Laravel, React, TypeScript, Docker, Kubernetes e CI/CD.',
                'requirements' => ['PHP', 'Laravel', 'React', 'TypeScript', 'Docker', 'Kubernetes', 'Liderança', 'CI/CD'],
                'stage' => ApplicationStage::EntrevistaGestor,
                'recruiter_name' => 'Fernanda Lima',
                'recruiter_email' => 'fernanda@velocloud.example.com',
                'next_step_at' => now()->addDays(1)->setHour(10)->setMinute(30),
                'next_step_description' => 'Conversa final com Head de Engenharia',
                'days_ago' => 9,
            ],
            [
                'platform' => 'indeed',
                'title' => 'Desenvolvedor Full Stack Laravel + TypeScript',
                'company' => 'SaúdeConecta Tech',
                'location' => 'Remoto — Brasil',
                'work_model' => 'remoto',
                'contract_type' => 'CLT',
                'salary_min' => 12500,
                'salary_max' => 15000,
                'url' => 'https://br.indeed.com/viewjob?jk=jobpilot-demo-4',
                'description' => 'Construção de portal de telemedicina com Laravel, React, Tailwind CSS, MySQL e integração com APIs de mensageria.',
                'requirements' => ['PHP', 'Laravel', 'React', 'TypeScript', 'Tailwind', 'MySQL', 'Git'],
                'stage' => ApplicationStage::CandidaturaPendente,
                'days_ago' => 1,
            ],
            [
                'platform' => 'glassdoor',
                'title' => 'Senior Backend Engineer (Laravel / Microservices)',
                'company' => 'LogiTrack América Latina',
                'location' => 'Remoto — LATAM',
                'work_model' => 'remoto',
                'contract_type' => 'PJ',
                'salary_min' => 14000,
                'salary_max' => 18500,
                'url' => 'https://www.glassdoor.com.br/job-listing/jobpilot-demo-5',
                'description' => 'Atuação em plataforma logística de rastreamento em tempo real com PHP, Laravel, PostgreSQL, Redis, Docker e GraphQL. Requer disponibilidade para viagens pontuais.',
                'requirements' => ['PHP', 'Laravel', 'PostgreSQL', 'Redis', 'Docker', 'GraphQL', 'Inglês'],
                'stage' => ApplicationStage::VagaAnalisada,
                'days_ago' => 1,
            ],
            [
                'platform' => 'infojobs',
                'title' => 'Desenvolvedor PHP Pleno/Sênior',
                'company' => 'EduPrime Sistemas',
                'location' => 'Curitiba, PR (Remoto)',
                'work_model' => 'remoto',
                'contract_type' => 'CLT',
                'salary_min' => 11500,
                'salary_max' => 14000,
                'url' => 'https://www.infojobs.com.br/vaga-jobpilot-demo-6',
                'description' => 'Manutenção evolutiva e novos módulos em plataforma EAD utilizando Laravel, MySQL, Redis e React.',
                'requirements' => ['PHP', 'Laravel', 'MySQL', 'Redis', 'React', 'REST'],
                'stage' => ApplicationStage::EmAnalise,
                'days_ago' => 4,
            ],
            [
                'platform' => 'catho',
                'title' => 'Engenheiro de Software Full Stack (Node.js / React)',
                'company' => 'Mercato Digital',
                'location' => 'São Paulo, SP (Presencial)',
                'work_model' => 'presencial',
                'contract_type' => 'CLT',
                'salary_min' => 10000,
                'salary_max' => 13000,
                'url' => 'https://www.catho.com.br/vagas/jobpilot-demo-7',
                'description' => 'Desenvolvimento de e-commerce com Node.js, Next.js, TypeScript, GraphQL, AWS e MongoDB.',
                'requirements' => ['Node.js', 'Next.js', 'TypeScript', 'GraphQL', 'AWS', 'MongoDB'],
                'stage' => ApplicationStage::CurriculoRecebido,
                'days_ago' => 3,
            ],
            [
                'platform' => 'trabalha-brasil',
                'title' => 'Especialista Backend Python / FastAPI',
                'company' => 'DataPulse Analytics',
                'location' => 'Belo Horizonte, MG (Híbrido)',
                'work_model' => 'hibrido',
                'contract_type' => 'CLT',
                'salary_min' => 13000,
                'salary_max' => 15500,
                'url' => 'https://www.trabalhabrasil.com.br/vaga-jobpilot-demo-8',
                'description' => 'Pipelines de dados e microsserviços em Python, FastAPI, Spark, Airflow e Kubernetes.',
                'requirements' => ['Python', 'FastAPI', 'Kubernetes', 'PostgreSQL', 'AWS'],
                'stage' => ApplicationStage::VagaAnalisada,
                'days_ago' => 2,
            ],
        ];

        $createdApplications = [];

        foreach ($sampleJobs as $item) {
            $platform = $platforms[$item['platform']] ?? null;
            $opp = JobOpportunity::create([
                'user_id' => $user->id,
                'job_platform_id' => $platform?->id,
                'fingerprint' => JobOpportunity::makeFingerprint($item['company'], $item['title'], $item['url']),
                'title' => $item['title'],
                'company' => $item['company'],
                'location' => $item['location'],
                'work_model' => $item['work_model'],
                'contract_type' => $item['contract_type'],
                'salary_min' => $item['salary_min'],
                'salary_max' => $item['salary_max'],
                'url' => $item['url'],
                'description' => $item['description'],
                'requirements' => $item['requirements'],
                'posted_at' => now()->subDays($item['days_ago']),
            ]);

            $analysis = $ai->analyzeJob($profile, $opp);
            $opp->update([
                'compatibility_score' => $analysis['compatibility_score'],
                'adherence_level' => $analysis['adherence_level'],
                'matched_skills' => $analysis['matched_skills'],
                'missing_skills' => $analysis['missing_skills'],
                'recommendation_reason' => $analysis['recommendation_reason'],
                'analyzed_at' => now()->subDays($item['days_ago'])->addMinutes(15),
                'analysis_provider' => 'local',
            ]);

            $targetStage = $item['stage'];
            $app = JobApplication::create([
                'user_id' => $user->id,
                'job_opportunity_id' => $opp->id,
                'stage' => $targetStage,
                'applied_at' => $targetStage->isSubmitted() ? now()->subDays($item['days_ago'])->addHours(2) : null,
                'submission_mode' => $targetStage->isSubmitted() ? 'semiautomatico' : 'assistido',
                'recruiter_name' => $item['recruiter_name'] ?? null,
                'recruiter_email' => $item['recruiter_email'] ?? null,
                'recruiter_phone' => $item['recruiter_phone'] ?? null,
                'next_step_at' => $item['next_step_at'] ?? null,
                'next_step_description' => $item['next_step_description'] ?? null,
                'last_activity_at' => now()->subHours(rand(2, 36)),
            ]);

            // Build realistic stage progression history
            $trail = [ApplicationStage::VagaIdentificada, ApplicationStage::VagaAnalisada];
            if ($targetStage->order() >= ApplicationStage::CandidaturaRealizada->order()) {
                $trail[] = ApplicationStage::CandidaturaRealizada;
            }
            if (! in_array($targetStage, $trail, true)) {
                $trail[] = $targetStage;
            }

            $prev = null;
            foreach ($trail as $idx => $st) {
                $app->stageHistories()->create([
                    'from_stage' => $prev?->value,
                    'to_stage' => $st->value,
                    'actor' => $idx === 0 || $idx === 1 ? 'agent' : 'email_monitor',
                    'reason' => match ($st) {
                        ApplicationStage::VagaIdentificada => 'Vaga mapeada automaticamente em '.($platform?->name ?? 'plataforma'),
                        ApplicationStage::VagaAnalisada => "Análise IA concluída com {$opp->compatibility_score}% de aderência",
                        ApplicationStage::CandidaturaPendente => 'Rascunho pronto aguardando autorização do usuário',
                        ApplicationStage::CandidaturaRealizada => 'Candidatura enviada com dados verificados do perfil',
                        ApplicationStage::EntrevistaAgendada => 'Convite de entrevista identificado via monitoramento de e-mail',
                        ApplicationStage::TesteTecnico => 'Desafio técnico identificado via WhatsApp do recrutador',
                        ApplicationStage::EntrevistaGestor => 'Avanço para entrevista final com gestor detectado',
                        default => 'Etapa atualizada pelo agente',
                    },
                    'created_at' => now()->subDays($item['days_ago'])->addHours($idx * 4),
                ]);
                $prev = $st;
            }

            $createdApplications[$item['company']] = $app;
        }

        // 2. Seed sample Email & WhatsApp messages with AI summaries and suggested replies
        $nubankApp = $createdApplications['Nubank Partner Labs'] ?? null;
        $finflowApp = $createdApplications['FinFlow Pagamentos'] ?? null;
        $eduApp = $createdApplications['EduPrime Sistemas'] ?? null;
        $saudeApp = $createdApplications['SaúdeConecta Tech'] ?? null;

        $emailMsg = CommunicationMessage::create([
            'user_id' => $user->id,
            'job_application_id' => $nubankApp?->id,
            'channel' => 'email',
            'direction' => 'inbound',
            'sender_name' => 'Mariana Costa — Talent Acquisition',
            'sender_contact' => 'mariana.costa@nubanklabs.example.com',
            'subject' => 'Convite para Entrevista Técnica — Engenheiro Full Stack Sênior',
            'body' => "Olá Gabriel,\n\nAdoramos seu perfil para a vaga de Engenheiro Full Stack Sênior (Laravel + React). Gostaríamos de agendar uma entrevista técnica de 45 minutos com nosso Tech Lead nesta quinta-feira às 14h. Esse horário funciona para você?\n\nAbs,\nMariana",
            'classification' => 'convite_entrevista',
            'ai_summary' => 'Convite para entrevista técnica (45 min) na quinta-feira às 14h aguardando confirmação de horário.',
            'suggested_reply' => 'Olá Mariana! Muito obrigado pelo retorno e pelo convite. Confirmo disponibilidade para a entrevista técnica na quinta-feira às 14h. Aguardo o link da reunião. Atenciosamente, Gabriel Oliveira.',
            'requires_reply' => true,
            'detected_stage' => ApplicationStage::EntrevistaAgendada->value,
            'received_at' => now()->subHours(3),
        ]);

        $waMsg = CommunicationMessage::create([
            'user_id' => $user->id,
            'job_application_id' => $finflowApp?->id,
            'channel' => 'whatsapp',
            'direction' => 'inbound',
            'sender_name' => 'Lucas Mendes (FinFlow RH)',
            'sender_contact' => '+55 11 99812-4401',
            'subject' => null,
            'body' => 'Oi Gabriel, tudo bem? Aqui é o Lucas da FinFlow! Acabei de enviar por e-mail o link do teste técnico de Laravel. Você consegue entregar até sexta-feira às 18h?',
            'classification' => 'teste_tecnico',
            'ai_summary' => 'Recrutador da FinFlow confirmou envio do teste técnico e perguntou se o prazo de sexta-feira às 18h está OK.',
            'suggested_reply' => 'Oi Lucas, tudo ótimo! Recebi sim o teste técnico da FinFlow e consigo entregar até sexta-feira às 18h tranquilamente. Qualquer dúvida te chamo por aqui. Obrigado!',
            'requires_reply' => true,
            'detected_stage' => ApplicationStage::TesteTecnico->value,
            'received_at' => now()->subHours(1),
        ]);

        CommunicationMessage::create([
            'user_id' => $user->id,
            'job_application_id' => $eduApp?->id,
            'channel' => 'email',
            'direction' => 'inbound',
            'sender_name' => 'Recrutamento EduPrime',
            'sender_contact' => 'rh@eduprime.example.com',
            'subject' => 'Recebemos sua candidatura — Desenvolvedor PHP Pleno/Sênior',
            'body' => 'Olá Gabriel, confirmamos o recebimento do seu currículo para a vaga de Desenvolvedor PHP Pleno/Sênior. Nosso time está em análise e retornaremos em breve.',
            'classification' => 'confirmacao_candidatura',
            'ai_summary' => 'Confirmação automática de recebimento de currículo na EduPrime.',
            'requires_reply' => false,
            'detected_stage' => ApplicationStage::EmAnalise->value,
            'received_at' => now()->subDays(2),
            'read_at' => now()->subDays(2),
        ]);

        // 3. Seed Pending Approvals (Semi-automatic application + WhatsApp reply + Email reply)
        if ($saudeApp) {
            PendingApproval::create([
                'user_id' => $user->id,
                'type' => 'application_submit',
                'status' => 'pending',
                'title' => 'Aprovar candidatura: Desenvolvedor Full Stack Laravel + TypeScript — SaúdeConecta Tech',
                'description' => 'Compatibilidade alta. Formulário preenchido apenas com dados confirmados do perfil. Aguardando sua autorização para registrar candidatura.',
                'job_application_id' => $saudeApp->id,
                'payload' => [
                    'compatibility_score' => $saudeApp->opportunity->compatibility_score,
                    'job_url' => $saudeApp->opportunity->url,
                    'form_payload' => [
                        'nome_completo' => $user->name,
                        'email' => $user->email,
                        'titulo_profissional' => $profile->headline,
                        'pretensao_salarial' => 'R$ 12.000 - R$ 18.000',
                        'modelo_trabalho' => 'remoto, hibrido',
                    ],
                ],
            ]);
        }

        PendingApproval::create([
            'user_id' => $user->id,
            'type' => 'reply_message',
            'status' => 'pending',
            'title' => 'Responder WhatsApp: Lucas Mendes (FinFlow RH)',
            'description' => $waMsg->ai_summary,
            'job_application_id' => $finflowApp?->id,
            'communication_message_id' => $waMsg->id,
            'payload' => [
                'channel' => 'whatsapp',
                'sender_contact' => $waMsg->sender_contact,
                'suggested_reply' => $waMsg->suggested_reply,
            ],
        ]);

        PendingApproval::create([
            'user_id' => $user->id,
            'type' => 'reply_message',
            'status' => 'pending',
            'title' => 'Responder E-mail: Mariana Costa — Talent Acquisition',
            'description' => $emailMsg->ai_summary,
            'job_application_id' => $nubankApp?->id,
            'communication_message_id' => $emailMsg->id,
            'payload' => [
                'channel' => 'email',
                'sender_contact' => $emailMsg->sender_contact,
                'suggested_reply' => $emailMsg->suggested_reply,
            ],
        ]);

        // 4. Refresh profile tips & seed initial daily routine run
        $tips = $ai->generateProfileTips($profile, JobOpportunity::where('user_id', $user->id)->get());
        $profile->update(['profile_improvement_tips' => $tips]);

        RoutineRun::create([
            'user_id' => $user->id,
            'trigger' => 'scheduled',
            'status' => 'completed',
            'jobs_found' => 8,
            'jobs_analyzed' => 8,
            'applications_submitted' => 5,
            'approvals_created' => 3,
            'emails_processed' => 2,
            'whatsapp_processed' => 1,
            'stages_updated' => 6,
            'steps' => [
                ['number' => 1, 'name' => 'Busca', 'status' => 'completed', 'detail' => '8 oportunidades mapeadas nas plataformas integradas.'],
                ['number' => 2, 'name' => 'Análise', 'status' => 'completed', 'detail' => '8 vagas comparadas ao perfil profissional verificado.'],
                ['number' => 3, 'name' => 'Candidaturas', 'status' => 'completed', 'detail' => 'Modo Semiautomático: 1 rascunho preparado aguardando aprovação.'],
                ['number' => 4, 'name' => 'E-mails', 'status' => 'completed', 'detail' => '2 e-mails classificados; 1 convite de entrevista requer resposta.'],
                ['number' => 5, 'name' => 'WhatsApp', 'status' => 'completed', 'detail' => '1 mensagem de recrutador identificada; sugestão de resposta pronta.'],
                ['number' => 6, 'name' => 'Atualização', 'status' => 'completed', 'detail' => 'Painel de 12 etapas e recomendações de perfil atualizados.'],
                ['number' => 7, 'name' => 'Notificação', 'status' => 'completed', 'detail' => 'Resumo diário publicado com pendências priorizadas.'],
            ],
            'summary' => "Resumo da Rotina Diária — ".now()->format('d/m/Y 08:00')."\n• Vagas mapeadas: 8 (6 com alta compatibilidade)\n• Entrevistas e testes ativos: 3 processos avançados\n• Ações que precisam da sua atenção: 3 aprovações pendentes (1 candidatura, 1 e-mail, 1 WhatsApp)",
            'started_at' => now()->setHour(8)->setMinute(0),
            'finished_at' => now()->setHour(8)->setMinute(1),
        ]);

        AuditLog::record(
            userId: $user->id,
            actor: 'system',
            action: 'system.initialized',
            description: 'Ambiente inicial do JobPilot configurado com 10 plataformas e dados demonstrativos.',
        );
    }
}
