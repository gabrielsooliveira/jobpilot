import type { StageOption } from '@/types/jobpilot';

const stageColorMap: Record<string, string> = {
    slate: 'bg-slate-100 text-slate-700 border-slate-200',
    sky: 'bg-sky-50 text-sky-700 border-sky-200',
    amber: 'bg-amber-50 text-amber-800 border-amber-200',
    indigo: 'bg-indigo-50 text-indigo-700 border-indigo-200',
    blue: 'bg-blue-50 text-blue-700 border-blue-200',
    violet: 'bg-violet-50 text-violet-700 border-violet-200',
    emerald: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    orange: 'bg-orange-50 text-orange-800 border-orange-200',
    teal: 'bg-teal-50 text-teal-700 border-teal-200',
    green: 'bg-green-100 text-green-800 border-green-300',
    rose: 'bg-rose-50 text-rose-700 border-rose-200',
    zinc: 'bg-zinc-100 text-zinc-600 border-zinc-200',
};

export function StageBadge({
    stage,
    stages,
    short = false,
}: {
    stage: string;
    stages: StageOption[];
    short?: boolean;
}) {
    const meta = stages.find((s) => s.value === stage);
    const cls = stageColorMap[meta?.color ?? 'slate'] ?? stageColorMap.slate;

    return (
        <span className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium ${cls}`}>
            {meta ? (short ? meta.short_label : meta.label) : stage}
        </span>
    );
}

export function ScoreBadge({ score }: { score: number | null }) {
    if (score === null || score === undefined) {
        return (
            <span className="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                Sem análise
            </span>
        );
    }

    const cls =
        score >= 75
            ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
            : score >= 50
              ? 'border-amber-200 bg-amber-50 text-amber-800'
              : 'border-slate-200 bg-slate-100 text-slate-600';

    return (
        <span className={`inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold tabular-nums ${cls}`}>
            {score}% compatível
        </span>
    );
}

export function ChannelBadge({ channel }: { channel: 'email' | 'whatsapp' }) {
    if (channel === 'whatsapp') {
        return (
            <span className="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">
                WhatsApp
            </span>
        );
    }

    return (
        <span className="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">
            E-mail
        </span>
    );
}

const classificationLabels: Record<string, string> = {
    confirmacao_candidatura: 'Confirmação',
    convite_entrevista: 'Convite de entrevista',
    teste_tecnico: 'Teste técnico',
    solicitacao_documentos: 'Documentos',
    nova_etapa: 'Nova etapa',
    aprovacao: 'Aprovação',
    reprovacao: 'Reprovação',
    contato_recrutador: 'Contato recrutador',
    outro: 'Outro',
};

export function ClassificationBadge({ classification }: { classification: string | null }) {
    if (!classification) return null;

    const label = classificationLabels[classification] ?? classification;
    const isHighlight = ['convite_entrevista', 'teste_tecnico', 'aprovacao'].includes(classification);

    return (
        <span
            className={`inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ${
                isHighlight
                    ? 'bg-indigo-100 text-indigo-800'
                    : classification === 'reprovacao'
                      ? 'bg-rose-100 text-rose-700'
                      : 'bg-slate-100 text-slate-700'
            }`}
        >
            {label}
        </span>
    );
}

export function formatSalary(min: number | null, max: number | null, currency = 'BRL'): string {
    if (!min && !max) return 'A combinar';
    const prefix = currency === 'BRL' ? 'R$ ' : `${currency} `;
    const fmt = (n: number) => n.toLocaleString('pt-BR');
    if (min && max) return `${prefix}${fmt(min)} – ${prefix}${fmt(max)}`;
    if (min) return `A partir de ${prefix}${fmt(min)}`;
    return `Até ${prefix}${fmt(max!)}`;
}

export function formatDateTime(iso: string | null): string {
    if (!iso) return '—';
    const d = new Date(iso);
    return d.toLocaleDateString('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    });
}
