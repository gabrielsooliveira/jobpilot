<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStage;
use App\Models\AuditLog;
use App\Models\JobOpportunity;
use App\Models\JobPlatform;
use App\Services\AI\AiProviderService;
use App\Services\Automation\ApplicationAutomationService;
use App\Services\Connectors\JobPlatformConnectorManager;
use App\Support\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JobOpportunityController extends Controller
{
    public function index(Request $request): Response
    {
        $user = CurrentUser::resolve();
        $filters = $request->only(['search', 'company', 'platform_id', 'location', 'work_model', 'stage', 'min_score', 'date_from']);

        $query = JobOpportunity::where('user_id', $user->id)
            ->where('is_archived', false)
            ->with(['platform', 'application']);

        if (! empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('company', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['company'])) {
            $query->where('company', 'like', '%'.$filters['company'].'%');
        }
        if (! empty($filters['platform_id'])) {
            $query->where('job_platform_id', $filters['platform_id']);
        }
        if (! empty($filters['location'])) {
            $query->where('location', 'like', '%'.$filters['location'].'%');
        }
        if (! empty($filters['work_model'])) {
            $query->where('work_model', $filters['work_model']);
        }
        if (! empty($filters['min_score'])) {
            $query->where('compatibility_score', '>=', (int) $filters['min_score']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['stage'])) {
            $query->whereHas('application', fn ($q) => $q->where('stage', $filters['stage']));
        }

        $opportunities = $query
            ->orderByDesc('compatibility_score')
            ->latest()
            ->get();

        return Inertia::render('Jobs/Index', [
            'opportunities' => $opportunities,
            'platforms' => JobPlatform::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function store(
        Request $request,
        JobPlatformConnectorManager $connectors,
        AiProviderService $ai
    ): RedirectResponse {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'company' => ['required', 'string', 'max:150'],
            'job_platform_id' => ['nullable', 'exists:job_platforms,id'],
            'location' => ['nullable', 'string', 'max:150'],
            'work_model' => ['required', 'in:remoto,hibrido,presencial'],
            'contract_type' => ['required', 'string', 'max:40'],
            'salary_min' => ['nullable', 'integer', 'min:0'],
            'salary_max' => ['nullable', 'integer', 'min:0'],
            'url' => ['nullable', 'url', 'max:1000'],
            'description' => ['required', 'string'],
            'requirements_text' => ['nullable', 'string'],
        ]);

        $requirements = array_values(array_filter(array_map(
            'trim',
            preg_split('/[,;\n]+/', (string) ($validated['requirements_text'] ?? '')) ?: []
        )));

        $platform = ! empty($validated['job_platform_id'])
            ? JobPlatform::find($validated['job_platform_id'])
            : null;

        $opportunity = $connectors->upsertOpportunity($user, $platform, [
            ...$validated,
            'requirements' => $requirements,
        ]);

        $this->runAnalysis($profile, $opportunity, $ai);

        return back()->with('success', "Vaga \"{$opportunity->title}\" cadastrada e analisada ({$opportunity->compatibility_score}% de compatibilidade).");
    }

    public function importUrl(
        Request $request,
        JobPlatformConnectorManager $connectors,
        AiProviderService $ai
    ): RedirectResponse {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        $validated = $request->validate([
            'url' => ['required', 'url', 'max:1000'],
            'job_platform_id' => ['nullable', 'exists:job_platforms,id'],
        ]);

        $opportunity = $connectors->importFromUrl(
            $user,
            $validated['url'],
            $validated['job_platform_id'] ?? null
        );

        $this->runAnalysis($profile, $opportunity, $ai);

        return back()->with('success', "Vaga \"{$opportunity->title}\" importada e analisada ({$opportunity->compatibility_score}% de aderência).");
    }

    public function syncFeeds(
        JobPlatformConnectorManager $connectors,
        AiProviderService $ai
    ): RedirectResponse {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        $result = $connectors->syncEnabledPublicFeeds($user, $profile, 5);

        $unanalyzed = JobOpportunity::where('user_id', $user->id)
            ->whereNull('analyzed_at')
            ->get();

        foreach ($unanalyzed as $opp) {
            $this->runAnalysis($profile, $opp, $ai);
        }

        $msg = $result['created'] > 0
            ? "Sincronização concluída: {$result['created']} nova(s) vaga(s) importada(s) e analisada(s)."
            : 'Sincronização concluída: nenhuma vaga nova além das já monitoradas.';

        return back()->with('success', $msg);
    }

    public function analyze(JobOpportunity $opportunity, AiProviderService $ai): RedirectResponse
    {
        $user = CurrentUser::resolve();
        abort_unless($opportunity->user_id === $user->id, 403);

        $this->runAnalysis($user->candidateProfile, $opportunity, $ai);

        return back()->with('success', "Análise atualizada: {$opportunity->fresh()->compatibility_score}% de compatibilidade.");
    }

    public function apply(
        Request $request,
        JobOpportunity $opportunity,
        ApplicationAutomationService $automation
    ): RedirectResponse {
        $user = CurrentUser::resolve();
        abort_unless($opportunity->user_id === $user->id, 403);

        $force = $request->boolean('confirm_direct', false);
        $result = $automation->processApplication($user->candidateProfile, $opportunity, $force);

        return back()->with('success', $result['message']);
    }

    public function archive(JobOpportunity $opportunity): RedirectResponse
    {
        $user = CurrentUser::resolve();
        abort_unless($opportunity->user_id === $user->id, 403);

        $opportunity->update(['is_archived' => true]);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'job.archived',
            description: "Vaga arquivada: {$opportunity->title} ({$opportunity->company}).",
            entityType: JobOpportunity::class,
            entityId: $opportunity->id
        );

        return back()->with('success', 'Vaga arquivada.');
    }

    private function runAnalysis($profile, JobOpportunity $opportunity, AiProviderService $ai): void
    {
        $analysis = $ai->analyzeJob($profile, $opportunity);

        $opportunity->update([
            'compatibility_score' => $analysis['compatibility_score'],
            'adherence_level' => $analysis['adherence_level'],
            'matched_skills' => $analysis['matched_skills'],
            'missing_skills' => $analysis['missing_skills'],
            'recommendation_reason' => $analysis['recommendation_reason'],
            'analyzed_at' => now(),
            'analysis_provider' => $analysis['provider'],
        ]);

        if ($opportunity->application && $opportunity->application->stage === ApplicationStage::VagaIdentificada) {
            $opportunity->application->transitionTo(
                ApplicationStage::VagaAnalisada,
                actor: 'agent',
                reason: "Análise IA concluída com {$analysis['compatibility_score']}% de compatibilidade."
            );
        }
    }
}
