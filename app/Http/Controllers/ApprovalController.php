<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PendingApproval;
use App\Services\Automation\ApplicationAutomationService;
use App\Services\Communication\CommunicationMonitorService;
use App\Support\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(): Response
    {
        $user = CurrentUser::resolve();

        $pending = PendingApproval::where('user_id', $user->id)
            ->where('status', 'pending')
            ->with(['application.opportunity.platform', 'message'])
            ->latest()
            ->get();

        $history = PendingApproval::where('user_id', $user->id)
            ->where('status', '!=', 'pending')
            ->with(['application.opportunity', 'message'])
            ->latest('decided_at')
            ->limit(20)
            ->get();

        return Inertia::render('Approvals/Index', [
            'pendingApprovals' => $pending,
            'history' => $history,
        ]);
    }

    public function approve(
        Request $request,
        PendingApproval $approval,
        ApplicationAutomationService $automation,
        CommunicationMonitorService $communications
    ): RedirectResponse {
        $user = CurrentUser::resolve();
        abort_unless($approval->user_id === $user->id, 403);

        if ($approval->status !== 'pending') {
            return back()->with('error', 'Esta solicitação já foi decidida.');
        }

        if ($approval->type === 'reply_message' && $approval->message) {
            $replyText = trim((string) ($request->input('reply_body') ?: data_get($approval->payload, 'suggested_reply')));
            $communications->approveAndSendReply($approval->message, $replyText);

            return back()->with('success', 'Resposta aprovada e registrada com sucesso.');
        }

        if ($approval->application) {
            $answers = (array) $request->input('answers', []);
            $automation->approveApplicationRequest($approval, $answers);

            return back()->with('success', 'Candidatura aprovada e marcada como realizada.');
        }

        $approval->update(['status' => 'approved', 'decided_at' => now()]);

        return back()->with('success', 'Ação aprovada.');
    }

    public function reject(Request $request, PendingApproval $approval): RedirectResponse
    {
        $user = CurrentUser::resolve();
        abort_unless($approval->user_id === $user->id, 403);

        $approval->update([
            'status' => 'rejected',
            'user_response' => ['reason' => $request->input('reason', 'Recusado pelo usuário')],
            'decided_at' => now(),
        ]);

        AuditLog::record(
            userId: $user->id,
            actor: 'user',
            action: 'approval.rejected',
            description: "Autorização recusada: {$approval->title}",
            entityType: PendingApproval::class,
            entityId: $approval->id
        );

        return back()->with('success', 'Solicitação recusada — nenhuma ação externa foi executada.');
    }
}
