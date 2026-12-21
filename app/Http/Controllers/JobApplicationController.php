<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStage;
use App\Models\JobApplication;
use App\Models\JobPlatform;
use App\Support\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JobApplicationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = CurrentUser::resolve();
        $filters = $request->only(['company', 'role', 'platform_id', 'location', 'stage', 'date_from']);

        $query = JobApplication::where('user_id', $user->id)
            ->with([
                'opportunity.platform',
                'stageHistories',
                'messages' => fn ($q) => $q->latest('received_at')->limit(5),
            ])
            ->whereHas('opportunity', fn ($q) => $q->where('is_archived', false));

        if (! empty($filters['stage'])) {
            $query->where('stage', $filters['stage']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['company'])) {
            $query->whereHas('opportunity', fn ($q) => $q->where('company', 'like', '%'.$filters['company'].'%'));
        }
        if (! empty($filters['role'])) {
            $query->whereHas('opportunity', fn ($q) => $q->where('title', 'like', '%'.$filters['role'].'%'));
        }
        if (! empty($filters['platform_id'])) {
            $query->whereHas('opportunity', fn ($q) => $q->where('job_platform_id', $filters['platform_id']));
        }
        if (! empty($filters['location'])) {
            $query->whereHas('opportunity', fn ($q) => $q->where('location', 'like', '%'.$filters['location'].'%'));
        }

        $applications = $query->orderByDesc('last_activity_at')->get();

        return Inertia::render('Applications/Index', [
            'applications' => $applications,
            'platforms' => JobPlatform::orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
        ]);
    }

    public function updateStage(Request $request, JobApplication $application): RedirectResponse
    {
        $user = CurrentUser::resolve();
        abort_unless($application->user_id === $user->id, 403);

        $validated = $request->validate([
            'stage' => ['required', Rule::in(array_column(ApplicationStage::cases(), 'value'))],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $newStage = ApplicationStage::from($validated['stage']);
        $changed = $application->transitionTo(
            $newStage,
            actor: 'user',
            reason: $validated['reason'] ?: 'Atualização manual no painel de candidaturas.'
        );

        return back()->with(
            'success',
            $changed ? "Etapa atualizada para \"{$newStage->label()}\"." : 'A candidatura já estava nesta etapa.'
        );
    }

    public function updateDetails(Request $request, JobApplication $application): RedirectResponse
    {
        $user = CurrentUser::resolve();
        abort_unless($application->user_id === $user->id, 403);

        $validated = $request->validate([
            'recruiter_name' => ['nullable', 'string', 'max:120'],
            'recruiter_email' => ['nullable', 'email', 'max:150'],
            'recruiter_phone' => ['nullable', 'string', 'max:40'],
            'next_step_at' => ['nullable', 'date'],
            'next_step_description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $application->update([
            ...$validated,
            'last_activity_at' => now(),
        ]);

        return back()->with('success', 'Detalhes da candidatura salvos.');
    }
}
