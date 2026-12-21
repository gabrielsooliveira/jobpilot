<?php

namespace App\Http\Middleware;

use App\Enums\ApplicationStage;
use App\Enums\AutonomyMode;
use App\Models\CommunicationMessage;
use App\Models\PendingApproval;
use App\Support\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = CurrentUser::resolve();
        $profile = $user->candidateProfile;

        return [
            ...parent::share($request),
            'app' => [
                'name' => 'JobPilot',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'headline' => $profile?->headline ?? '',
                ],
                'autonomy_mode' => $profile?->autonomy_mode?->value ?? 'semiautomatico',
                'autonomy_label' => $profile?->autonomy_mode?->label() ?? 'Semiautomático',
                'ai_provider' => $profile?->ai_provider ?? 'local',
                'pending_approvals_count' => PendingApproval::where('user_id', $user->id)->where('status', 'pending')->count(),
                'pending_replies_count' => CommunicationMessage::where('user_id', $user->id)
                    ->where('requires_reply', true)
                    ->whereNull('replied_at')
                    ->count(),
                'stages' => ApplicationStage::options(),
                'autonomy_modes' => AutonomyMode::options(),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
