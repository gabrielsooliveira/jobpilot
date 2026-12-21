import { router, useForm, usePage } from '@inertiajs/react';
import {
    Archive,
    ExternalLink,
    Globe,
    Plus,
    RefreshCw,
    Search,
    Send,
    Sparkles,
    X,
} from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { formatSalary, ScoreBadge, StageBadge } from '@/components/Badges';
import type { JobOpportunity, JobPlatform, SharedPageProps } from '@/types/jobpilot';

interface JobsIndexProps {
    opportunities: JobOpportunity[];
    platforms: JobPlatform[];
    filters: Record<string, string>;
}

export default function JobsIndex({ opportunities, platforms, filters }: JobsIndexProps) {
    const { props } = usePage<SharedPageProps>();
    const stages = props.app.stages;

    const [panel, setPanel] = useState<'none' | 'url' | 'manual'>('none');
    const [syncing, setSyncing] = useState(false);

    const [searchFilters, setSearchFilters] = useState({
        search: filters?.search ?? '',
        platform_id: filters?.platform_id ?? '',
        location: filters?.location ?? '',
        work_model: filters?.work_model ?? '',
        min_score: filters?.min_score ?? '',
    });

    const urlForm = useForm({ url: '', job_platform_id: '' });
    const manualForm = useForm({
        title: '',
        company: '',
        job_platform_id: '',
        location: 'Remoto — Brasil',
        work_model: 'remoto',
        contract_type: 'CLT',
        salary_min: '',
        salary_max: '',
        url: '',
        description: '',
        requirements_text: '',
    });

    const applySearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/vagas', searchFilters, { preserveState: true });
    };

    const handleSync = () => {
        setSyncing(true);
        router.post('/vagas/sincronizar', {}, { onFinish: () => setSyncing(false) });
    };

    const submitUrl = (e: React.FormEvent) => {
        e.preventDefault();
        urlForm.post('/vagas/importar-url', {
            onSuccess: () => {
                urlForm.reset();
                setPanel('none');
            },
        });
    };

    const submitManual = (e: React.FormEvent) => {
        e.preventDefault();
        manualForm.post('/vagas', {
            onSuccess: () => {
                manualForm.reset();
                setPanel('none');
            },
        });
    };

    return (
        <AppLayout
            title="Vagas e Análise Inteligente"
            subtitle="Oportunidades ranqueadas por compatibilidade real com seu perfil verificado."
            actions={
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={handleSync}
                        disabled={syncing}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer disabled:opacity-60"
                    >
                        <RefreshCw className={`h-4 w-4 ${syncing ? 'animate-spin' : ''}`} />
                        {syncing ? 'Buscando...' : 'Buscar APIs'}
                    </button>
                    <button
                        type="button"
                        onClick={() => setPanel(panel === 'url' ? 'none' : 'url')}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                    >
                        <Globe className="h-4 w-4 text-indigo-600" />
                        Importar URL
                    </button>
                    <button
                        type="button"
                        onClick={() => setPanel(panel === 'manual' ? 'none' : 'manual')}
                        className="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
                    >
                        <Plus className="h-4 w-4" />
                        Nova Vaga
                    </button>
                </div>
            }
        >
            {/* Import by URL Drawer */}
            {panel === 'url' && (
                <form onSubmit={submitUrl} className="rounded-2xl border border-indigo-200 bg-white p-5 shadow-2xs space-y-3">
                    <div className="flex items-center justify-between">
                        <div>
                            <h2 className="text-sm font-semibold text-slate-900">Importar Vaga por URL</h2>
                            <p className="text-xs text-slate-500">
                                Cole links do LinkedIn, Gupy, Indeed, InfoJobs, Glassdoor, Catho, Trabalha Brasil ou sites de carreiras.
                            </p>
                        </div>
                        <button type="button" onClick={() => setPanel('none')} className="text-slate-400 hover:text-slate-600">
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <input
                            type="url"
                            required
                            placeholder="https://empresa.gupy.io/jobs/..."
                            value={urlForm.data.url}
                            onChange={(e) => urlForm.setData('url', e.target.value)}
                            className="md:col-span-2 rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                        />
                        <select
                            value={urlForm.data.job_platform_id}
                            onChange={(e) => urlForm.setData('job_platform_id', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">Detectar plataforma automaticamente</option>
                            {platforms.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                        <button
                            type="submit"
                            disabled={urlForm.processing}
                            className="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                        >
                            {urlForm.processing ? 'Importando...' : 'Importar e Analisar'}
                        </button>
                    </div>
                </form>
            )}

            {/* Manual Add Job Drawer */}
            {panel === 'manual' && (
                <form onSubmit={submitManual} className="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-sm font-semibold text-slate-900">Cadastrar Vaga Manualmente</h2>
                        <button type="button" onClick={() => setPanel('none')} className="text-slate-400 hover:text-slate-600">
                            <X className="h-4 w-4" />
                        </button>
                    </div>
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <input
                            type="text"
                            required
                            placeholder="Cargo *"
                            value={manualForm.data.title}
                            onChange={(e) => manualForm.setData('title', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <input
                            type="text"
                            required
                            placeholder="Empresa *"
                            value={manualForm.data.company}
                            onChange={(e) => manualForm.setData('company', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <select
                            value={manualForm.data.job_platform_id}
                            onChange={(e) => manualForm.setData('job_platform_id', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="">Plataforma</option>
                            {platforms.map((p) => (
                                <option key={p.id} value={p.id}>
                                    {p.name}
                                </option>
                            ))}
                        </select>
                        <input
                            type="text"
                            placeholder="Localização"
                            value={manualForm.data.location}
                            onChange={(e) => manualForm.setData('location', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <select
                            value={manualForm.data.work_model}
                            onChange={(e) => manualForm.setData('work_model', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="remoto">Remoto</option>
                            <option value="hibrido">Híbrido</option>
                            <option value="presencial">Presencial</option>
                        </select>
                        <select
                            value={manualForm.data.contract_type}
                            onChange={(e) => manualForm.setData('contract_type', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                        >
                            <option value="CLT">CLT</option>
                            <option value="PJ">PJ</option>
                            <option value="Freelance">Freelance</option>
                            <option value="Estágio">Estágio</option>
                        </select>
                        <input
                            type="number"
                            placeholder="Salário mín. (R$)"
                            value={manualForm.data.salary_min}
                            onChange={(e) => manualForm.setData('salary_min', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <input
                            type="number"
                            placeholder="Salário máx. (R$)"
                            value={manualForm.data.salary_max}
                            onChange={(e) => manualForm.setData('salary_max', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <input
                            type="url"
                            placeholder="URL da vaga (opcional)"
                            value={manualForm.data.url}
                            onChange={(e) => manualForm.setData('url', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <input
                            type="text"
                            placeholder="Requisitos separados por vírgula (ex: PHP, Laravel, React, Docker)"
                            value={manualForm.data.requirements_text}
                            onChange={(e) => manualForm.setData('requirements_text', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                    </div>
                    <textarea
                        rows={3}
                        required
                        placeholder="Descrição completa da vaga *"
                        value={manualForm.data.description}
                        onChange={(e) => manualForm.setData('description', e.target.value)}
                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                    />
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setPanel('none')}
                            className="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            disabled={manualForm.processing}
                            className="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                        >
                            Salvar e Analisar com IA
                        </button>
                    </div>
                </form>
            )}

            {/* Filter Bar */}
            <form
                onSubmit={applySearch}
                className="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5"
            >
                <div className="relative lg:col-span-2">
                    <Search className="h-4 w-4 text-slate-400 absolute left-3 top-2.5" />
                    <input
                        type="text"
                        placeholder="Buscar cargo, empresa ou tecnologia..."
                        value={searchFilters.search}
                        onChange={(e) => setSearchFilters({ ...searchFilters, search: e.target.value })}
                        className="w-full rounded-xl border border-slate-200 pl-9 pr-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                    />
                </div>
                <select
                    value={searchFilters.platform_id}
                    onChange={(e) => setSearchFilters({ ...searchFilters, platform_id: e.target.value })}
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
                    value={searchFilters.work_model}
                    onChange={(e) => setSearchFilters({ ...searchFilters, work_model: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                >
                    <option value="">Modelo</option>
                    <option value="remoto">Remoto</option>
                    <option value="hibrido">Híbrido</option>
                    <option value="presencial">Presencial</option>
                </select>
                <select
                    value={searchFilters.min_score}
                    onChange={(e) => setSearchFilters({ ...searchFilters, min_score: e.target.value })}
                    className="rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                >
                    <option value="">Qualquer score</option>
                    <option value="80">80%+ (Muito alta)</option>
                    <option value="70">70%+ (Compatíveis)</option>
                    <option value="50">50%+ (Média/Alta)</option>
                </select>
                <button
                    type="submit"
                    className="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer"
                >
                    Aplicar Filtros
                </button>
            </form>

            {/* Jobs List */}
            <div className="space-y-3.5">
                {opportunities.length === 0 ? (
                    <div className="rounded-2xl border border-slate-200 bg-white p-10 text-center">
                        <p className="text-sm font-medium text-slate-700">Nenhuma vaga encontrada com esses filtros.</p>
                        <p className="text-xs text-slate-500 mt-1">
                            Clique em "Buscar APIs", "Importar URL" ou "Nova Vaga" para adicionar oportunidades.
                        </p>
                    </div>
                ) : (
                    opportunities.map((job) => {
                        const stage = job.application?.stage ?? 'vaga_identificada';
                        const isSubmitted = ![
                            'vaga_identificada',
                            'vaga_analisada',
                            'candidatura_pendente',
                        ].includes(stage);

                        return (
                            <article
                                key={job.id}
                                className="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs hover:border-slate-300 transition-colors"
                            >
                                <div className="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                                    <div className="space-y-2 min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <h3 className="text-base font-bold text-slate-900">{job.title}</h3>
                                            <ScoreBadge score={job.compatibility_score} />
                                            <StageBadge stage={stage} stages={stages} short />
                                        </div>

                                        <p className="text-xs font-medium text-slate-500">
                                            <span className="text-slate-800 font-semibold">{job.company}</span> ·{' '}
                                            {job.platform?.name ?? 'Direta'} · {job.location || 'Brasil'} ·{' '}
                                            <span className="capitalize">{job.work_model}</span> · {job.contract_type} ·{' '}
                                            {formatSalary(job.salary_min, job.salary_max, job.salary_currency)}
                                        </p>

                                        {job.recommendation_reason && (
                                            <p className="text-sm text-slate-700 bg-slate-50 rounded-xl px-3.5 py-2.5 border border-slate-100">
                                                {job.recommendation_reason}
                                            </p>
                                        )}

                                        {/* Matched & Missing Skills */}
                                        <div className="flex flex-wrap gap-1.5 pt-1">
                                            {(job.matched_skills ?? []).map((skill) => (
                                                <span
                                                    key={`m-${skill}`}
                                                    className="inline-flex items-center rounded-md bg-emerald-50 border border-emerald-200/70 px-2 py-0.5 text-xs font-medium text-emerald-800"
                                                >
                                                    ✓ {skill}
                                                </span>
                                            ))}
                                            {(job.missing_skills ?? []).map((skill) => (
                                                <span
                                                    key={`x-${skill}`}
                                                    className="inline-flex items-center rounded-md bg-rose-50 border border-rose-200/70 px-2 py-0.5 text-xs font-medium text-rose-700"
                                                >
                                                    • Falta: {skill}
                                                </span>
                                            ))}
                                        </div>
                                    </div>

                                    {/* Right Actions */}
                                    <div className="flex flex-wrap lg:flex-col items-stretch gap-2 shrink-0 lg:w-44">
                                        {!isSubmitted ? (
                                            <button
                                                type="button"
                                                onClick={() => router.post(`/vagas/${job.id}/candidatar`, {}, { preserveScroll: true })}
                                                className="inline-flex items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                                            >
                                                <Send className="h-3.5 w-3.5" />
                                                {stage === 'candidatura_pendente' ? 'Reenviar / Aprovar' : 'Candidatar'}
                                            </button>
                                        ) : (
                                            <div className="rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-2 text-center text-xs font-semibold text-emerald-800">
                                                Candidatura ativa
                                            </div>
                                        )}

                                        <button
                                            type="button"
                                            onClick={() => router.post(`/vagas/${job.id}/analisar`, {}, { preserveScroll: true })}
                                            className="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                                        >
                                            <Sparkles className="h-3.5 w-3.5 text-indigo-500" />
                                            Reanalisar IA
                                        </button>

                                        <div className="flex items-center gap-1.5">
                                            {job.url && (
                                                <a
                                                    href={job.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="flex-1 inline-flex items-center justify-center gap-1 rounded-xl border border-slate-200 px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                                                >
                                                    <ExternalLink className="h-3.5 w-3.5" /> Vaga
                                                </a>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => router.delete(`/vagas/${job.id}`, { preserveScroll: true })}
                                                className="inline-flex items-center justify-center rounded-xl border border-slate-200 p-1.5 text-slate-400 hover:text-rose-600 hover:border-rose-200 cursor-pointer"
                                                title="Arquivar vaga"
                                            >
                                                <Archive className="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        );
                    })
                )}
            </div>
        </AppLayout>
    );
}
