<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStage;
use App\Models\CommunicationMessage;
use App\Models\JobApplication;
use App\Models\JobOpportunity;
use App\Models\JobPlatform;
use App\Models\PendingApproval;
use App\Models\RoutineRun;
use App\Support\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        $filters = $request->only(['company', 'role', 'platform_id', 'location', 'date_from', 'stage']);

        $oppQuery = JobOpportunity::where('user_id', $user->id)
            ->where('is_archived', false)
            ->with(['platform', 'application']);

        if (! empty($filters['company'])) {
            $oppQuery->where('company', 'like', '%'.$filters['company'].'%');
        }
        if (! empty($filters['role'])) {
            $oppQuery->where('title', 'like', '%'.$filters['role'].'%');
        }
        if (! empty($filters['platform_id'])) {
            $oppQuery->where('job_platform_id', $filters['platform_id']);
        }
        if (! empty($filters['location'])) {
            $oppQuery->where('location', 'like', '%'.$filters['location'].'%');
        }
        if (! empty($filters['date_from'])) {
            $oppQuery->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['stage'])) {
            $oppQuery->whereHas('application', fn ($q) => $q->where('stage', $filters['stage']));
        }

        $opportunities = $oppQuery->orderByDesc('compatibility_score')->latest()->get();
        $applications = $opportunities->map->application->filter();

        $totalJobs = $opportunities->count();
        $compatibleJobs = $opportunities->where('compatibility_score', '>=', 70)->count();
        $submittedApps = $applications->filter(fn (JobApplication $a) => $a->stage->isSubmitted())->count();
        $awaitingAnalysis = $opportunities->whereNull('analyzed_at')->count()
            + $applications->whereIn('stage', [ApplicationStage::CandidaturaPendente, ApplicationStage::EmAnalise])->count();
        $interviewsScheduled = $applications->whereIn('stage', [
            ApplicationStage::EntrevistaAgendada,
            ApplicationStage::EntrevistaGestor,
        ])->count();
        $pendingTests = $applications->where('stage', ApplicationStage::TesteTecnico)->count();
        $activeProcesses = $applications->filter(fn (JobApplication $a) => $a->stage->isInProgress())->count();
        $reachedInterview = $applications->filter(fn (JobApplication $a) => $a->stage->isInterviewStage())->count();
        $conversionRate = $submittedApps > 0 ? round(($reachedInterview / $submittedApps) * 100, 1) : 0.0;

        $messagesNeedingReply = CommunicationMessage::where('user_id', $user->id)
            ->where('requires_reply', true)
            ->whereNull('replied_at')
            ->count();

        // Stage funnel breakdown (all 12 stages)
        $stageCounts = [];
        foreach (ApplicationStage::cases() as $stage) {
            $stageCounts[] = [
                'value' => $stage->value,
                'label' => $stage->label(),
                'short_label' => $stage->shortLabel(),
                'order' => $stage->order(),
                'color' => $stage->color(),
                'count' => $applications->where('stage', $stage)->count(),
            ];
        }

        $upcomingSteps = JobApplication::where('user_id', $user->id)
            ->whereNotNull('next_step_at')
            ->where('next_step_at', '>=', now()->subDay())
            ->with('opportunity.platform')
            ->orderBy('next_step_at')
            ->limit(5)
            ->get();

        $pendingApprovals = PendingApproval::where('user_id', $user->id)
            ->where('status', 'pending')
            ->with(['application.opportunity', 'message'])
            ->latest()
            ->limit(5)
            ->get();

        $latestRun = RoutineRun::where('user_id', $user->id)->latest('started_at')->first();

        return Inertia::render('Dashboard', [
            'kpis' => [
                'total_jobs' => $totalJobs,
                'compatible_jobs' => $compatibleJobs,
                'applications_submitted' => $submittedApps,
                'awaiting_analysis' => $awaitingAnalysis,
                'interviews_scheduled' => $interviewsScheduled,
                'pending_tests' => $pendingTests,
                'messages_needing_reply' => $messagesNeedingReply,
                'active_processes' => $activeProcesses,
                'interview_conversion_rate' => $conversionRate,
            ],
            'stageCounts' => $stageCounts,
            'topOpportunities' => $opportunities->take(6)->values(),
            'upcomingSteps' => $upcomingSteps,
            'pendingApprovals' => $pendingApprovals,
            'latestRun' => $latestRun,
            'profileTips' => $profile?->profile_improvement_tips ?? [],
            'platforms' => JobPlatform::orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => $filters,
        ]);
    }
}
