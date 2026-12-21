<?php

namespace App\Http\Controllers;

use App\Enums\AutonomyMode;
use App\Models\AuditLog;
use App\Models\JobOpportunity;
use App\Models\JobPlatform;
use App\Services\AI\AiProviderService;
use App\Support\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileSettingsController extends Controller
{
    public function index(): Response
    {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        return Inertia::render('Settings/Index', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'headline' => $profile->headline,
                'summary' => $profile->summary,
                'target_roles' => $profile->target_roles ?? [],
                'areas' => $profile->areas ?? [],
                'years_experience' => $profile->years_experience,
                'technical_skills' => $profile->technical_skills ?? [],
                'behavioral_skills' => $profile->behavioral_skills ?? [],
                'preferred_locations' => $profile->preferred_locations ?? [],
                'work_models' => $profile->work_models ?? [],
                'contract_types' => $profile->contract_types ?? [],
                'desired_salary_min' => $profile->desired_salary_min,
                'desired_salary_max' => $profile->desired_salary_max,
                'resume_path' => $profile->resume_path,
                'resume_text' => $profile->resume_text,
                'linkedin_url' => $profile->linkedin_url,
                'github_url' => $profile->github_url,
                'portfolio_url' => $profile->portfolio_url,
                'phone' => $profile->phone,
                'education' => $profile->education ?? [],
                'experiences' => $profile->experiences ?? [],
                'languages' => $profile->languages ?? [],
                'autonomy_mode' => $profile->autonomy_mode->value,
                'min_auto_apply_score' => $profile->min_auto_apply_score,
                'daily_apply_limit' => $profile->daily_apply_limit,
                'ai_provider' => $profile->ai_provider,
                'ai_model' => $profile->ai_model,
                'ai_base_url' => $profile->ai_base_url,
                'has_ai_api_key' => ! empty($profile->ai_api_key),
                'email_configured' => ! empty($profile->email_config),
                'whatsapp_configured' => ! empty($profile->whatsapp_config),
                'lgpd_consent_at' => $profile->lgpd_consent_at?->toIso8601String(),
                'profile_improvement_tips' => $profile->profile_improvement_tips ?? [],
            ],
            'platforms' => JobPlatform::withCount('opportunities')->orderBy('name')->get(),
            'auditLogs' => AuditLog::where('user_id', $user->id)->latest('created_at')->limit(30)->get(),
        ]);
    }

    public function updateProfile(Request $request, AiProviderService $ai): RedirectResponse
    {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'headline' => ['nullable', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:3000'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'target_roles_text' => ['nullable', 'string'],
            'areas_text' => ['nullable', 'string'],
            'technical_skills_text' => ['nullable', 'string'],
            'behavioral_skills_text' => ['nullable', 'string'],
            'preferred_locations_text' => ['nullable', 'string'],
            'work_models' => ['nullable', 'array'],
            'contract_types' => ['nullable', 'array'],
            'desired_salary_min' => ['nullable', 'integer', 'min:0'],
            'desired_salary_max' => ['nullable', 'integer', 'min:0'],
            'resume_text' => ['nullable', 'string', 'max:15000'],
            'resume_file' => ['nullable', 'file', 'mimes:pdf,txt,doc,docx', 'max:5120'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $splitList = fn (?string $text): array => array_values(array_filter(array_map(
            'trim',
            preg_split('/[,;\n]+/', (string) $text) ?: []
        )));

        $resumePath = $profile->resume_path;
        if ($request->hasFile('resume_file')) {
            $resumePath = $request->file('resume_file')->store('resumes', 'local');
        }

        $profile->update([
            'headline' => $validated['headline'] ?? '',
            'summary' => $validated['summary'] ?? null,
            'years_experience' => $validated['years_experience'],
            'target_roles' => $splitList($validated['target_roles_text'] ?? null),
            'areas' => $splitList($validated['areas_text'] ?? null),
            'technical_skills' => $splitList($validated['technical_skills_text'] ?? null),
            'behavioral_skills' => $splitList($validated['behavioral_skills_text'] ?? null),
            'preferred_locations' => $splitList($validated['preferred_locations_text'] ?? null),
            'work_models' => $validated['work_models'] ?? ['remoto'],
            'contract_types' => $validated['contract_types'] ?? ['CLT'],
            'desired_salary_min' => $validated['desired_salary_min'] ?? null,
            'desired_salary_max' => $validated['desired_salary_max'] ?? null,
            'resume_path' => $resumePath,
            'resume_text' => $validated['resume_text'] ?? $profile->resume_text,
            'linkedin_url' => $validated['linkedin_url'] ?? null,
            'github_url' => $validated['github_url'] ?? null,
            'portfolio_url' => $validated['portfolio_url'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        $tips = $ai->generateProfileTips($profile->fresh(), JobOpportunity::where('user_id', $user->id)->latest()->limit(20)->get());
        $profile->update(['profile_improvement_tips' => $tips]);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'profile.updated',
            description: 'Perfil profissional e preferências atualizados.'
        );

        return back()->with('success', 'Perfil profissional atualizado com sucesso.');
    }

    public function updateAutomation(Request $request): RedirectResponse
    {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        $validated = $request->validate([
            'autonomy_mode' => ['required', Rule::in(array_column(AutonomyMode::cases(), 'value'))],
            'min_auto_apply_score' => ['required', 'integer', 'min:40', 'max:100'],
            'daily_apply_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'ai_provider' => ['required', 'in:local,gemini,openai,anthropic,ollama'],
            'ai_model' => ['nullable', 'string', 'max:100'],
            'ai_api_key' => ['nullable', 'string', 'max:300'],
            'ai_base_url' => ['nullable', 'url', 'max:255'],
            'email_address' => ['nullable', 'email', 'max:150'],
            'email_imap_host' => ['nullable', 'string', 'max:150'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:120'],
        ]);

        $updates = [
            'autonomy_mode' => $validated['autonomy_mode'],
            'min_auto_apply_score' => $validated['min_auto_apply_score'],
            'daily_apply_limit' => $validated['daily_apply_limit'],
            'ai_provider' => $validated['ai_provider'],
            'ai_model' => $validated['ai_model'] ?: null,
            'ai_base_url' => $validated['ai_base_url'] ?: null,
        ];

        if (! empty($validated['ai_api_key'])) {
            $updates['ai_api_key'] = $validated['ai_api_key'];
        }

        if (! empty($validated['email_address']) || ! empty($validated['email_imap_host'])) {
            $updates['email_config'] = array_merge($profile->email_config ?? [], array_filter([
                'address' => $validated['email_address'] ?? null,
                'imap_host' => $validated['email_imap_host'] ?? null,
            ]));
        }

        if (! empty($validated['whatsapp_phone_number_id']) || ! empty($validated['whatsapp_verify_token'])) {
            $updates['whatsapp_config'] = array_merge($profile->whatsapp_config ?? [], array_filter([
                'phone_number_id' => $validated['whatsapp_phone_number_id'] ?? null,
                'verify_token' => $validated['whatsapp_verify_token'] ?? null,
            ]));
        }

        $profile->update($updates);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'settings.automation_updated',
            description: "Configurações atualizadas: autonomia={$validated['autonomy_mode']}, IA={$validated['ai_provider']}."
        );

        return back()->with('success', 'Configurações de autonomia, IA e canais salvas (credenciais criptografadas).');
    }

    public function togglePlatform(JobPlatform $platform): RedirectResponse
    {
        $user = CurrentUser::resolve();
        $platform->update(['is_active' => ! $platform->is_active]);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'platform.toggled',
            description: "Plataforma {$platform->name} ".($platform->is_active ? 'ativada' : 'pausada').'.',
            entityType: JobPlatform::class,
            entityId: $platform->id
        );

        return back()->with('success', "Plataforma {$platform->name} atualizada.");
    }

    public function exportLgpd(): StreamedResponse
    {
        $user = CurrentUser::resolve();
        $user->load(['candidateProfile', 'jobOpportunities', 'jobApplications.stageHistories', 'communicationMessages', 'auditLogs']);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'lgpd.exported',
            description: 'Exportação completa de dados pessoais (LGPD) gerada.'
        );

        $payload = json_encode([
            'exported_at' => now()->toIso8601String(),
            'user' => $user->only(['name', 'email', 'created_at']),
            'profile' => $user->candidateProfile?->toArray(),
            'opportunities' => $user->jobOpportunities->toArray(),
            'applications' => $user->jobApplications->toArray(),
            'communications' => $user->communicationMessages->toArray(),
            'audit_logs' => $user->auditLogs->toArray(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return response()->streamDownload(function () use ($payload) {
            echo $payload;
        }, 'jobpilot-lgpd-export-'.now()->format('Y-m-d').'.json', [
            'Content-Type' => 'application/json',
        ]);
    }
}
