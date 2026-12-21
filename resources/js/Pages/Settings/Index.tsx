import { router, useForm, usePage } from '@inertiajs/react';
import { Bot, Download, Globe, Shield, User } from 'lucide-react';
import { useState } from 'react';
import AppLayout from '@/Layouts/AppLayout';
import { formatDateTime } from '@/components/Badges';
import type { AuditLogItem, JobPlatform, SharedPageProps } from '@/types/jobpilot';

interface SettingsProfile {
    name: string;
    email: string;
    headline: string;
    summary: string | null;
    target_roles: string[];
    areas: string[];
    years_experience: number;
    technical_skills: string[];
    behavioral_skills: string[];
    preferred_locations: string[];
    work_models: string[];
    contract_types: string[];
    desired_salary_min: number | null;
    desired_salary_max: number | null;
    resume_path: string | null;
    resume_text: string | null;
    linkedin_url: string | null;
    github_url: string | null;
    portfolio_url: string | null;
    phone: string | null;
    autonomy_mode: 'assistido' | 'semiautomatico' | 'automatico';
    min_auto_apply_score: number;
    daily_apply_limit: number;
    ai_provider: string;
    ai_model: string | null;
    ai_base_url: string | null;
    has_ai_api_key: boolean;
    email_configured: boolean;
    whatsapp_configured: boolean;
    lgpd_consent_at: string | null;
    profile_improvement_tips: string[];
}

interface SettingsIndexProps {
    profile: SettingsProfile;
    platforms: JobPlatform[];
    auditLogs: AuditLogItem[];
}

export default function SettingsIndex({ profile, platforms, auditLogs }: SettingsIndexProps) {
    const { props } = usePage<SharedPageProps>();
    const autonomyModes = props.app.autonomy_modes;

    const [tab, setTab] = useState<'profile' | 'automation' | 'platforms' | 'audit'>('profile');

    const profileForm = useForm({
        name: profile.name,
        email: profile.email,
        headline: profile.headline ?? '',
        summary: profile.summary ?? '',
        years_experience: profile.years_experience ?? 0,
        target_roles_text: profile.target_roles.join(', '),
        areas_text: profile.areas.join(', '),
        technical_skills_text: profile.technical_skills.join(', '),
        behavioral_skills_text: profile.behavioral_skills.join(', '),
        preferred_locations_text: profile.preferred_locations.join(', '),
        work_models: profile.work_models.length ? profile.work_models : ['remoto'],
        contract_types: profile.contract_types.length ? profile.contract_types : ['CLT'],
        desired_salary_min: profile.desired_salary_min ?? '',
        desired_salary_max: profile.desired_salary_max ?? '',
        resume_text: profile.resume_text ?? '',
        resume_file: null as File | null,
        linkedin_url: profile.linkedin_url ?? '',
        github_url: profile.github_url ?? '',
        portfolio_url: profile.portfolio_url ?? '',
        phone: profile.phone ?? '',
    });

    const autoForm = useForm({
        autonomy_mode: profile.autonomy_mode,
        min_auto_apply_score: profile.min_auto_apply_score,
        daily_apply_limit: profile.daily_apply_limit,
        ai_provider: profile.ai_provider,
        ai_model: profile.ai_model ?? '',
        ai_api_key: '',
        ai_base_url: profile.ai_base_url ?? '',
        email_address: '',
        email_imap_host: '',
        whatsapp_phone_number_id: '',
        whatsapp_verify_token: '',
    });

    const toggleCheckbox = (field: 'work_models' | 'contract_types', value: string) => {
        const current = profileForm.data[field];
        const exists = current.includes(value);
        profileForm.setData(field, exists ? current.filter((v) => v !== value) : [...current, value]);
    };

    const submitProfile = (e: React.FormEvent) => {
        e.preventDefault();
        profileForm.post('/configuracoes/perfil', { forceFormData: true, preserveScroll: true });
    };

    const submitAutomation = (e: React.FormEvent) => {
        e.preventDefault();
        autoForm.post('/configuracoes/automacao', {
            preserveScroll: true,
            onSuccess: () => autoForm.setData('ai_api_key', ''),
        });
    };

    const tabs = [
        { id: 'profile', label: 'Perfil e Currículo', icon: User },
        { id: 'automation', label: 'Autonomia, IA e Canais', icon: Bot },
        { id: 'platforms', label: 'Plataformas de Vagas', icon: Globe },
        { id: 'audit', label: 'Auditoria e LGPD', icon: Shield },
    ] as const;

    return (
        <AppLayout
            title="Perfil e Configurações"
            subtitle="Gerencie seus dados verificados, nível de autonomia, provedor de IA, plataformas e privacidade LGPD."
        >
            {/* Clean Tab Bar */}
            <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                {tabs.map((t) => {
                    const Icon = t.icon;
                    const active = tab === t.id;
                    return (
                        <button
                            key={t.id}
                            type="button"
                            onClick={() => setTab(t.id)}
                            className={`inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold cursor-pointer transition-colors ${
                                active
                                    ? 'bg-slate-900 text-white'
                                    : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50'
                            }`}
                        >
                            <Icon className="h-4 w-4" />
                            {t.label}
                        </button>
                    );
                })}
            </div>

            {/* TAB 1: Profile & Resume */}
            {tab === 'profile' && (
                <form onSubmit={submitProfile} className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-5">
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">Nome completo</label>
                            <input
                                type="text"
                                required
                                value={profileForm.data.name}
                                onChange={(e) => profileForm.setData('name', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">E-mail</label>
                            <input
                                type="email"
                                required
                                value={profileForm.data.email}
                                onChange={(e) => profileForm.setData('email', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">Telefone / WhatsApp</label>
                            <input
                                type="text"
                                placeholder="+55 11 99999-9999"
                                value={profileForm.data.phone}
                                onChange={(e) => profileForm.setData('phone', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div className="md:col-span-3">
                            <label className="block text-xs font-semibold text-slate-700 mb-1">Título profissional</label>
                            <input
                                type="text"
                                value={profileForm.data.headline}
                                onChange={(e) => profileForm.setData('headline', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">Anos de experiência</label>
                            <input
                                type="number"
                                min={0}
                                value={profileForm.data.years_experience}
                                onChange={(e) => profileForm.setData('years_experience', Number(e.target.value))}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-slate-700 mb-1">Resumo profissional</label>
                        <textarea
                            rows={2}
                            value={profileForm.data.summary}
                            onChange={(e) => profileForm.setData('summary', e.target.value)}
                            className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Cargos desejados (separados por vírgula)
                            </label>
                            <input
                                type="text"
                                value={profileForm.data.target_roles_text}
                                onChange={(e) => profileForm.setData('target_roles_text', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Localizações preferidas (vírgula)
                            </label>
                            <input
                                type="text"
                                value={profileForm.data.preferred_locations_text}
                                onChange={(e) => profileForm.setData('preferred_locations_text', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Competências técnicas verificadas (vírgula)
                            </label>
                            <textarea
                                rows={2}
                                value={profileForm.data.technical_skills_text}
                                onChange={(e) => profileForm.setData('technical_skills_text', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Competências comportamentais (vírgula)
                            </label>
                            <textarea
                                rows={2}
                                value={profileForm.data.behavioral_skills_text}
                                onChange={(e) => profileForm.setData('behavioral_skills_text', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <span className="block text-xs font-semibold text-slate-700 mb-1.5">Modelo de trabalho</span>
                            <div className="flex flex-wrap gap-2">
                                {['remoto', 'hibrido', 'presencial'].map((m) => (
                                    <label key={m} className="inline-flex items-center gap-1.5 text-xs capitalize cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={profileForm.data.work_models.includes(m)}
                                            onChange={() => toggleCheckbox('work_models', m)}
                                        />
                                        {m}
                                    </label>
                                ))}
                            </div>
                        </div>
                        <div>
                            <span className="block text-xs font-semibold text-slate-700 mb-1.5">Tipo de contratação</span>
                            <div className="flex flex-wrap gap-2">
                                {['CLT', 'PJ', 'Freelance'].map((c) => (
                                    <label key={c} className="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                        <input
                                            type="checkbox"
                                            checked={profileForm.data.contract_types.includes(c)}
                                            onChange={() => toggleCheckbox('contract_types', c)}
                                        />
                                        {c}
                                    </label>
                                ))}
                            </div>
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">Salário mínimo (R$)</label>
                            <input
                                type="number"
                                value={profileForm.data.desired_salary_min}
                                onChange={(e) => profileForm.setData('desired_salary_min', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">Salário alvo máx. (R$)</label>
                            <input
                                type="number"
                                value={profileForm.data.desired_salary_max}
                                onChange={(e) => profileForm.setData('desired_salary_max', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <input
                            type="url"
                            placeholder="LinkedIn URL"
                            value={profileForm.data.linkedin_url}
                            onChange={(e) => profileForm.setData('linkedin_url', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <input
                            type="url"
                            placeholder="GitHub URL"
                            value={profileForm.data.github_url}
                            onChange={(e) => profileForm.setData('github_url', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                        <input
                            type="url"
                            placeholder="Portfólio URL"
                            value={profileForm.data.portfolio_url}
                            onChange={(e) => profileForm.setData('portfolio_url', e.target.value)}
                            className="rounded-xl border border-slate-200 px-3 py-2 text-sm"
                        />
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Arquivo do Currículo (PDF, DOCX ou TXT)
                            </label>
                            <input
                                type="file"
                                accept=".pdf,.doc,.docx,.txt"
                                onChange={(e) => profileForm.setData('resume_file', e.target.files?.[0] ?? null)}
                                className="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700"
                            />
                            {profile.resume_path && (
                                <p className="mt-1 text-[11px] text-emerald-700">Currículo salvo: {profile.resume_path}</p>
                            )}
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 mb-1">
                                Texto base do currículo (usado pela IA para comparação fiel)
                            </label>
                            <textarea
                                rows={3}
                                placeholder="Cole aqui o texto do seu currículo para análise de compatibilidade sem invenções..."
                                value={profileForm.data.resume_text}
                                onChange={(e) => profileForm.setData('resume_text', e.target.value)}
                                className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs"
                            />
                        </div>
                    </div>

                    <div className="flex justify-end">
                        <button
                            type="submit"
                            disabled={profileForm.processing}
                            className="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                        >
                            Salvar Perfil Profissional
                        </button>
                    </div>
                </form>
            )}

            {/* TAB 2: Autonomy, AI & Channels */}
            {tab === 'automation' && (
                <form onSubmit={submitAutomation} className="space-y-6">
                    {/* 3 Autonomy Mode Cards */}
                    <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
                        <h2 className="text-sm font-bold text-slate-900">Nível de Autonomia do Agente</h2>
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            {autonomyModes.map((m) => {
                                const selected = autoForm.data.autonomy_mode === m.value;
                                return (
                                    <button
                                        key={m.value}
                                        type="button"
                                        onClick={() => autoForm.setData('autonomy_mode', m.value)}
                                        className={`text-left rounded-2xl border p-4 cursor-pointer transition-all ${
                                            selected
                                                ? 'border-indigo-500 bg-indigo-50/50 ring-2 ring-indigo-100'
                                                : 'border-slate-200 hover:border-slate-300'
                                        }`}
                                    >
                                        <p className="text-sm font-bold text-slate-900">{m.label}</p>
                                        <p className="mt-1 text-xs leading-relaxed text-slate-600">{m.description}</p>
                                    </button>
                                );
                            })}
                        </div>

                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    Compatibilidade mínima para candidatura automática (%)
                                </label>
                                <input
                                    type="number"
                                    min={40}
                                    max={100}
                                    value={autoForm.data.min_auto_apply_score}
                                    onChange={(e) => autoForm.setData('min_auto_apply_score', Number(e.target.value))}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    Limite diário de candidaturas do agente
                                </label>
                                <input
                                    type="number"
                                    min={1}
                                    max={100}
                                    value={autoForm.data.daily_apply_limit}
                                    onChange={(e) => autoForm.setData('daily_apply_limit', Number(e.target.value))}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                        </div>
                    </section>

                    {/* AI Provider Config */}
                    <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs space-y-4">
                        <h2 className="text-sm font-bold text-slate-900">Provedor de Inteligência Artificial</h2>
                        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">Provedor</label>
                                <select
                                    value={autoForm.data.ai_provider}
                                    onChange={(e) => autoForm.setData('ai_provider', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm bg-white"
                                >
                                    <option value="local">Motor Local Determinístico (sem custo)</option>
                                    <option value="gemini">Google Gemini</option>
                                    <option value="openai">OpenAI (GPT)</option>
                                    <option value="anthropic">Anthropic (Claude)</option>
                                    <option value="ollama">Ollama (Local)</option>
                                </select>
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">Modelo (opcional)</label>
                                <input
                                    type="text"
                                    placeholder="gemini-2.5-flash / gpt-4o-mini"
                                    value={autoForm.data.ai_model}
                                    onChange={(e) => autoForm.setData('ai_model', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">
                                    Chave de API {profile.has_ai_api_key ? '(configurada ✓)' : ''}
                                </label>
                                <input
                                    type="password"
                                    placeholder={profile.has_ai_api_key ? '•••••••• (deixe vazio para manter)' : 'Cole sua chave API'}
                                    value={autoForm.data.ai_api_key}
                                    onChange={(e) => autoForm.setData('ai_api_key', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 mb-1">URL Base (Ollama)</label>
                                <input
                                    type="url"
                                    placeholder="http://127.0.0.1:11434"
                                    value={autoForm.data.ai_base_url}
                                    onChange={(e) => autoForm.setData('ai_base_url', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                            <div className="space-y-2">
                                <h3 className="text-xs font-bold text-slate-700">
                                    Integração de E-mail {profile.email_configured ? '(configurada ✓)' : ''}
                                </h3>
                                <input
                                    type="email"
                                    placeholder="E-mail monitorado"
                                    value={autoForm.data.email_address}
                                    onChange={(e) => autoForm.setData('email_address', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                                <input
                                    type="text"
                                    placeholder="Servidor IMAP (ex: imap.gmail.com)"
                                    value={autoForm.data.email_imap_host}
                                    onChange={(e) => autoForm.setData('email_imap_host', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                            <div className="space-y-2">
                                <h3 className="text-xs font-bold text-slate-700">
                                    WhatsApp Business Cloud API {profile.whatsapp_configured ? '(configurada ✓)' : ''}
                                </h3>
                                <input
                                    type="text"
                                    placeholder="Phone Number ID (Meta)"
                                    value={autoForm.data.whatsapp_phone_number_id}
                                    onChange={(e) => autoForm.setData('whatsapp_phone_number_id', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                                <input
                                    type="text"
                                    placeholder="Webhook Verify Token"
                                    value={autoForm.data.whatsapp_verify_token}
                                    onChange={(e) => autoForm.setData('whatsapp_verify_token', e.target.value)}
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"
                                />
                            </div>
                        </div>

                        <div className="flex justify-end">
                            <button
                                type="submit"
                                disabled={autoForm.processing}
                                className="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 cursor-pointer"
                            >
                                Salvar Configurações
                            </button>
                        </div>
                    </section>
                </form>
            )}

            {/* TAB 3: Platforms */}
            {tab === 'platforms' && (
                <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                    <h2 className="text-sm font-bold text-slate-900 mb-1">Plataformas de Recrutamento Mapeadas</h2>
                    <p className="text-xs text-slate-500 mb-4">
                        Priorizamos APIs oficiais, feeds abertos e importação estruturada respeitando os termos de uso de cada plataforma.
                    </p>
                    <div className="divide-y divide-slate-100">
                        {platforms.map((p) => (
                            <div key={p.id} className="py-3.5 flex flex-wrap items-center justify-between gap-3">
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="text-sm font-bold text-slate-900">{p.name}</span>
                                        <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {p.opportunities_count ?? 0} vaga(s)
                                        </span>
                                    </div>
                                    <p className="text-xs text-slate-500 mt-0.5">{p.integration_mode}</p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => router.patch(`/configuracoes/plataformas/${p.id}`, {}, { preserveScroll: true })}
                                    className={`rounded-xl px-3.5 py-1.5 text-xs font-semibold cursor-pointer ${
                                        p.is_active
                                            ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100'
                                            : 'bg-slate-100 text-slate-600 border border-slate-200 hover:bg-slate-200'
                                    }`}
                                >
                                    {p.is_active ? 'Ativa' : 'Pausada'}
                                </button>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            {/* TAB 4: Audit & LGPD */}
            {tab === 'audit' && (
                <div className="space-y-5">
                    <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 className="text-sm font-bold text-slate-900">Privacidade e Conformidade LGPD</h2>
                            <p className="text-xs text-slate-500 mt-0.5">
                                Credenciais de IA, e-mail e WhatsApp são armazenadas criptografadas em repouso. Você pode exportar todos os seus dados a qualquer momento.
                            </p>
                        </div>
                        <a
                            href="/configuracoes/lgpd/exportar"
                            className="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            <Download className="h-4 w-4" /> Exportar Meus Dados (JSON)
                        </a>
                    </section>

                    <section className="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs">
                        <h2 className="text-sm font-bold text-slate-900 mb-3">Trilha de Auditoria das Ações</h2>
                        <div className="divide-y divide-slate-100 text-xs">
                            {auditLogs.map((log) => (
                                <div key={log.id} className="py-2.5 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span className="font-mono text-[11px] rounded bg-slate-100 px-1.5 py-0.5 text-slate-700 mr-2">
                                            {log.action}
                                        </span>
                                        <span className="text-slate-800">{log.description}</span>
                                    </div>
                                    <span className="text-slate-400 tabular-nums">
                                        {log.actor} · {formatDateTime(log.created_at)}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </section>
                </div>
            )}
        </AppLayout>
    );
}
