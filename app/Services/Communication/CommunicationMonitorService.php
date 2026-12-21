<?php

namespace App\Services\Communication;

use App\Enums\ApplicationStage;
use App\Models\AuditLog;
use App\Models\CandidateProfile;
use App\Models\CommunicationMessage;
use App\Models\JobApplication;
use App\Models\PendingApproval;
use App\Models\User;
use App\Services\AI\AiProviderService;

class CommunicationMonitorService
{
    public function __construct(
        private readonly AiProviderService $ai,
    ) {}

    /**
     * Ingest an inbound email or WhatsApp message, link to matching application, classify via AI,
     * update stage if relevant, and create a reply approval item when response is needed.
     */
    public function ingestInboundMessage(User $user, array $data): CommunicationMessage
    {
        $profile = $user->candidateProfile()->with('user')->firstOrFail();

        $application = ! empty($data['job_application_id'])
            ? JobApplication::where('user_id', $user->id)->with('opportunity')->find($data['job_application_id'])
            : $this->matchApplication($user, $data);

        $message = CommunicationMessage::create([
            'user_id' => $user->id,
            'job_application_id' => $application?->id,
            'channel' => $data['channel'] ?? 'email',
            'direction' => 'inbound',
            'external_message_id' => $data['external_message_id'] ?? null,
            'sender_name' => $data['sender_name'] ?? null,
            'sender_contact' => $data['sender_contact'],
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'],
            'received_at' => $data['received_at'] ?? now(),
        ]);

        return $this->processMessage($profile, $message, $application);
    }

    /**
     * Classify an existing message, update application stage, and create reply approval if required.
     */
    public function processMessage(
        CandidateProfile $profile,
        CommunicationMessage $message,
        ?JobApplication $application = null
    ): CommunicationMessage {
        $application ??= $message->application()->with('opportunity')->first();

        $result = $this->ai->classifyMessage($profile, $message, $application);

        $message->update([
            'classification' => $result['classification'],
            'ai_summary' => $result['ai_summary'],
            'requires_reply' => $result['requires_reply'],
            'suggested_reply' => $result['suggested_reply'],
            'detected_stage' => $result['detected_stage']?->value,
        ]);

        // Auto-update linked application stage & recruiter contact
        if ($application) {
            $dirty = false;
            if ($message->sender_name && ! $application->recruiter_name) {
                $application->recruiter_name = $message->sender_name;
                $dirty = true;
            }
            if ($message->channel === 'email' && ! $application->recruiter_email) {
                $application->recruiter_email = $message->sender_contact;
                $dirty = true;
            }
            if ($message->channel === 'whatsapp' && ! $application->recruiter_phone) {
                $application->recruiter_phone = $message->sender_contact;
                $dirty = true;
            }
            if ($dirty) {
                $application->save();
            }

            if ($result['detected_stage'] instanceof ApplicationStage) {
                $actor = $message->channel === 'whatsapp' ? 'whatsapp_monitor' : 'email_monitor';
                $application->transitionTo(
                    $result['detected_stage'],
                    actor: $actor,
                    reason: "Detectado automaticamente via {$message->channel}: {$result['classification']->label()}",
                    metadata: ['message_id' => $message->id]
                );
            }
        }

        // Always require user authorization before sending a reply on their behalf (especially WhatsApp)
        if ($result['requires_reply'] && $result['suggested_reply']) {
            PendingApproval::firstOrCreate(
                [
                    'user_id' => $message->user_id,
                    'communication_message_id' => $message->id,
                    'status' => 'pending',
                ],
                [
                    'type' => 'reply_message',
                    'title' => sprintf(
                        'Responder %s: %s',
                        $message->channel === 'whatsapp' ? 'WhatsApp' : 'E-mail',
                        $message->sender_name ?: $message->sender_contact
                    ),
                    'description' => $result['ai_summary'],
                    'job_application_id' => $application?->id,
                    'payload' => [
                        'channel' => $message->channel,
                        'sender_contact' => $message->sender_contact,
                        'suggested_reply' => $result['suggested_reply'],
                    ],
                ]
            );
        }

        AuditLog::record(
            userId: $message->user_id,
            actor: $message->channel === 'whatsapp' ? 'whatsapp_monitor' : 'email_monitor',
            action: 'message.classified',
            description: "Mensagem via {$message->channel} de {$message->sender_contact} classificada como \"{$result['classification']->label()}\".",
            entityType: CommunicationMessage::class,
            entityId: $message->id,
            context: [
                'requires_reply' => $result['requires_reply'],
                'detected_stage' => $result['detected_stage']?->value,
            ]
        );

        return $message->fresh();
    }

    /**
     * Approve and record sending a reply to a recruiter message.
     */
    public function approveAndSendReply(CommunicationMessage $message, string $replyText): CommunicationMessage
    {
        $message->update([
            'reply_body' => $replyText,
            'reply_approved_at' => now(),
            'replied_at' => now(),
            'requires_reply' => false,
            'read_at' => $message->read_at ?? now(),
        ]);

        PendingApproval::where('communication_message_id', $message->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'approved',
                'user_response' => ['reply_body' => $replyText],
                'decided_at' => now(),
            ]);

        AuditLog::record(
            userId: $message->user_id,
            actor: 'user',
            action: 'message.replied',
            description: "Resposta autorizada e registrada via {$message->channel} para {$message->sender_contact}.",
            entityType: CommunicationMessage::class,
            entityId: $message->id
        );

        return $message->fresh();
    }

    private function matchApplication(User $user, array $data): ?JobApplication
    {
        $haystack = mb_strtolower(
            ($data['sender_name'] ?? '').' '.($data['sender_contact'] ?? '').' '.($data['subject'] ?? '').' '.($data['body'] ?? '')
        );

        $applications = JobApplication::where('user_id', $user->id)
            ->with('opportunity')
            ->latest('last_activity_at')
            ->get();

        foreach ($applications as $app) {
            $company = mb_strtolower((string) $app->opportunity?->company);
            $title = mb_strtolower((string) $app->opportunity?->title);

            if ($company !== '' && mb_strlen($company) >= 3 && str_contains($haystack, $company)) {
                return $app;
            }
            if ($app->recruiter_email && str_contains($haystack, mb_strtolower($app->recruiter_email))) {
                return $app;
            }
            if ($app->recruiter_phone && str_contains($haystack, preg_replace('/\D+/', '', $app->recruiter_phone) ?? '')) {
                return $app;
            }
            if ($title !== '' && mb_strlen($title) >= 6 && str_contains($haystack, $title)) {
                return $app;
            }
        }

        return null;
    }
}
