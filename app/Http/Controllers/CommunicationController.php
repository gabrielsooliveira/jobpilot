<?php

namespace App\Http\Controllers;

use App\Models\CommunicationMessage;
use App\Models\JobApplication;
use App\Services\Communication\CommunicationMonitorService;
use App\Support\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CommunicationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = CurrentUser::resolve();
        $channel = $request->input('channel');
        $onlyPending = $request->boolean('only_pending');

        $query = CommunicationMessage::where('user_id', $user->id)
            ->with(['application.opportunity.platform'])
            ->orderByDesc('received_at');

        if (in_array($channel, ['email', 'whatsapp'], true)) {
            $query->where('channel', $channel);
        }
        if ($onlyPending) {
            $query->where('requires_reply', true)->whereNull('replied_at');
        }

        $messages = $query->get();

        $applications = JobApplication::where('user_id', $user->id)
            ->with('opportunity')
            ->latest('last_activity_at')
            ->get()
            ->map(fn (JobApplication $a) => [
                'id' => $a->id,
                'label' => ($a->opportunity?->company ?? 'Empresa').' — '.($a->opportunity?->title ?? 'Vaga'),
            ]);

        return Inertia::render('Communications/Index', [
            'messages' => $messages,
            'applications' => $applications,
            'filters' => [
                'channel' => $channel,
                'only_pending' => $onlyPending,
            ],
            'webhooks' => [
                'email_url' => url('/api/webhooks/email'),
                'whatsapp_url' => url('/api/webhooks/whatsapp'),
            ],
        ]);
    }

    public function ingest(Request $request, CommunicationMonitorService $communications): RedirectResponse
    {
        $user = CurrentUser::resolve();

        $validated = $request->validate([
            'channel' => ['required', 'in:email,whatsapp'],
            'sender_name' => ['nullable', 'string', 'max:120'],
            'sender_contact' => ['required', 'string', 'max:180'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'job_application_id' => ['nullable', 'exists:job_applications,id'],
        ]);

        $message = $communications->ingestInboundMessage($user, $validated);

        $classificationLabel = $message->classification?->label() ?? 'Classificada';

        return back()->with('success', "Mensagem processada pela IA: \"{$classificationLabel}\".");
    }

    public function reply(
        Request $request,
        CommunicationMessage $message,
        CommunicationMonitorService $communications
    ): RedirectResponse {
        $user = CurrentUser::resolve();
        abort_unless($message->user_id === $user->id, 403);

        $validated = $request->validate([
            'reply_body' => ['required', 'string', 'max:4000'],
        ]);

        $communications->approveAndSendReply($message, $validated['reply_body']);

        return back()->with('success', 'Resposta autorizada e registrada.');
    }

    public function markRead(CommunicationMessage $message): RedirectResponse
    {
        $user = CurrentUser::resolve();
        abort_unless($message->user_id === $user->id, 403);

        $message->update(['read_at' => now()]);

        return back();
    }
}
