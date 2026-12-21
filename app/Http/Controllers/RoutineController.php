<?php

namespace App\Http\Controllers;

use App\Models\RoutineRun;
use App\Services\Routine\DailyRoutineService;
use App\Support\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoutineController extends Controller
{
    public function index(): Response
    {
        $user = CurrentUser::resolve();

        $runs = RoutineRun::where('user_id', $user->id)
            ->latest('started_at')
            ->limit(15)
            ->get();

        return Inertia::render('Routine/Index', [
            'runs' => $runs,
            'scheduleTime' => '08:00 (diariamente via php artisan jobpilot:daily-routine)',
        ]);
    }

    public function run(Request $request, DailyRoutineService $routine): RedirectResponse
    {
        $user = CurrentUser::resolve();
        $syncExternal = $request->boolean('sync_external', false);

        $run = $routine->run($user, trigger: 'manual', syncExternalFeeds: $syncExternal);

        return back()->with(
            'success',
            "Rotina diária executada: {$run->jobs_found} novas vagas, {$run->jobs_analyzed} analisadas, {$run->applications_submitted} candidaturas, {$run->stages_updated} atualizações."
        );
    }
}
