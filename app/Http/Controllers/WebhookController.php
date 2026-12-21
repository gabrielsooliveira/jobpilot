<?php

namespace App\Http\Controllers;

use App\Services\Communication\CommunicationMonitorService;
use App\Support\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController extends Controller
{
    /**
     * Official inbound email webhook (compatible with Mailgun, Postmark, SendGrid, or IMAP forwarders).
     */
    public function inboundEmail(Request $request, CommunicationMonitorService $communications): JsonResponse
    {
        $validated = $request->validate([
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_email' => ['required', 'email'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'external_message_id' => ['nullable', 'string', 'max:255'],
        ]);

        $user = CurrentUser::resolve();
        $message = $communications->ingestInboundMessage($user, [
            'channel' => 'email',
            'sender_name' => $validated['sender_name'] ?? null,
            'sender_contact' => $validated['sender_email'],
            'subject' => $validated['subject'] ?? null,
            'body' => $validated['body'],
            'external_message_id' => $validated['external_message_id'] ?? null,
        ]);

        return response()->json([
            'status' => 'processed',
            'message_id' => $message->id,
            'classification' => $message->classification?->value,
            'requires_reply' => $message->requires_reply,
            'detected_stage' => $message->detected_stage,
        ], 201);
    }

    /**
     * Meta WhatsApp Cloud API official webhook verification handshake.
     */
    public function verifyWhatsapp(Request $request): Response
    {
        $user = CurrentUser::resolve();
        $expectedToken = data_get($user->candidateProfile?->whatsapp_config, 'verify_token')
            ?: config('app.key');

        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        if ($mode === 'subscribe' && $token === $expectedToken && is_string($challenge)) {
            return response($challenge, 200);
        }

        return response('Forbidden', 403);
    }

    /**
     * Meta WhatsApp Cloud API official inbound message webhook.
     */
    public function inboundWhatsapp(Request $request, CommunicationMonitorService $communications): JsonResponse
    {
        $user = CurrentUser::resolve();
        $processed = [];

        // Support official Meta Cloud API envelope OR simplified direct payload
        $entries = $request->input('entry');
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                foreach ((array) ($entry['changes'] ?? []) as $change) {
                    $value = $change['value'] ?? [];
                    $contacts = collect($value['contacts'] ?? [])->keyBy('wa_id');
                    foreach ((array) ($value['messages'] ?? []) as $waMsg) {
                        $body = (string) data_get($waMsg, 'text.body', '');
                        if ($body === '') {
                            continue;
                        }
                        $from = (string) ($waMsg['from'] ?? 'desconhecido');
                        $senderName = (string) data_get($contacts->get($from), 'profile.name', $from);

                        $saved = $communications->ingestInboundMessage($user, [
                            'channel' => 'whatsapp',
                            'sender_name' => $senderName,
                            'sender_contact' => $from,
                            'body' => $body,
                            'external_message_id' => $waMsg['id'] ?? null,
                        ]);
                        $processed[] = $saved->id;
                    }
                }
            }
        } elseif ($request->filled('sender_phone') && $request->filled('body')) {
            $saved = $communications->ingestInboundMessage($user, [
                'channel' => 'whatsapp',
                'sender_name' => $request->input('sender_name'),
                'sender_contact' => $request->input('sender_phone'),
                'body' => $request->input('body'),
                'external_message_id' => $request->input('external_message_id'),
            ]);
            $processed[] = $saved->id;
        }

        return response()->json([
            'status' => 'ok',
            'processed_ids' => $processed,
        ]);
    }
}
