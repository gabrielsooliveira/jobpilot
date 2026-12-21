<?php

namespace App\Services\AI;

use App\Enums\ApplicationStage;
use App\Enums\MessageClassification;
use App\Models\CandidateProfile;
use App\Models\CommunicationMessage;
use App\Models\JobApplication;
use App\Models\JobOpportunity;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiProviderService
{
    /**
     * Compare a job opportunity with the candidate's verified profile.
     * Strictly uses only verified profile facts; falls back gracefully to deterministic local analysis.
     *
     * @return array{
     *     compatibility_score: int,
     *     adherence_level: string,
     *     matched_skills: array<int, string>,
     *     missing_skills: array<int, string>,
     *     recommendation_reason: string,
     *     provider: string
     * }
     */
    public function analyzeJob(CandidateProfile $profile, JobOpportunity $opportunity): array
    {
        $provider = $profile->ai_provider ?: 'local';

        if ($provider !== 'local' && $this->hasCredentials($profile)) {
            try {
                $prompt = $this->buildJobAnalysisPrompt($profile, $opportunity);
                $raw = $this->callExternalProvider($profile, $prompt);
                $parsed = $this->extractJson($raw);

                if ($parsed && isset($parsed['compatibility_score'])) {
                    $score = max(0, min(100, (int) $parsed['compatibility_score']));

                    return [
                        'compatibility_score' => $score,
                        'adherence_level' => $this->scoreToAdherence($score),
                        'matched_skills' => array_values(array_map('strval', (array) ($parsed['matched_skills'] ?? []))),
                        'missing_skills' => array_values(array_map('strval', (array) ($parsed['missing_skills'] ?? []))),
                        'recommendation_reason' => (string) ($parsed['recommendation_reason'] ?? 'Análise gerada por IA com base no perfil confirmado.'),
                        'provider' => $provider,
                    ];
                }
            } catch (Throwable $e) {
                Log::warning('AI external provider failed during job analysis, falling back to local analyzer.', [
                    'provider' => $provider,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $this->analyzeJobLocally($profile, $opportunity);
    }

    /**
     * Classify an inbound email or WhatsApp message and suggest a truthful reply.
     *
     * @return array{
     *     classification: MessageClassification,
     *     ai_summary: string,
     *     requires_reply: bool,
     *     suggested_reply: ?string,
     *     detected_stage: ?ApplicationStage
     * }
     */
    public function classifyMessage(
        CandidateProfile $profile,
        CommunicationMessage $message,
        ?JobApplication $application = null
    ): array {
        $provider = $profile->ai_provider ?: 'local';

        if ($provider !== 'local' && $this->hasCredentials($profile)) {
            try {
                $prompt = $this->buildMessagePrompt($profile, $message, $application);
                $raw = $this->callExternalProvider($profile, $prompt);
                $parsed = $this->extractJson($raw);

                if ($parsed && isset($parsed['classification'])) {
                    $classification = MessageClassification::tryFrom((string) $parsed['classification'])
                        ?? MessageClassification::Outro;
                    $detectedStage = isset($parsed['detected_stage']) && is_string($parsed['detected_stage'])
                        ? ApplicationStage::tryFrom($parsed['detected_stage'])
                        : $classification->suggestedStage();

                    return [
                        'classification' => $classification,
                        'ai_summary' => (string) ($parsed['ai_summary'] ?? ''),
                        'requires_reply' => (bool) ($parsed['requires_reply'] ?? false),
                        'suggested_reply' => isset($parsed['suggested_reply']) ? (string) $parsed['suggested_reply'] : null,
                        'detected_stage' => $detectedStage,
                    ];
                }
            } catch (Throwable $e) {
                Log::warning('AI external provider failed during message classification, falling back to local analyzer.', [
                    'provider' => $provider,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $this->classifyMessageLocally($profile, $message, $application);
    }

    /**
     * Recommend resume and profile improvements based on recurring missing skills.
     *
     * @param  Collection<int, JobOpportunity>  $opportunities
     * @return array<int, string>
     */
    public function generateProfileTips(CandidateProfile $profile, Collection $opportunities): array
    {
        $tips = [];
        $missingFrequency = [];

        foreach ($opportunities as $opp) {
            foreach ((array) $opp->missing_skills as $skill) {
                $key = trim((string) $skill);
                if ($key !== '') {
                    $missingFrequency[$key] = ($missingFrequency[$key] ?? 0) + 1;
                }
            }
        }

        arsort($missingFrequency);
        $topMissing = array_slice(array_keys($missingFrequency), 0, 3);

        if ($topMissing !== []) {
            $tips[] = 'Requisitos mais recorrentes nas vagas analisadas que ainda não constam no perfil: '.implode(', ', $topMissing).'. Se você já possui experiência real com algum deles, adicione ao seu perfil.';
        }

        if (empty($profile->resume_text) && empty($profile->resume_path)) {
            $tips[] = 'Adicione o texto ou arquivo do seu currículo para aumentar a precisão da comparação automática com descrições de vagas.';
        }

        if (count($profile->experiences ?? []) < 2) {
            $tips[] = 'Detalhe mais experiências anteriores com resultados mensuráveis para enriquecer justificativas e respostas de candidatura.';
        }

        if (empty($profile->linkedin_url) && empty($profile->portfolio_url) && empty($profile->github_url)) {
            $tips[] = 'Inclua links verificados de LinkedIn, GitHub ou portfólio para preenchimento automático em formulários.';
        }

        if ($tips === []) {
            $tips[] = 'Seu perfil está bem estruturado e consistente com as vagas monitoradas. Revise sua pretensão salarial e disponibilidade periodicamente.';
        }

        return $tips;
    }

    /**
     * Deterministic local compatibility engine using exclusively verified profile data.
     */
    private function analyzeJobLocally(CandidateProfile $profile, JobOpportunity $opportunity): array
    {
        $haystack = mb_strtolower(
            $opportunity->title.' '.$opportunity->description.' '.implode(' ', (array) $opportunity->requirements)
        );

        $candidateSkills = $profile->allSkills();
        $requirements = array_values(array_filter(array_map('trim', (array) $opportunity->requirements)));

        if ($requirements === []) {
            $requirements = $this->extractKeywordsFromText($haystack);
        }

        $matched = [];
        $missing = [];

        // Check each explicit requirement against candidate skills & verified resume text
        $profileCorpus = mb_strtolower(
            implode(' ', $candidateSkills).' '.
            ($profile->headline ?? '').' '.
            ($profile->summary ?? '').' '.
            ($profile->resume_text ?? '').' '.
            json_encode($profile->experiences ?? [])
        );

        foreach ($requirements as $req) {
            $reqLower = mb_strtolower($req);
            if ($reqLower !== '' && str_contains($profileCorpus, $reqLower)) {
                $matched[] = $req;
            } else {
                $missing[] = $req;
            }
        }

        // Also reward candidate skills explicitly mentioned in the job text
        foreach ($candidateSkills as $skill) {
            $skillLower = mb_strtolower(trim($skill));
            if ($skillLower !== '' && str_contains($haystack, $skillLower)) {
                $alreadyMatched = array_filter($matched, fn ($m) => mb_strtolower($m) === $skillLower);
                if ($alreadyMatched === []) {
                    $matched[] = $skill;
                }
            }
        }

        $matched = array_values(array_unique($matched));
        $missing = array_values(array_unique($missing));

        // 1. Skill score (up to 55 pts)
        $totalEvaluated = count($matched) + count($missing);
        $skillScore = $totalEvaluated > 0
            ? (int) round((count($matched) / $totalEvaluated) * 55)
            : 30;

        // 2. Role alignment (up to 20 pts)
        $roleScore = 8;
        $titleLower = mb_strtolower($opportunity->title);
        foreach ((array) $profile->target_roles as $targetRole) {
            $targetLower = mb_strtolower(trim((string) $targetRole));
            if ($targetLower === '') {
                continue;
            }
            if (str_contains($titleLower, $targetLower) || str_contains($targetLower, $titleLower)) {
                $roleScore = 20;
                break;
            }
            $words = array_filter(explode(' ', $targetLower), fn ($w) => mb_strlen($w) >= 3);
            $hits = 0;
            foreach ($words as $w) {
                if (str_contains($titleLower, $w)) {
                    $hits++;
                }
            }
            if ($words !== [] && $hits > 0) {
                $roleScore = max($roleScore, (int) round(($hits / count($words)) * 18));
            }
        }

        // 3. Work model & location alignment (up to 15 pts)
        $locationScore = 8;
        $preferredModels = array_map('mb_strtolower', (array) $profile->work_models);
        if ($opportunity->work_model && in_array(mb_strtolower($opportunity->work_model), $preferredModels, true)) {
            $locationScore += 5;
        }
        $oppLocation = mb_strtolower((string) $opportunity->location);
        foreach ((array) $profile->preferred_locations as $loc) {
            if ($loc && str_contains($oppLocation, mb_strtolower((string) $loc))) {
                $locationScore += 2;
                break;
            }
        }
        $locationScore = min(15, $locationScore);

        // 4. Contract & salary alignment (up to 10 pts)
        $termsScore = 5;
        $preferredContracts = array_map('mb_strtolower', (array) $profile->contract_types);
        if ($opportunity->contract_type && in_array(mb_strtolower($opportunity->contract_type), $preferredContracts, true)) {
            $termsScore += 3;
        }
        if ($opportunity->salary_max && $profile->desired_salary_min) {
            if ($opportunity->salary_max >= $profile->desired_salary_min) {
                $termsScore += 2;
            } else {
                $termsScore -= 3;
            }
        }
        $termsScore = max(0, min(10, $termsScore));

        $score = max(10, min(99, $skillScore + $roleScore + $locationScore + $termsScore));
        $adherence = $this->scoreToAdherence($score);

        $reasonParts = [];
        if ($matched !== []) {
            $reasonParts[] = 'Atende '.count($matched).' requisito(s) do perfil ('.implode(', ', array_slice($matched, 0, 5)).')';
        }
        if ($missing !== []) {
            $reasonParts[] = 'lacunas identificadas em '.implode(', ', array_slice($missing, 0, 3));
        }
        if ($opportunity->work_model) {
            $reasonParts[] = 'modelo '.$opportunity->work_model.' ('.$opportunity->contract_type.')';
        }

        $prefix = match ($adherence) {
            'alta' => 'Alta aderência recomendada para candidatura prioritária: ',
            'media' => 'Boa aderência parcial — vale revisar requisitos antes de enviar: ',
            default => 'Baixa aderência ao perfil atual: ',
        };

        return [
            'compatibility_score' => $score,
            'adherence_level' => $adherence,
            'matched_skills' => array_slice($matched, 0, 12),
            'missing_skills' => array_slice($missing, 0, 8),
            'recommendation_reason' => $prefix.implode('; ', $reasonParts).'.',
            'provider' => 'local',
        ];
    }

    private function classifyMessageLocally(
        CandidateProfile $profile,
        CommunicationMessage $message,
        ?JobApplication $application = null
    ): array {
        $text = mb_strtolower(($message->subject ?? '').' '.$message->body);
        $candidateName = $profile->user?->name ?? 'Candidato';
        $company = $application?->opportunity?->company ?? $message->sender_name ?? 'a equipe';

        if (preg_match('/(aprovad[oa]|proposta|carta oferta|offer|bem-vind[oa]|selecionad[oa])/u', $text)) {
            return [
                'classification' => MessageClassification::Aprovacao,
                'ai_summary' => 'Mensagem indicando aprovação ou envio de proposta no processo seletivo.',
                'requires_reply' => true,
                'suggested_reply' => "Olá! Muito obrigado(a) pela ótima notícia e pelo retorno de {$company}. Tenho grande interesse em seguir com os próximos passos. Podemos alinhar os detalhes?",
                'detected_stage' => ApplicationStage::Aprovado,
            ];
        }

        if (preg_match('/(reprovad[oa]|não seguiremos|nao seguiremos|outro candidato|encerramos sua participação|infelizmente|não avançou|nao avancou)/u', $text)) {
            return [
                'classification' => MessageClassification::Reprovacao,
                'ai_summary' => 'Retorno informando que a candidatura não avançou para a próxima etapa.',
                'requires_reply' => false,
                'suggested_reply' => null,
                'detected_stage' => ApplicationStage::Reprovado,
            ];
        }

        if (preg_match('/(entrevista com gestor|entrevista final|tech lead|head de|gerente|liderança)/u', $text)) {
            return [
                'classification' => MessageClassification::ConviteEntrevista,
                'ai_summary' => 'Convite para entrevista com gestor ou liderança técnica.',
                'requires_reply' => true,
                'suggested_reply' => "Olá! Agradeço o retorno de {$company}. Tenho disponibilidade para a entrevista com o gestor. Pode me confirmar os melhores horários e o link da reunião?",
                'detected_stage' => ApplicationStage::EntrevistaGestor,
            ];
        }

        if (preg_match('/(entrevista|bate-papo|conversa|agendar|horário|disponibilidade|meet|zoom|teams)/u', $text)) {
            return [
                'classification' => MessageClassification::ConviteEntrevista,
                'ai_summary' => 'Convite ou solicitação de disponibilidade para entrevista.',
                'requires_reply' => true,
                'suggested_reply' => "Olá! Muito obrigado(a) pelo contato. Tenho interesse na vaga e posso participar da entrevista. Quais horários funcionam melhor para vocês esta semana? Atenciosamente, {$candidateName}.",
                'detected_stage' => ApplicationStage::EntrevistaAgendada,
            ];
        }

        if (preg_match('/(teste técnico|teste tecnico|desafio|case|avaliação técnica|hackerrank|codility|prova|teste comportamental)/u', $text)) {
            return [
                'classification' => MessageClassification::TesteTecnico,
                'ai_summary' => 'Envio ou convite para teste técnico ou avaliação comportamental.',
                'requires_reply' => true,
                'suggested_reply' => "Olá! Recebi as instruções do teste técnico de {$company}. Vou iniciar a avaliação e retornar dentro do prazo combinado. Obrigado(a)!",
                'detected_stage' => ApplicationStage::TesteTecnico,
            ];
        }

        if (preg_match('/(documento|documentos|comprovante|ctps|rg|cpf|portfólio|portfolio|currículo atualizado)/u', $text)) {
            return [
                'classification' => MessageClassification::SolicitacaoDocumentos,
                'ai_summary' => 'Recrutador solicitando envio de documentos ou informações complementares.',
                'requires_reply' => true,
                'suggested_reply' => "Olá! Recebi a solicitação de documentos. Vou reunir e encaminhar tudo ainda hoje. Caso precise de mais algum detalhe, estou à disposição.",
                'detected_stage' => ApplicationStage::EmAnalise,
            ];
        }

        if (preg_match('/(recebemos sua candidatura|candidatura confirmada|currículo recebido|obrigado por se candidatar|inscrição realizada)/u', $text)) {
            return [
                'classification' => MessageClassification::ConfirmacaoCandidatura,
                'ai_summary' => 'Confirmação automática de recebimento de candidatura/currículo.',
                'requires_reply' => false,
                'suggested_reply' => null,
                'detected_stage' => ApplicationStage::CurriculoRecebido,
            ];
        }

        if (preg_match('/(avançou|próxima etapa|proxima etapa|em análise|triagem|estamos avaliando)/u', $text)) {
            return [
                'classification' => MessageClassification::NovaEtapa,
                'ai_summary' => 'Atualização de andamento do processo seletivo.',
                'requires_reply' => false,
                'suggested_reply' => null,
                'detected_stage' => ApplicationStage::EmAnalise,
            ];
        }

        $asksQuestion = str_contains($text, '?') || preg_match('/(poderia|pode confirmar|responda|aguardo retorno|me informe)/u', $text);

        return [
            'classification' => MessageClassification::ContatoRecrutador,
            'ai_summary' => 'Mensagem de contato de recrutador relacionada a oportunidade profissional.',
            'requires_reply' => (bool) $asksQuestion,
            'suggested_reply' => $asksQuestion
                ? "Olá! Obrigado(a) pelo contato. Recebi sua mensagem e fico à disposição para conversar sobre a oportunidade. Atenciosamente, {$candidateName}."
                : null,
            'detected_stage' => null,
        ];
    }

    private function hasCredentials(CandidateProfile $profile): bool
    {
        if ($profile->ai_provider === 'ollama') {
            return ! empty($profile->ai_base_url);
        }

        return ! empty($profile->ai_api_key);
    }

    private function callExternalProvider(CandidateProfile $profile, string $prompt): string
    {
        $system = 'Você é o núcleo de IA do JobPilot, um assistente pessoal de recolocação profissional. '
            .'REGRA CRÍTICA: trabalhe EXCLUSIVAMENTE com informações fornecidas ou confirmadas pelo usuário. '
            .'NUNCA invente experiências, qualificações, certificações ou dados falsos. '
            .'Responda sempre em português do Brasil e devolva apenas JSON válido sem blocos markdown.';

        return match ($profile->ai_provider) {
            'gemini' => $this->callGemini($profile, $system, $prompt),
            'openai' => $this->callOpenAi($profile, $system, $prompt),
            'anthropic' => $this->callAnthropic($profile, $system, $prompt),
            'ollama' => $this->callOllama($profile, $system, $prompt),
            default => '',
        };
    }

    private function callGemini(CandidateProfile $profile, string $system, string $prompt): string
    {
        $model = $profile->ai_model ?: 'gemini-2.5-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$profile->ai_api_key}";

        $response = Http::timeout(20)->post($url, [
            'systemInstruction' => [
                'parts' => [['text' => $system]],
            ],
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.2,
            ],
        ]);

        $response->throw();

        return (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
    }

    private function callOpenAi(CandidateProfile $profile, string $system, string $prompt): string
    {
        $model = $profile->ai_model ?: 'gpt-4o-mini';

        $response = Http::timeout(20)
            ->withToken((string) $profile->ai_api_key)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0.2,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        $response->throw();

        return (string) data_get($response->json(), 'choices.0.message.content', '');
    }

    private function callAnthropic(CandidateProfile $profile, string $system, string $prompt): string
    {
        $model = $profile->ai_model ?: 'claude-3-5-sonnet-latest';

        $response = Http::timeout(20)
            ->withHeaders([
                'x-api-key' => (string) $profile->ai_api_key,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => 1024,
                'system' => $system,
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
            ]);

        $response->throw();

        return (string) data_get($response->json(), 'content.0.text', '');
    }

    private function callOllama(CandidateProfile $profile, string $system, string $prompt): string
    {
        $baseUrl = rtrim((string) ($profile->ai_base_url ?: 'http://127.0.0.1:11434'), '/');
        $model = $profile->ai_model ?: 'llama3.1';

        $response = Http::timeout(30)->post("{$baseUrl}/api/chat", [
            'model' => $model,
            'stream' => false,
            'format' => 'json',
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $prompt],
            ],
        ]);

        $response->throw();

        return (string) data_get($response->json(), 'message.content', '');
    }

    private function buildJobAnalysisPrompt(CandidateProfile $profile, JobOpportunity $opportunity): string
    {
        return json_encode([
            'task' => 'Compare o perfil verificado do candidato com a vaga e retorne JSON com as chaves: compatibility_score (0-100), matched_skills (array de strings), missing_skills (array de strings), recommendation_reason (string concisa).',
            'candidate' => [
                'headline' => $profile->headline,
                'years_experience' => $profile->years_experience,
                'target_roles' => $profile->target_roles,
                'technical_skills' => $profile->technical_skills,
                'behavioral_skills' => $profile->behavioral_skills,
                'work_models' => $profile->work_models,
                'contract_types' => $profile->contract_types,
                'desired_salary_min' => $profile->desired_salary_min,
                'summary' => $profile->summary,
            ],
            'job' => [
                'title' => $opportunity->title,
                'company' => $opportunity->company,
                'location' => $opportunity->location,
                'work_model' => $opportunity->work_model,
                'contract_type' => $opportunity->contract_type,
                'salary_min' => $opportunity->salary_min,
                'salary_max' => $opportunity->salary_max,
                'requirements' => $opportunity->requirements,
                'description' => mb_substr($opportunity->description, 0, 2500),
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

    private function buildMessagePrompt(
        CandidateProfile $profile,
        CommunicationMessage $message,
        ?JobApplication $application
    ): string {
        return json_encode([
            'task' => 'Classifique a mensagem recebida e retorne JSON com: classification (confirmacao_candidatura|convite_entrevista|teste_tecnico|solicitacao_documentos|nova_etapa|aprovacao|reprovacao|contato_recrutador|outro), ai_summary (string curta), requires_reply (boolean), suggested_reply (string ou null — apenas fatos reais), detected_stage (slug da etapa ou null).',
            'candidate_name' => $profile->user?->name,
            'application' => $application ? [
                'job_title' => $application->opportunity?->title,
                'company' => $application->opportunity?->company,
                'current_stage' => $application->stage->value,
            ] : null,
            'message' => [
                'channel' => $message->channel,
                'sender_name' => $message->sender_name,
                'sender_contact' => $message->sender_contact,
                'subject' => $message->subject,
                'body' => mb_substr($message->body, 0, 2000),
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

    private function extractJson(string $text): ?array
    {
        $trimmed = trim($text);
        if (str_starts_with($trimmed, '```')) {
            $trimmed = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $trimmed) ?? $trimmed;
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $match)) {
            $decoded = json_decode($match[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    private function scoreToAdherence(int $score): string
    {
        return match (true) {
            $score >= 75 => 'alta',
            $score >= 50 => 'media',
            default => 'baixa',
        };
    }

    /**
     * @return array<int, string>
     */
    private function extractKeywordsFromText(string $text): array
    {
        $dictionary = [
            'PHP', 'Laravel', 'Symfony', 'JavaScript', 'TypeScript', 'React', 'Vue', 'Next.js', 'Node.js',
            'Python', 'Django', 'FastAPI', 'Java', 'Spring', 'Go', 'C#', '.NET', 'SQL', 'MySQL', 'PostgreSQL',
            'Redis', 'Docker', 'Kubernetes', 'AWS', 'Azure', 'GCP', 'Git', 'REST', 'GraphQL', 'CI/CD',
            'Testes automatizados', 'Tailwind', 'Scrum', 'Microsserviços', 'Inglês', 'Comunicação', 'Liderança',
        ];

        $found = [];
        foreach ($dictionary as $kw) {
            if (str_contains($text, mb_strtolower($kw))) {
                $found[] = $kw;
            }
        }

        return $found;
    }
}
