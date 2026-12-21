import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Briefcase,
    CalendarClock,
    CheckCircle2,
    Compass,
    LayoutDashboard,
    ListChecks,
    Menu,
    MessageSquare,
    Play,
    Settings,
    ShieldCheck,
    X,
} from 'lucide-react';
import { useState, type ReactNode } from 'react';
import type { SharedPageProps } from '@/types/jobpilot';

interface AppLayoutProps {
    title: string;
    subtitle?: string;
    actions?: ReactNode;
    children: ReactNode;
}

export default function AppLayout({ title, subtitle, actions, children }: AppLayoutProps) {
    const { props, url } = usePage<SharedPageProps>();
    const [mobileOpen, setMobileOpen] = useState(false);
    const [runningRoutine, setRunningRoutine] = useState(false);

    const { app, flash } = props;

    const navItems = [
        { href: '/', label: 'Visão Geral', icon: LayoutDashboard, match: (u: string) => u === '/' || u.startsWith('/?') },
        { href: '/vagas', label: 'Vagas', icon: Briefcase, match: (u: string) => u.startsWith('/vagas') },
        { href: '/candidaturas', label: 'Candidaturas', icon: ListChecks, match: (u: string) => u.startsWith('/candidaturas') },
        {
            href: '/aprovacoes',
            label: 'Aprovações',
            icon: ShieldCheck,
            badge: app.pending_approvals_count,
            badgeColor: 'bg-amber-100 text-amber-800',
            match: (u: string) => u.startsWith('/aprovacoes'),
        },
        {
            href: '/comunicacoes',
            label: 'Comunicações',
            icon: MessageSquare,
            badge: app.pending_replies_count,
            badgeColor: 'bg-indigo-100 text-indigo-800',
            match: (u: string) => u.startsWith('/comunicacoes'),
        },
        { href: '/rotina', label: 'Rotina Diária', icon: CalendarClock, match: (u: string) => u.startsWith('/rotina') },
        { href: '/configuracoes', label: 'Perfil e Config.', icon: Settings, match: (u: string) => u.startsWith('/configuracoes') },
    ];

    const triggerRoutine = () => {
        setRunningRoutine(true);
        router.post(
            '/rotina/executar',
            { sync_external: false },
            {
                preserveScroll: true,
                onFinish: () => setRunningRoutine(false),
            }
        );
    };

    const autonomyBadgeStyle =
        app.autonomy_mode === 'automatico'
            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
            : app.autonomy_mode === 'semiautomatico'
              ? 'border-indigo-200 bg-indigo-50 text-indigo-800'
              : 'border-slate-200 bg-slate-100 text-slate-700';

    const SidebarContent = (
        <div className="flex h-full flex-col justify-between bg-white border-r border-slate-200/80">
            <div>
                <div className="flex items-center justify-between px-5 py-5 border-b border-slate-100">
                    <Link href="/" className="flex items-center gap-2.5">
                        <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm">
                            <Compass className="h-5 w-5" />
                        </div>
                        <div>
                            <span className="block text-base font-bold tracking-tight text-slate-900">JobPilot</span>
                            <span className="block text-[11px] font-medium text-slate-500">Agente de Carreira</span>
                        </div>
                    </Link>
                    <button
                        type="button"
                        onClick={() => setMobileOpen(false)}
                        className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
                    >
                        <X className="h-5 w-5" />
                    </button>
                </div>

                <nav className="space-y-1 px-3 py-4">
                    {navItems.map((item) => {
                        const active = item.match(url);
                        const Icon = item.icon;
                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setMobileOpen(false)}
                                className={`flex items-center justify-between rounded-xl px-3 py-2.5 text-sm font-medium transition-colors ${
                                    active
                                        ? 'bg-indigo-50 text-indigo-700'
                                        : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900'
                                }`}
                            >
                                <span className="flex items-center gap-3">
                                    <Icon className={`h-4 w-4 ${active ? 'text-indigo-600' : 'text-slate-400'}`} />
                                    {item.label}
                                </span>
                                {item.badge ? (
                                    <span className={`rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums ${item.badgeColor}`}>
                                        {item.badge}
                                    </span>
                                ) : null}
                            </Link>
                        );
                    })}
                </nav>
            </div>

            <div className="border-t border-slate-100 p-4 space-y-3">
                <div className="rounded-xl bg-slate-50 p-3 border border-slate-200/70">
                    <div className="flex items-center justify-between text-xs">
                        <span className="font-medium text-slate-500">Autonomia</span>
                        <span className={`rounded-full border px-2 py-0.5 font-semibold ${autonomyBadgeStyle}`}>
                            {app.autonomy_label}
                        </span>
                    </div>
                    <p className="mt-1.5 text-xs text-slate-500 truncate">{app.user.name}</p>
                    <p className="text-[11px] text-slate-400 truncate">IA: {app.ai_provider.toUpperCase()}</p>
                </div>
            </div>
        </div>
    );

    return (
        <>
            <Head title={title} />
            <div className="min-h-screen bg-slate-50 flex">
                {/* Desktop Sidebar */}
                <aside className="hidden lg:fixed lg:inset-y-0 lg:flex lg:w-64 lg:flex-col z-20">
                    {SidebarContent}
                </aside>

                {/* Mobile Sidebar Drawer */}
                {mobileOpen && (
                    <div className="fixed inset-0 z-40 flex lg:hidden">
                        <div className="fixed inset-0 bg-slate-900/30 backdrop-blur-xs" onClick={() => setMobileOpen(false)} />
                        <div className="relative z-50 w-64 max-w-xs">{SidebarContent}</div>
                    </div>
                )}

                {/* Main Workspace */}
                <div className="flex-1 lg:pl-64 flex flex-col min-w-0">
                    <header className="sticky top-0 z-10 bg-white/90 backdrop-blur-md border-b border-slate-200/80">
                        <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-3">
                            <div className="flex items-center gap-3 min-w-0">
                                <button
                                    type="button"
                                    onClick={() => setMobileOpen(true)}
                                    className="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                                >
                                    <Menu className="h-5 w-5" />
                                </button>
                                <div className="min-w-0">
                                    <h1 className="text-xl font-bold tracking-tight text-slate-900 truncate">{title}</h1>
                                    {subtitle && <p className="text-sm text-slate-500 truncate">{subtitle}</p>}
                                </div>
                            </div>

                            <div className="flex items-center gap-2.5">
                                {actions}
                                <button
                                    type="button"
                                    onClick={triggerRoutine}
                                    disabled={runningRoutine}
                                    className="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 disabled:opacity-60 transition-colors cursor-pointer"
                                >
                                    <Play className="h-3.5 w-3.5" />
                                    {runningRoutine ? 'Executando...' : 'Rodar Rotina'}
                                </button>
                            </div>
                        </div>
                    </header>

                    <main className="mx-auto w-full max-w-7xl flex-1 px-4 sm:px-6 lg:px-8 py-6 space-y-6">
                        {flash.success && (
                            <div className="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                                <CheckCircle2 className="h-4 w-4 shrink-0 text-emerald-600" />
                                <span>{flash.success}</span>
                            </div>
                        )}
                        {flash.error && (
                            <div className="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                                <span>{flash.error}</span>
                            </div>
                        )}

                        {children}
                    </main>
                </div>
            </div>
        </>
    );
}
