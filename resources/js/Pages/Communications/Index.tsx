import { router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Mail, MessageCircle, Plus, Send, Webhook, X } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { ChannelBadge, ClassificationBadge, formatDateTime, StageBadge } from '@/components/Badges';
import type { CommunicationMessage, SharedPageProps } from '@/types/jobpilot';

interface CommunicationsIndexProps {
    messages: CommunicationMessage[];
    applications: Array<{ id: number; label: string }>;
    filters: {
        channel?: string | null;
        only_pending?: boolean;
    };
    webhooks: {
        email_url: string;
        whatsapp_url: string;
    };
}

export default function CommunicationsIndex({ messages, applications, filters, webhooks }: CommunicationsIndexProps) {
    const { props } = usePage<SharedPageProps>();
    const stages = props.app.stages;

    const [showIngest, setShowIngest] = useState(false);
    const [replyTexts, setReplyTexts] = useState<Record<number, string>>(() => {
        const init: Record<number, string> = {};
        for (const m of messages) {
            if (m.suggested_reply) init[m.id] = m.suggested_reply;
        }
        return init;
    });

    const ingestForm = useForm({
        channel: 'email' as 'email' | 'whatsapp',
        sender_name: '',
        sender_contact: '',
        subject: '',
        body: '',
        job_application_id: '',
    });

    const filterBy = (next: { channel?: string; only_pending?: boolean }) => {
        router.get(
            '/comunicacoes',
            {
                channel: next.channel ?? filters.channel ?? '',
                only_pending: next.only_pending ?? filters.only_pending ? '1' : '',
            },
            { preserveState: true }
        );
    };

    const submitIngest = (e: React.FormEvent) => {
        e.preventDefault();
        ingestForm.post('/comunicacoes/registrar', {
            onSuccess: () => {
                ingestForm.reset();
                setShowIngest(false);
            },
        });
    };

    const sendReply = (msg: CommunicationMessage) => {
        const text = (replyTexts[msg.id] ?? msg.suggested_reply ?? '').trim();
        if (!text) return;
        router.post(`/comunicacoes/${msg.id}/responder`, { reply_body: text }, { preserveScroll: true });
    };

    return (
        <AppLayout
            title="Monitoramento de E-mail e WhatsApp"
            subtitle="A IA identifica convites, testes, aprovações e pendências de resposta, atualizando etapas automaticamente."
            actions={
                <button
                    type="button"
                    onClick={() => setShowIngest((v) => !v)}
                    className="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
                >
                    <Plus className="h-4 w-4" /> Registrar / Simular Mensagem
                </button>
            }
        >
            {/* Simulate / Log Inbound Message Panel */}
            {showIngest && (
                <form onSubmit={submitIngest} className="rounded-2xl border border-indigo-200 bg-white p-5 shadow-2xs space-y-4">
                    <div className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">Registrar Mensagem Recebida (E-mail ou WhatsApp)</h2>
                            <p className="text-xs text-slate-500">
                                A IA classificará o conteúdo, atualizará a etapa da candidatura vinculada e sugerirá resposta se necessário.
                            </p>
                        </div>
                        <button type="button" onClick={() => setShowIngest(false)} className="text-slate-400 hover:text-slate-600">
                            <X className="h-4 w-4" />
                        </button>
                    </div>

                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <select
                            value={ingestForm.data.channel}
                            onChange={(e) => ingestForm.setData('channel', e.target.value as 'email' | 'whatsapp')}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="email">E-mail</option>
                            <option value="whatsapp">WhatsApp (API Oficial)</option>
                        </select>
                        <input
                            type="text"
                            placeholder="Nome do recrutador"
                            value={ingestForm.data.sender_name}
                            onChange={(e) => ingestForm.setData('sender_name', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <input
                            type="text"
                            required
                            placeholder={ingestForm.data.channel === 'email' ? 'E-mail do remetente *' : 'Telefone WhatsApp *'}
                            value={ingestForm.data.sender_contact}
                            onChange={(e) => ingestForm.setData('sender_contact', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <select
                            value={ingestForm.data.job_application_id}
                            onChange={(e) => ingestForm.setData('job_application_id', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">Detectar candidatura automaticamente</option>
                            {applications.map((a) => (
                                <option key={a.id} value={a.id}>
                                    {a.label}
                                </option>
                            ))}
                        </select>
                    </div>

                    {ingestForm.data.channel === 'email' && (
                        <input
                            type="text"
                            placeholder="Assunto do e-mail"
                            value={ingestForm.data.subject}
                            onChange={(e) => ingestForm.setData('subject', e.target.value)}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                    )}

                    <textarea
                        rows={3}
                        required
                        placeholder="Cole o conteúdo da mensagem recebida do recrutador..."
                        value={ingestForm.data.body}
                        onChange={(e) => ingestForm.setData('body', e.target.value)}
                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                    />

                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setShowIngest(false)}
                            className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            disabled={ingestForm.processing}
                            className="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                        >
                            Processar com IA
                        </button>
                    </div>
                </form>
            )}

            {/* Channel Filter Strip */}
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="inline-flex rounded-xl border border-slate-200 bg-white p-1">
                    {[
                        { value: '', label: 'Todos os canais' },
                        { value: 'email', label: 'E-mail' },
                        { value: 'whatsapp', label: 'WhatsApp' },
                    ].map((tab) => {
                        const active = (filters.channel ?? '') === tab.value;
                        return (
                            <button
                                key={tab.value}
                                type="button"
                                onClick={() => filterBy({ channel: tab.value })}
                                className={`rounded-lg px-3.5 py-1.5 text-xs font-semibold cursor-pointer ${
                                    active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'
                                }`}
                            >
                                {tab.label}
                            </button>
                        );
                    })}
                </div>

                <label className="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        checked={Boolean(filters.only_pending)}
                        onChange={(e) => filterBy({ only_pending: e.target.checked })}
                        className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    />
                    Mostrar apenas mensagens aguardando resposta
                </label>
            </div>

            {/* Messages Feed */}
            <div className="space-y-4">
                {messages.length === 0 ? (
                    <div className="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                        Nenhuma mensagem encontrada para este filtro.
                    </div>
                ) : (
                    messages.map((msg) => (
                        <article
                            key={msg.id}
                            className={`rounded-2xl border bg-white p-5 shadow-2xs space-y-3 ${
                                msg.requires_reply && !msg.replied_at ? 'border-indigo-300' : 'border-slate-200/80'
                            }`}
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <ChannelBadge channel={msg.channel} />
                                        <ClassificationBadge classification={msg.classification} />
                                        {msg.detected_stage && (
                                            <StageBadge stage={msg.detected_stage} stages={stages} short />
                                        )}
                                        {msg.requires_reply && !msg.replied_at && (
                                            <span className="rounded-full bg-rose-50 border border-rose-200 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                                                Requer resposta
                                            </span>
                                        )}
                                    </div>
                                    <h3 className="text-sm font-bold text-slate-900">
                                        {msg.subject || `Mensagem de ${msg.sender_name || msg.sender_contact}`}
                                    </h3>
                                    <p className="text-xs text-slate-500">
                                        De: <span className="font-medium text-slate-700">{msg.sender_name || msg.sender_contact}</span>{' '}
                                        ({msg.sender_contact}) · {formatDateTime(msg.received_at)}
                                        {msg.application?.opportunity && (
                                            <>
                                                {' '}
                                                · Processo:{' '}
                                                <span className="font-semibold text-indigo-700">
                                                    {msg.application.opportunity.company} — {msg.application.opportunity.title}
                                                </span>
                                            </>
                                        )}
                                    </p>
                                </div>
                            </div>

                            {msg.ai_summary && (
                                <div className="rounded-xl bg-indigo-50/50 border border-indigo-100 px-3.5 py-2 text-xs text-indigo-950">
                                    <span className="font-semibold">Resumo da IA:</span> {msg.ai_summary}
                                </div>
                            )}

                            <p className="text-sm text-slate-700 whitespace-pre-line bg-slate-50 rounded-xl p-3.5 border border-slate-100">
                                {msg.body}
                            </p>

                            {msg.replied_at ? (
                                <div className="rounded-xl bg-emerald-50 border border-emerald-200/70 p-3 text-xs text-emerald-900 space-y-1">
                                    <p className="font-semibold flex items-center gap-1.5">
                                        <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />
                                        Respondido em {formatDateTime(msg.replied_at)}
                                    </p>
                                    <p className="text-emerald-800">{msg.reply_body}</p>
                                </div>
                            ) : (
                                (msg.requires_reply || msg.suggested_reply) && (
                                    <div className="space-y-2 pt-1">
                                        <label className="block text-xs font-semibold text-slate-700">
                                            Sugestão de resposta (requer sua autorização antes de enviar):
                                        </label>
                                        <textarea
                                            rows={2}
                                            value={replyTexts[msg.id] ?? msg.suggested_reply ?? ''}
                                            onChange={(e) => setReplyTexts({ ...replyTexts, [msg.id]: e.target.value })}
                                            className="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                                        />
                                        <div className="flex justify-end">
                                            <button
                                                type="button"
                                                onClick={() => sendReply(msg)}
                                                className="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                                            >
                                                <Send className="h-3.5 w-3.5" /> Autorizar e Enviar Resposta
                                            </button>
                                        </div>
                                    </div>
                                )
                            )}
                        </article>
                    ))
                )}
            </div>

            {/* Official Webhooks Reference */}
            <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-3">
                <div className="flex items-center gap-2">
                    <Webhook className="h-4 w-4 text-indigo-600" />
                    <h2 className="text-sm font-semibold text-slate-900">Endpoints Oficiais de Integração (Webhooks)</h2>
                </div>
                <p className="text-xs text-slate-500">
                    Conecte encaminhamento de e-mails (Mailgun/Postmark/IMAP) e a API Oficial do WhatsApp Business (Meta Cloud API) sem automações não autorizadas.
                </p>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <div className="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                        <span className="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                            <Mail className="h-3.5 w-3.5 text-indigo-600" /> Webhook de E-mail (POST)
                        </span>
                        <code className="block mt-1.5 font-mono text-[11px] text-slate-600 break-all">{webhooks.email_url}</code>
                    </div>
                    <div className="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                        <span className="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                            <MessageCircle className="h-3.5 w-3.5 text-emerald-600" /> Webhook WhatsApp Cloud API (GET/POST)
                        </span>
                        <code className="block mt-1.5 font-mono text-[11px] text-slate-600 break-all">{webhooks.whatsapp_url}</code>
                    </div>
                </div>
            </section>
        </AppLayout>
    );
}
