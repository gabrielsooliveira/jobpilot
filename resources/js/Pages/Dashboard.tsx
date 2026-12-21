import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Briefcase,
    Calendar,
    Check,
    CheckCircle2,
    Clock,
    Filter,
    FlaskConical,
    MessageSquareWarning,
    Send,
    Sparkles,
    TrendingUp,
    X,
} from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { formatDateTime, formatSalary, ScoreBadge, StageBadge } from '@/components/Badges';
import type {
    JobApplication,
    JobOpportunity,
    PendingApproval,
    RoutineRun,
    SharedPageProps,
    StageOption,
} from '@/types/jobpilot';

interface DashboardProps {
    kpis: {
        total_jobs: number;
        compatible_jobs: number;
        applications_submitted: number;
        awaiting_analysis: number;
        interviews_scheduled: number;
        pending_tests: number;
        messages_needing_reply: number;
        active_processes: number;
        interview_conversion_rate: number;
    };
    stageCounts: Array<StageOption & { count: number }>;
    topOpportunities: JobOpportunity[];
    upcomingSteps: JobApplication[];
    pendingApprovals: PendingApproval[];
    latestRun: RoutineRun | null;
    profileTips: string[];
    platforms: Array<{ id: number; name: string; slug: string }>;
    filters: Record<string, string>;
}

export default function Dashboard({
    kpis,
    stageCounts,
    topOpportunities,
    upcomingSteps,
    pendingApprovals,
    latestRun,
    profileTips,
    platforms,
    filters,
}: DashboardProps) {
    const { props } = usePage<SharedPageProps>();
    const stages = props.app.stages;

    const [showFilters, setShowFilters] = useState(Object.values(filters || {}).some(Boolean));
    const [form, setForm] = useState({
        company: filters?.company ?? '',
        role: filters?.role ?? '',
        platform_id: filters?.platform_id ?? '',
        location: filters?.location ?? '',
        date_from: filters?.date_from ?? '',
        stage: filters?.stage ?? '',
    });

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/', form, { preserveState: true, preserveScroll: true });
    };

    const clearFilters = () => {
        const empty = { company: '', role: '', platform_id: '', location: '', date_from: '', stage: '' };
        setForm(empty);
        router.get('/', {}, { preserveState: true });
    };

    const kpiCards = [
        { label: 'Vagas encontradas', value: kpis.total_jobs, icon: Briefcase, tone: 'text-slate-700 bg-slate-100' },
        { label: 'Vagas compatíveis', value: kpis.compatible_jobs, icon: Sparkles, tone: 'text-emerald-700 bg-emerald-50' },
        { label: 'Candidaturas realizadas', value: kpis.applications_submitted, icon: Send, tone: 'text-indigo-700 bg-indigo-50' },
        { label: 'Aguardando análise', value: kpis.awaiting_analysis, icon: Clock, tone: 'text-amber-700 bg-amber-50' },
        { label: 'Entrevistas agendadas', value: kpis.interviews_scheduled, icon: Calendar, tone: 'text-emerald-700 bg-emerald-50' },
        { label: 'Testes pendentes', value: kpis.pending_tests, icon: FlaskConical, tone: 'text-orange-700 bg-orange-50' },
        { label: 'Mensagens p/ responder', value: kpis.messages_needing_reply, icon: MessageSquareWarning, tone: 'text-rose-700 bg-rose-50' },
        { label: 'Processos em andamento', value: kpis.active_processes, icon: CheckCircle2, tone: 'text-violet-700 bg-violet-50' },
        {
            label: 'Conversão em entrevistas',
            value: `${kpis.interview_conversion_rate}%`,
            icon: TrendingUp,
            tone: 'text-teal-700 bg-teal-50',
        },
    ];

    return (
        <AppLayout
            title="Visão Geral"
            subtitle="Acompanhe vagas, candidaturas, entrevistas e pendências em um único lugar."
            actions={
                <button
                    type="button"
                    onClick={() => setShowFilters((s) => !s)}
                    className="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                >
                    <Filter className="h-4 w-4 text-slate-500" />
                    Filtros
                </button>
            }
        >
            {/* Collapsible Filter Bar */}
            {showFilters && (
                <form
                    onSubmit={applyFilters}
                    className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3"
                >
                    <input
                        type="text"
                        placeholder="Empresa"
                        value={form.company}
                        onChange={(e) => setForm({ ...form, company: e.target.value })}
                        className="rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    />
                    <input
                        type="text"
                        placeholder="Cargo"
                        value={form.role}
                        onChange={(e) => setForm({ ...form, role: e.target.value })}
                        className="rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    />
                    <select
                        value={form.platform_id}
                        onChange={(e) => setForm({ ...form, platform_id: e.target.value })}
                        className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none"
                    >
                        <option value="">Todas as plataformas</option>
                        {platforms.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.name}
                            </option>
                        ))}
                    </select>
                    <input
                        type="text"
                        placeholder="Localização"
                        value={form.location}
                        onChange={(e) => setForm({ ...form, location: e.target.value })}
                        className="rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    />
                    <select
                        value={form.stage}
                        onChange={(e) => setForm({ ...form, stage: e.target.value })}
                        className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white focus:border-indigo-500 focus:outline-none"
                    >
                        <option value="">Todas as etapas</option>
                        {stages.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.order}. {s.label}
                            </option>
                        ))}
                    </select>
                    <div className="flex gap-2">
                        <input
                            type="date"
                            value={form.date_from}
                            onChange={(e) => setForm({ ...form, date_from: e.target.value })}
                            className="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <button
                            type="submit"
                            className="rounded-xl bg-slate-900 px-3.5 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
                        >
                            Filtrar
                        </button>
                        <button
                            type="button"
                            onClick={clearFilters}
                            className="rounded-xl border border-slate-200 px-2.5 py-2 text-slate-500 hover:bg-slate-50 cursor-pointer"
                            title="Limpar filtros"
                        >
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                </form>
            )}

            {/* 9 KPI Cards */}
            <section className="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3.5">
                {kpiCards.map((card) => {
                    const Icon = card.icon;
                    return (
                        <div
                            key={card.label}
                            className="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs flex items-start justify-between gap-3"
                        >
                            <div>
                                <p className="text-xs font-medium text-slate-500">{card.label}</p>
                                <p className="mt-1.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
                                    {card.value}
                                </p>
                            </div>
                            <div className={`rounded-xl p-2 ${card.tone}`}>
                                <Icon className="h-4 w-4" />
                            </div>
                        </div>
                    );
                })}
            </section>

            {/* 12-Stage Funnel Strip */}
            <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <div className="flex items-center justify-between mb-3.5">
                    <div>
                        <h2 className="text-sm font-semibold text-slate-900">Funil dos Processos Seletivos (12 etapas)</h2>
                        <p className="text-xs text-slate-500">Clique em qualquer etapa para ver as candidaturas correspondentes.</p>
                    </div>
                    <Link
                        href="/candidaturas"
                        className="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700"
                    >
                        Abrir painel completo <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2">
                    {stageCounts.map((st) => (
                        <Link
                            key={st.value}
                            href={`/candidaturas?stage=${st.value}`}
                            className={`rounded-xl border p-2.5 transition-colors hover:border-indigo-300 hover:bg-indigo-50/40 ${
                                st.count > 0 ? 'border-slate-200 bg-slate-50/70' : 'border-slate-100 bg-white opacity-70'
                            }`}
                        >
                            <div className="flex items-center justify-between">
                                <span className="text-[11px] font-medium text-slate-400">#{st.order}</span>
                                <span
                                    className={`text-sm font-bold tabular-nums ${
                                        st.count > 0 ? 'text-slate-900' : 'text-slate-400'
                                    }`}
                                >
                                    {st.count}
                                </span>
                            </div>
                            <p className="mt-1 text-xs font-medium text-slate-700 truncate" title={st.label}>
                                {st.short_label}
                            </p>
                        </Link>
                    ))}
                </div>
            </section>

            {/* Two-Column Action & Priority Layout */}
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* Left 2 cols: Upcoming Deadlines + Top Compatible Jobs */}
                <div className="lg:col-span-2 space-y-6">
                    {/* Upcoming Steps */}
                    <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between mb-4">
                            <h2 className="text-sm font-semibold text-slate-900">Próximas Entrevistas e Prazos</h2>
                            <Link href="/candidaturas" className="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                                Ver todos
                            </Link>
                        </div>

                        {upcomingSteps.length === 0 ? (
                            <p className="text-sm text-slate-500">Nenhuma entrevista ou prazo agendado nos próximos dias.</p>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {upcomingSteps.map((app) => (
                                    <div key={app.id} className="py-3 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-sm font-semibold text-slate-900 truncate">
                                                {app.opportunity?.company} — {app.opportunity?.title}
                                            </p>
                                            <p className="text-xs text-slate-500 mt-0.5">
                                                {app.next_step_description || 'Etapa agendada'}
                                                {app.recruiter_name ? ` · Contato: ${app.recruiter_name}` : ''}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2.5 shrink-0">
                                            <StageBadge stage={app.stage} stages={stages} short />
                                            <span className="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums">
                                                {formatDateTime(app.next_step_at)}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    {/* Top Compatible Jobs */}
                    <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between mb-4">
                            <div>
                                <h2 className="text-sm font-semibold text-slate-900">Vagas Mais Compatíveis com seu Perfil</h2>
                                <p className="text-xs text-slate-500">Ordenadas por aderência calculada pela IA.</p>
                            </div>
                            <Link href="/vagas" className="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                Gerenciar vagas
                            </Link>
                        </div>

                        <div className="divide-y divide-slate-100">
                            {topOpportunities.map((job) => (
                                <div key={job.id} className="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div className="min-w-0 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-sm font-semibold text-slate-900">{job.title}</span>
                                            <ScoreBadge score={job.compatibility_score} />
                                        </div>
                                        <p className="text-xs text-slate-500">
                                            {job.company} · {job.platform?.name ?? 'Direta'} · {job.location || job.work_model} ·{' '}
                                            {formatSalary(job.salary_min, job.salary_max, job.salary_currency)}
                                        </p>
                                        {job.recommendation_reason && (
                                            <p className="text-xs text-slate-600 line-clamp-2">{job.recommendation_reason}</p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2 shrink-0">
                                        {job.application && <StageBadge stage={job.application.stage} stages={stages} short />}
                                        {job.application &&
                                            ['vaga_identificada', 'vaga_analisada'].includes(job.application.stage) && (
                                                <button
                                                    type="button"
                                                    onClick={() => router.post(`/vagas/${job.id}/candidatar`, {}, { preserveScroll: true })}
                                                    className="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                                                >
                                                    Candidatar
                                                </button>
                                            )}
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>

                {/* Right col: Pending Approvals + Daily Digest + AI Tips */}
                <div className="space-y-6">
                    {/* Pending Approvals */}
                    <section className="rounded-2xl border border-amber-200/80 bg-white p-5 shadow-2xs">
                        <div className="flex items-center justify-between mb-3.5">
                            <h2 className="text-sm font-semibold text-slate-900">Precisa da sua Atenção</h2>
                            <Link href="/aprovacoes" className="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                                Ver fila ({pendingApprovals.length})
                            </Link>
                        </div>

                        {pendingApprovals.length === 0 ? (
                            <p className="text-sm text-slate-500">Tudo em dia! Nenhuma aprovação pendente no momento.</p>
                        ) : (
                            <div className="space-y-3">
                                {pendingApprovals.map((item) => (
                                    <div key={item.id} className="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 space-y-2">
                                        <p className="text-xs font-semibold text-slate-900">{item.title}</p>
                                        <p className="text-xs text-slate-600 line-clamp-2">{item.description}</p>
                                        <div className="flex items-center gap-2 pt-1">
                                            <button
                                                type="button"
                                                onClick={() => router.post(`/aprovacoes/${item.id}/aprovar`, {}, { preserveScroll: true })}
                                                className="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer"
                                            >
                                                <Check className="h-3.5 w-3.5" /> Aprovar
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => router.post(`/aprovacoes/${item.id}/recusar`, {}, { preserveScroll: true })}
                                                className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer"
                                            >
                                                Recusar
                                            </button>
                                            <Link
                                                href="/aprovacoes"
                                                className="ml-auto text-xs font-medium text-indigo-600 hover:underline"
                                            >
                                                Revisar
                                            </Link>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </section>

                    {/* Latest Daily Routine Digest */}
                    {latestRun && (
                        <section className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                            <div className="flex items-center justify-between mb-2.5">
                                <h2 className="text-sm font-semibold text-slate-900">Último Resumo Diário</h2>
                                <Link href="/rotina" className="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                                    Detalhes
                                </Link>
                            </div>
                            <pre className="whitespace-pre-wrap font-sans text-xs leading-relaxed text-slate-600 bg-slate-50 rounded-xl p-3 border border-slate-100">
                                {latestRun.summary}
                            </pre>
                        </section>
                    )}

                    {/* AI Profile Tips */}
                    {profileTips.length > 0 && (
                        <section className="rounded-2xl border border-indigo-100 bg-indigo-50/40 p-5">
                            <div className="flex items-center gap-2 mb-2.5">
                                <Sparkles className="h-4 w-4 text-indigo-600" />
                                <h2 className="text-sm font-semibold text-indigo-950">Sugestões da IA para seu Perfil</h2>
                            </div>
                            <ul className="space-y-2 text-xs leading-relaxed text-indigo-900/80 list-disc pl-4">
                                {profileTips.map((tip, i) => (
                                    <li key={i}>{tip}</li>
                                ))}
                            </ul>
                        </section>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
