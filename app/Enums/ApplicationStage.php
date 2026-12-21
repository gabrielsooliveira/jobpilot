<?php

namespace App\Enums;

enum ApplicationStage: string
{
    case VagaIdentificada = 'vaga_identificada';
    case VagaAnalisada = 'vaga_analisada';
    case CandidaturaPendente = 'candidatura_pendente';
    case CandidaturaRealizada = 'candidatura_realizada';
    case CurriculoRecebido = 'curriculo_recebido';
    case EmAnalise = 'em_analise';
    case EntrevistaAgendada = 'entrevista_agendada';
    case TesteTecnico = 'teste_tecnico';
    case EntrevistaGestor = 'entrevista_gestor';
    case Aprovado = 'aprovado';
    case Reprovado = 'reprovado';
    case ProcessoEncerrado = 'processo_encerrado';

    public function label(): string
    {
        return match ($this) {
            self::VagaIdentificada => 'Vaga identificada',
            self::VagaAnalisada => 'Vaga analisada',
            self::CandidaturaPendente => 'Candidatura pendente',
            self::CandidaturaRealizada => 'Candidatura realizada',
            self::CurriculoRecebido => 'Currículo recebido',
            self::EmAnalise => 'Em análise',
            self::EntrevistaAgendada => 'Entrevista agendada',
            self::TesteTecnico => 'Teste técnico ou comportamental',
            self::EntrevistaGestor => 'Entrevista com gestor',
            self::Aprovado => 'Aprovado',
            self::Reprovado => 'Reprovado',
            self::ProcessoEncerrado => 'Processo encerrado',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::VagaIdentificada => 'Identificada',
            self::VagaAnalisada => 'Analisada',
            self::CandidaturaPendente => 'Pendente',
            self::CandidaturaRealizada => 'Candidatado',
            self::CurriculoRecebido => 'CV Recebido',
            self::EmAnalise => 'Em análise',
            self::EntrevistaAgendada => 'Entrevista',
            self::TesteTecnico => 'Teste Técnico',
            self::EntrevistaGestor => 'Entrev. Gestor',
            self::Aprovado => 'Aprovado',
            self::Reprovado => 'Reprovado',
            self::ProcessoEncerrado => 'Encerrado',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::VagaIdentificada => 1,
            self::VagaAnalisada => 2,
            self::CandidaturaPendente => 3,
            self::CandidaturaRealizada => 4,
            self::CurriculoRecebido => 5,
            self::EmAnalise => 6,
            self::EntrevistaAgendada => 7,
            self::TesteTecnico => 8,
            self::EntrevistaGestor => 9,
            self::Aprovado => 10,
            self::Reprovado => 11,
            self::ProcessoEncerrado => 12,
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VagaIdentificada => 'slate',
            self::VagaAnalisada => 'sky',
            self::CandidaturaPendente => 'amber',
            self::CandidaturaRealizada => 'indigo',
            self::CurriculoRecebido => 'blue',
            self::EmAnalise => 'violet',
            self::EntrevistaAgendada => 'emerald',
            self::TesteTecnico => 'orange',
            self::EntrevistaGestor => 'teal',
            self::Aprovado => 'green',
            self::Reprovado => 'rose',
            self::ProcessoEncerrado => 'zinc',
        };
    }

    public function isSubmitted(): bool
    {
        return $this->order() >= self::CandidaturaRealizada->order();
    }

    public function isInProgress(): bool
    {
        return in_array($this, [
            self::CandidaturaRealizada,
            self::CurriculoRecebido,
            self::EmAnalise,
            self::EntrevistaAgendada,
            self::TesteTecnico,
            self::EntrevistaGestor,
        ], true);
    }

    public function isInterviewStage(): bool
    {
        return in_array($this, [
            self::EntrevistaAgendada,
            self::EntrevistaGestor,
            self::Aprovado,
        ], true);
    }

    /**
     * @return array<int, array{value: string, label: string, short_label: string, order: int, color: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $stage) => [
            'value' => $stage->value,
            'label' => $stage->label(),
            'short_label' => $stage->shortLabel(),
            'order' => $stage->order(),
            'color' => $stage->color(),
        ], self::cases());
    }
}
