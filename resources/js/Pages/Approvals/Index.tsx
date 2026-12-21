import { router } from '@inertiajs/react';
import { Check, ExternalLink, ShieldCheck, X } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { ChannelBadge, formatDateTime } from '@/components/Badges';
import type { PendingApproval } from '@/types/jobpilot';

interface ApprovalsIndexProps {
    pendingApprovals: PendingApproval[];
    history: PendingApproval[];
}

export default function ApprovalsIndex({ pendingApprovals, history }: ApprovalsIndexProps) {
    const [replyDrafts, setReplyDrafts] = useState<Record<number, string>>(() => {
        const init: Record<number, string> = {};
        for (const a of pendingApprovals) {
            if (a.payload?.suggested_reply) {
                init[a.id] = String(a.payload.suggested_reply);
            }
        }
        return init;
    });

    const [questionAnswers, setQuestionAnswers] = useState<Record<number, Record<string, string>>>({});

    const handleApprove = (item: PendingApproval) => {
        const body: Record<string, any> = {};
        if (item.type === 'reply_message') {
            body.reply_body = replyDrafts[item.id] ?? item.payload?.suggested_reply ?? '';
        }
        if (item.type === 'unknown_question') {
            body.answers = questionAnswers[item.id] ?? {};
        }

        router.post(`/aprovacoes/${item.id}/aprovar`, body, { preserveScroll: true });
    };

    const handleReject = (item: PendingApproval) => {
        router.post(`/aprovacoes/${item.id}/recusar`, {}, { preserveScroll: true });
    };

    return (
        <AppLayout
            title="Central de Aprovações"
            subtitle="Nenhuma candidatura semiautomática, pergunta sensível ou resposta externa é enviada sem sua confirmação."
        >
            {/* Pending Queue */}
            <section className="space-y-4">
                {pendingApprovals.length === 0 ? (
                    <div className="rounded-2xl border border-slate-200 bg-white p-10 text-center space-y-2">
                        <ShieldCheck className="h-8 w-8 text-emerald-500 mx-auto" />
                        <p className="text-sm font-semibold text-slate-800">Nenhuma autorização pendente</p>
                        <p className="text-xs text-slate-500">
                            Quando o agente preparar uma candidatura ou sugerir uma resposta de e-mail/WhatsApp, ela aparecerá aqui.
                        </p>
                    </div>
                ) : (
                    pendingApprovals.map((item) => (
                        <article
                            key={item.id}
                            className="rounded-2xl border border-amber-200 bg-white p-5 shadow-2xs space-y-4"
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div className="space-y-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                            {item.type === 'reply_message'
                                                ? 'Resposta a Mensagem'
                                                : item.type === 'unknown_question'
                                                  ? 'Pergunta Adicional'
                                                  : 'Candidatura Preparada'}
                                        </span>
                                        {item.payload?.channel && <ChannelBadge channel={item.payload.channel} />}
                                        <span className="text-xs text-slate-400">{formatDateTime(item.created_at)}</span>
                                    </div>
                                    <h2 className="text-base font-bold text-slate-900">{item.title}</h2>
                                    <p className="text-sm text-slate-600">{item.description}</p>
                                </div>

                                {item.payload?.job_url && (
                                    <a
                                        href={item.payload.job_url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                    >
                                        <ExternalLink className="h-3.5 w-3.5" /> Ver Vaga
                                    </a>
                                )}
                            </div>

                            {/* Form Payload Preview */}
                            {item.payload?.form_payload && (
                                <div className="rounded-xl bg-slate-50 border border-slate-200/70 p-3.5 space-y-2">
                                    <p className="text-xs font-semibold text-slate-700">
                                        Dados verificados do seu perfil que serão utilizados:
                                    </p>
                                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 text-xs">
                                        {Object.entries(item.payload.form_payload).map(([k, v]) => (
                                            <div key={k} className="bg-white rounded-lg border border-slate-100 px-2.5 py-1.5">
                                                <span className="block text-[10px] uppercase tracking-wider text-slate-400">
                                                    {k.replace(/_/g, ' ')}
                                                </span>
                                                <span className="font-medium text-slate-800 break-words">
                                                    {Array.isArray(v) ? v.join(', ') : String(v)}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {/* Unknown Questions Input */}
                            {item.type === 'unknown_question' && Array.isArray(item.payload?.unknown_questions) && (
                                <div className="space-y-2.5 rounded-xl bg-amber-50/50 border border-amber-200/70 p-3.5">
                                    <p className="text-xs font-semibold text-amber-900">
                                        Responda para autorizar a candidatura (o agente nunca inventa respostas):
                                    </p>
                                    {item.payload.unknown_questions.map((q: string, idx: number) => (
                                        <div key={idx} className="space-y-1">
                                            <label className="block text-xs font-medium text-slate-700">{q}</label>
                                            <input
                                                type="text"
                                                placeholder="Sua resposta confirmada..."
                                                value={questionAnswers[item.id]?.[q] ?? ''}
                                                onChange={(e) =>
                                                    setQuestionAnswers((prev) => ({
                                                        ...prev,
                                                        [item.id]: { ...(prev[item.id] ?? {}), [q]: e.target.value },
                                                    }))
                                                }
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm"
                                            />
                                        </div>
                                    ))}
                                </div>
                            )}

                            {/* Editable Suggested Reply */}
                            {item.type === 'reply_message' && (
                                <div className="space-y-2">
                                    {item.message?.body && (
                                        <div className="rounded-xl bg-slate-50 border border-slate-200/70 p-3 text-xs text-slate-600">
                                            <span className="block text-[10px] font-bold uppercase text-slate-400 mb-1">
                                                Mensagem recebida de {item.message.sender_name || item.message.sender_contact}
                                            </span>
                                            {item.message.body}
                                        </div>
                                    )}
                                    <label className="block text-xs font-semibold text-slate-700">
                                        Sugestão de resposta (edite se quiser antes de autorizar):
                                    </label>
                                    <textarea
                                        rows={3}
                                        value={replyDrafts[item.id] ?? ''}
                                        onChange={(e) => setReplyDrafts({ ...replyDrafts, [item.id]: e.target.value })}
                                        className="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none"
                                    />
                                </div>
                            )}

                            <div className="flex flex-wrap items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                                <button
                                    type="button"
                                    onClick={() => handleReject(item)}
                                    className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                >
                                    <X className="h-4 w-4 text-rose-500" /> Recusar
                                </button>
                                <button
                                    type="button"
                                    onClick={() => handleApprove(item)}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 cursor-pointer"
                                >
                                    <Check className="h-4 w-4" />
                                    {item.type === 'reply_message' ? 'Autorizar e Responder' : 'Autorizar Candidatura'}
                                </button>
                            </div>
                        </article>
                    ))
                )}
            </section>

            {/* Decision History */}
            {history.length > 0 && (
                <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                    <h2 className="text-sm font-semibold text-slate-900 mb-3">Histórico de Decisões</h2>
                    <div className="divide-y divide-slate-100">
                        {history.map((h) => (
                            <div key={h.id} className="py-2.5 flex items-center justify-between gap-3 text-xs">
                                <div className="min-w-0">
                                    <p className="font-semibold text-slate-800 truncate">{h.title}</p>
                                    <p className="text-slate-500">{formatDateTime(h.decided_at)}</p>
                                </div>
                                <span
                                    className={`rounded-full px-2.5 py-0.5 font-semibold ${
                                        h.status === 'approved'
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : 'bg-slate-100 text-slate-600'
                                    }`}
                                >
                                    {h.status === 'approved' ? 'Aprovado' : 'Recusado'}
                                </span>
                            </div>
                        ))}
                    </div>
                </section>
            )}
        </AppLayout>
    );
}
