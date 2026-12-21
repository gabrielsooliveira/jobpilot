import { router } from '@inertiajs/react';
import { CalendarClock, CheckCircle2, Globe, Play } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { formatDateTime } from '@/components/Badges';
import type { RoutineRun } from '@/types/jobpilot';

interface RoutineIndexProps {
    runs: RoutineRun[];
    scheduleTime: string;
}

const DEFAULT_STEPS = [
    { number: 1, name: 'Busca', detail: 'Pesquisa novas oportunidades nas plataformas integradas.' },
    { number: 2, name: 'Análise', detail: 'Avalia compatibilidade das vagas com seu perfil profissional.' },
    { number: 3, name: 'Candidaturas', detail: 'Prepara ou realiza inscrições respeitando seu nível de autonomia.' },
    { number: 4, name: 'E-mails', detail: 'Verifica e classifica comunicações relacionadas aos processos.' },
    { number: 5, name: 'WhatsApp', detail: 'Identifica mensagens de recrutadores e pendências de resposta.' },
    { number: 6, name: 'Atualização', detail: 'Atualiza o painel de 12 etapas e recomendações de currículo.' },
    { number: 7, name: 'Notificação', detail: 'Gera o resumo diário com tudo que precisa da sua atenção.' },
];

export default function RoutineIndex({ runs, scheduleTime }: RoutineIndexProps) {
    const [running, setRunning] = useState(false);
    const latest = runs[0] ?? null;

    const trigger = (syncExternal: boolean) => {
        setRunning(true);
        router.post(
            '/rotina/executar',
            { sync_external: syncExternal },
            { onFinish: () => setRunning(false) }
        );
    };

    const stepsToDisplay = latest?.steps && latest.steps.length > 0 ? latest.steps : DEFAULT_STEPS;

    return (
        <AppLayout
            title="Rotina Automatizada Diária"
            subtitle={`Agendamento ativo: ${scheduleTime}`}
            actions={
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        disabled={running}
                        onClick={() => trigger(true)}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer disabled:opacity-60"
                    >
                        <Globe className="h-4 w-4 text-indigo-600" />
                        {running ? 'Executando...' : 'Rodar + Buscar APIs'}
                    </button>
                </div>
            }
        >
            {/* 7-Step Visual Pipeline */}
            <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">Fluxo das 7 Etapas Diárias</h2>
                        <p className="text-xs text-slate-500">
                            {latest
                                ? `Última execução em ${formatDateTime(latest.started_at)} (${latest.trigger})`
                                : 'Pronto para a primeira execução.'}
                        </p>
                    </div>
                    <button
                        type="button"
                        disabled={running}
                        onClick={() => trigger(false)}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer disabled:opacity-60"
                    >
                        <Play className="h-3.5 w-3.5" /> Executar Agora (Base Local)
                    </button>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5">
                    {stepsToDisplay.map((step) => (
                        <div
                            key={step.number}
                            className="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 flex flex-col justify-between gap-2"
                        >
                            <div>
                                <div className="flex items-center justify-between">
                                    <span className="text-[11px] font-bold text-indigo-600">Etapa {step.number}</span>
                                    <CheckCircle2 className="h-3.5 w-3.5 text-emerald-500" />
                                </div>
                                <h3 className="mt-1 text-xs font-bold text-slate-900">{step.name}</h3>
                            </div>
                            <p className="text-[11px] leading-snug text-slate-600">{step.detail}</p>
                        </div>
                    ))}
                </div>
            </section>

            {/* Latest Daily Summary */}
            {latest?.summary && (
                <section className="rounded-2xl border border-indigo-200/70 bg-white p-5 shadow-2xs space-y-2.5">
                    <div className="flex items-center gap-2">
                        <CalendarClock className="h-4 w-4 text-indigo-600" />
                        <h2 className="text-sm font-semibold text-slate-900">Resumo Diário (Daily Digest)</h2>
                    </div>
                    <pre className="whitespace-pre-wrap font-sans text-sm leading-relaxed text-slate-700 bg-slate-50 rounded-xl p-4 border border-slate-100">
                        {latest.summary}
                    </pre>
                </section>
            )}

            {/* Run History Table */}
            <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <h2 className="text-sm font-semibold text-slate-900 mb-3.5">Histórico de Execuções</h2>
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-xs">
                        <thead>
                            <tr className="border-b border-slate-200 text-slate-500">
                                <th className="py-2 pr-4 font-semibold">Data</th>
                                <th className="py-2 pr-4 font-semibold">Origem</th>
                                <th className="py-2 pr-4 font-semibold">Status</th>
                                <th className="py-2 pr-4 font-semibold">Vagas</th>
                                <th className="py-2 pr-4 font-semibold">Analisadas</th>
                                <th className="py-2 pr-4 font-semibold">Candidaturas</th>
                                <th className="py-2 pr-4 font-semibold">Aprovações</th>
                                <th className="py-2 font-semibold">Atualizações</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100 text-slate-700">
                            {runs.map((run) => (
                                <tr key={run.id}>
                                    <td className="py-2.5 pr-4 font-medium tabular-nums">{formatDateTime(run.started_at)}</td>
                                    <td className="py-2.5 pr-4 capitalize">{run.trigger}</td>
                                    <td className="py-2.5 pr-4">
                                        <span
                                            className={`rounded-full px-2 py-0.5 font-semibold ${
                                                run.status === 'completed'
                                                    ? 'bg-emerald-50 text-emerald-700'
                                                    : 'bg-rose-50 text-rose-700'
                                            }`}
                                        >
                                            {run.status === 'completed' ? 'Concluída' : run.status}
                                        </span>
                                    </td>
                                    <td className="py-2.5 pr-4 tabular-nums">{run.jobs_found}</td>
                                    <td className="py-2.5 pr-4 tabular-nums">{run.jobs_analyzed}</td>
                                    <td className="py-2.5 pr-4 tabular-nums">{run.applications_submitted}</td>
                                    <td className="py-2.5 pr-4 tabular-nums">{run.approvals_created}</td>
                                    <td className="py-2.5 tabular-nums">{run.stages_updated}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </AppLayout>
    );
}
