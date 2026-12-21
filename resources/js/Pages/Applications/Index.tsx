import { router, useForm, usePage } from '@inertiajs/react';
import { Calendar, Columns3, History, List, Mail, Phone, UserCheck, X } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { ChannelBadge, formatDateTime, ScoreBadge, StageBadge } from '@/components/Badges';
import type { JobApplication, SharedPageProps } from '@/types/jobpilot';

interface ApplicationsIndexProps {
    applications: JobApplication[];
    platforms: Array<{ id: number; name: string }>;
    filters: Record<string, string>;
}

export default function ApplicationsIndex({ applications, platforms, filters }: ApplicationsIndexProps) {
    const { props } = usePage<SharedPageProps>();
    const stages = props.app.stages;

    const [viewMode, setViewMode] = useState<'list' | 'board'>('list');
    const [selectedId, setSelectedId] = useState<number | null>(applications[0]?.id ?? null);
    const [filterForm, setFilterForm] = useState({
        company: filters?.company ?? '',
        role: filters?.role ?? '',
        platform_id: filters?.platform_id ?? '',
        location: filters?.location ?? '',
        stage: filters?.stage ?? '',
    });

    const selected = applications.find((a) => a.id === selectedId) ?? null;

    const detailsForm = useForm({
        recruiter_name: selected?.recruiter_name ?? '',
        recruiter_email: selected?.recruiter_email ?? '',
        recruiter_phone: selected?.recruiter_phone ?? '',
        next_step_at: selected?.next_step_at ? selected.next_step_at.slice(0, 16) : '',
        next_step_description: selected?.next_step_description ?? '',
        notes: selected?.notes ?? '',
    });

    const openDetails = (app: JobApplication) => {
        setSelectedId(app.id);
        detailsForm.setData({
            recruiter_name: app.recruiter_name ?? '',
            recruiter_email: app.recruiter_email ?? '',
            recruiter_phone: app.recruiter_phone ?? '',
            next_step_at: app.next_step_at ? app.next_step_at.slice(0, 16) : '',
            next_step_description: app.next_step_description ?? '',
            notes: app.notes ?? '',
        });
    };

    const handleStageChange = (appId: number, newStage: string) => {
        router.patch(
            `/candidaturas/${appId}/etapa`,
            { stage: newStage },
            { preserveScroll: true }
        );
    };

    const saveDetails = (e: React.FormEvent) => {
        e.preventDefault();
        if (!selected) return;
        detailsForm.patch(`/candidaturas/${selected.id}/detalhes`, { preserveScroll: true });
    };

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/candidaturas', filterForm, { preserveState: true });
    };

    return (
        <AppLayout
            title="Gestão de Candidaturas"
            subtitle="Acompanhe cada processo seletivo pelas 12 etapas com histórico completo."
            actions={
                <div className="inline-flex rounded-xl border border-slate-200 bg-white p-1">
                    <button
                        type="button"
                        onClick={() => setViewMode('list')}
                        className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer ${
                            viewMode === 'list' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'
                        }`}
                    >
                        <List className="h-3.5 w-3.5" /> Lista
                    </button>
                    <button
                        type="button"
                        onClick={() => setViewMode('board')}
                        className={`inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold cursor-pointer ${
                            viewMode === 'board' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'
                        }`}
                    >
                        <Columns3 className="h-3.5 w-3.5" /> Quadro
                    </button>
                </div>
            }
        >
            {/* Compact Filter Bar */}
            <form
                onSubmit={applyFilters}
                className="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5"
            >
                <input
                    type="text"
                    placeholder="Empresa"
                    value={filterForm.company}
                    onChange={(e) => setFilterForm({ ...filterForm, company: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                />
                <input
                    type="text"
                    placeholder="Cargo"
                    value={filterForm.role}
                    onChange={(e) => setFilterForm({ ...filterForm, role: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                />
                <select
                    value={filterForm.platform_id}
                    onChange={(e) => setFilterForm({ ...filterForm, platform_id: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                >
                    <option value="">Plataforma</option>
                    {platforms.map((p) => (
                        <option key={p.id} value={p.id}>
                            {p.name}
                        </option>
                    ))}
                </select>
                <select
                    value={filterForm.stage}
                    onChange={(e) => setFilterForm({ ...filterForm, stage: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                >
                    <option value="">Todas as 12 etapas</option>
                    {stages.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.order}. {s.label}
                        </option>
                    ))}
                </select>
                <input
                    type="text"
                    placeholder="Localização"
                    value={filterForm.location}
                    onChange={(e) => setFilterForm({ ...filterForm, location: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                />
                <button
                    type="submit"
                    className="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
                >
                    Filtrar
                </button>
            </form>

            {viewMode === 'board' ? (
                /* Simplified Horizontal Board across Active Stages */
                <div className="flex gap-3.5 overflow-x-auto pb-4">
                    {stages.map((st) => {
                        const colItems = applications.filter((a) => a.stage === st.value);
                        return (
                            <div
                                key={st.value}
                                className="w-64 shrink-0 rounded-2xl border border-slate-200/80 bg-white/80 p-3 space-y-2.5"
                            >
                                <div className="flex items-center justify-between px-1">
                                    <span className="text-xs font-bold text-slate-800">
                                        {st.order}. {st.short_label}
                                    </span>
                                    <span className="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600 tabular-nums">
                                        {colItems.length}
                                    </span>
                                </div>
                                <div className="space-y-2">
                                    {colItems.length === 0 ? (
                                        <p className="text-[11px] text-slate-400 px-1 py-4 text-center">Vazio</p>
                                    ) : (
                                        colItems.map((app) => (
                                            <button
                                                key={app.id}
                                                type="button"
                                                onClick={() => {
                                                    openDetails(app);
                                                    setViewMode('list');
                                                }}
                                                className="w-full text-left rounded-xl border border-slate-200 bg-white p-3 shadow-2xs hover:border-indigo-300 transition-colors cursor-pointer space-y-1.5"
                                            >
                                                <p className="text-xs font-bold text-slate-900 line-clamp-2">
                                                    {app.opportunity?.title}
                                                </p>
                                                <p className="text-[11px] text-slate-500 truncate">{app.opportunity?.company}</p>
                                                <div className="flex items-center justify-between pt-1">
                                                    <ScoreBadge score={app.opportunity?.compatibility_score ?? null} />
                                                    <span className="text-[10px] text-slate-400">
                                                        {app.opportunity?.platform?.name ?? ''}
                                                    </span>
                                                </div>
                                            </button>
                                        ))
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            ) : (
                /* Master-Detail Clean List View */
                <div className="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
                    {/* Left list */}
                    <div className="lg:col-span-3 space-y-2.5">
                        {applications.length === 0 ? (
                            <div className="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                                Nenhuma candidatura encontrada para os filtros selecionados.
                            </div>
                        ) : (
                            applications.map((app) => {
                                const isSelected = selected?.id === app.id;
                                return (
                                    <div
                                        key={app.id}
                                        onClick={() => openDetails(app)}
                                        className={`rounded-2xl border p-4 cursor-pointer transition-all ${
                                            isSelected
                                                ? 'border-indigo-400 bg-white ring-2 ring-indigo-100 shadow-xs'
                                                : 'border-slate-200/80 bg-white hover:border-slate-300'
                                        }`}
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <h3 className="text-sm font-bold text-slate-900">
                                                    {app.opportunity?.title}
                                                </h3>
                                                <p className="text-xs text-slate-500 mt-0.5">
                                                    {app.opportunity?.company} · {app.opportunity?.platform?.name ?? 'Direta'} ·{' '}
                                                    {app.opportunity?.location}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <ScoreBadge score={app.opportunity?.compatibility_score ?? null} />
                                                <StageBadge stage={app.stage} stages={stages} short />
                                            </div>
                                        </div>

                                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                            <span>
                                                {app.next_step_at ? (
                                                    <span className="inline-flex items-center gap-1 font-medium text-indigo-700">
                                                        <Calendar className="h-3.5 w-3.5" />
                                                        {formatDateTime(app.next_step_at)} — {app.next_step_description}
                                                    </span>
                                                ) : (
                                                    `Última atividade: ${formatDateTime(app.last_activity_at)}`
                                                )}
                                            </span>
                                            <select
                                                value={app.stage}
                                                onClick={(e) => e.stopPropagation()}
                                                onChange={(e) => handleStageChange(app.id, e.target.value)}
                                                className="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-xs font-medium text-slate-700"
                                            >
                                                {stages.map((s) => (
                                                    <option key={s.value} value={s.value}>
                                                        {s.order}. {s.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>

                    {/* Right detail inspector */}
                    {selected && (
                        <aside className="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs space-y-5 sticky top-24">
                            <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                                <div>
                                    <h2 className="text-base font-bold text-slate-900">{selected.opportunity?.title}</h2>
                                    <p className="text-xs text-slate-500 mt-0.5">{selected.opportunity?.company}</p>
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        <StageBadge stage={selected.stage} stages={stages} />
                                        <ScoreBadge score={selected.opportunity?.compatibility_score ?? null} />
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setSelectedId(null)}
                                    className="rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                                >
                                    <X className="h-4 w-4" />
                                </button>
                            </div>

                            {/* Recruiter & Next Step Form */}
                            <form onSubmit={saveDetails} className="space-y-3">
                                <h3 className="text-xs font-bold uppercase tracking-wider text-slate-400">
                                    Recrutador e Próximo Passo
                                </h3>
                                <div className="grid grid-cols-1 gap-2.5">
                                    <div className="relative">
                                        <UserCheck className="h-3.5 w-3.5 text-slate-400 absolute left-3 top-2.5" />
                                        <input
                                            type="text"
                                            placeholder="Nome do recrutador"
                                            value={detailsForm.data.recruiter_name}
                                            onChange={(e) => detailsForm.setData('recruiter_name', e.target.value)}
                                            className="w-full rounded-xl border border-slate-200 pl-8 pr-3 py-1.5 text-xs"
                                        />
                                    </div>
                                    <div className="grid grid-cols-2 gap-2">
                                        <div className="relative">
                                            <Mail className="h-3.5 w-3.5 text-slate-400 absolute left-3 top-2.5" />
                                            <input
                                                type="email"
                                                placeholder="E-mail"
                                                value={detailsForm.data.recruiter_email}
                                                onChange={(e) => detailsForm.setData('recruiter_email', e.target.value)}
                                                className="w-full rounded-xl border border-slate-200 pl-8 pr-2.5 py-1.5 text-xs"
                                            />
                                        </div>
                                        <div className="relative">
                                            <Phone className="h-3.5 w-3.5 text-slate-400 absolute left-3 top-2.5" />
                                            <input
                                                type="text"
                                                placeholder="WhatsApp / Tel."
                                                value={detailsForm.data.recruiter_phone}
                                                onChange={(e) => detailsForm.setData('recruiter_phone', e.target.value)}
                                                className="w-full rounded-xl border border-slate-200 pl-8 pr-2.5 py-1.5 text-xs"
                                            />
                                        </div>
                                    </div>
                                    <input
                                        type="datetime-local"
                                        value={detailsForm.data.next_step_at}
                                        onChange={(e) => detailsForm.setData('next_step_at', e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Descrição do próximo passo (ex: Entrevista técnica)"
                                        value={detailsForm.data.next_step_description}
                                        onChange={(e) => detailsForm.setData('next_step_description', e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs"
                                    />
                                    <textarea
                                        rows={2}
                                        placeholder="Anotações pessoais do processo..."
                                        value={detailsForm.data.notes}
                                        onChange={(e) => detailsForm.setData('notes', e.target.value)}
                                        className="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    disabled={detailsForm.processing}
                                    className="w-full rounded-xl bg-slate-900 py-2 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer"
                                >
                                    Salvar Detalhes
                                </button>
                            </form>

                            {/* Stage History Timeline */}
                            <div className="space-y-2.5 border-t border-slate-100 pt-4">
                                <h3 className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-400">
                                    <History className="h-3.5 w-3.5" /> Histórico das Etapas
                                </h3>
                                <ol className="space-y-2.5 border-l-2 border-slate-200 pl-3.5">
                                    {(selected.stage_histories ?? []).map((h) => (
                                        <li key={h.id} className="relative">
                                            <span className="absolute -left-[19px] top-1 h-2.5 w-2.5 rounded-full bg-indigo-500 ring-2 ring-white" />
                                            <p className="text-xs font-semibold text-slate-800">
                                                {stages.find((s) => s.value === h.to_stage)?.label ?? h.to_stage}
                                            </p>
                                            {h.reason && <p className="text-[11px] text-slate-600">{h.reason}</p>}
                                            <p className="text-[10px] text-slate-400">
                                                {formatDateTime(h.created_at)} · origem: {h.actor}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            </div>

                            {/* Linked Messages */}
                            {(selected.messages?.length ?? 0) > 0 && (
                                <div className="space-y-2 border-t border-slate-100 pt-4">
                                    <h3 className="text-xs font-bold uppercase tracking-wider text-slate-400">
                                        Comunicações Recentes
                                    </h3>
                                    {selected.messages!.map((m) => (
                                        <div key={m.id} className="rounded-xl bg-slate-50 p-2.5 border border-slate-100 space-y-1">
                                            <div className="flex items-center justify-between gap-2">
                                                <ChannelBadge channel={m.channel} />
                                                <span className="text-[10px] text-slate-400">{formatDateTime(m.received_at)}</span>
                                            </div>
                                            <p className="text-xs font-medium text-slate-800">{m.ai_summary || m.body}</p>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </aside>
                    )}
                </div>
            )}
        </AppLayout>
    );
}
