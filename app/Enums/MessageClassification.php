<?php

namespace App\Enums;

enum MessageClassification: string
{
    case ConfirmacaoCandidatura = 'confirmacao_candidatura';
    case ConviteEntrevista = 'convite_entrevista';
    case TesteTecnico = 'teste_tecnico';
    case SolicitacaoDocumentos = 'solicitacao_documentos';
    case NovaEtapa = 'nova_etapa';
    case Aprovacao = 'aprovacao';
    case Reprovacao = 'reprovacao';
    case ContatoRecrutador = 'contato_recrutador';
    case Outro = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::ConfirmacaoCandidatura => 'Confirmação de candidatura',
            self::ConviteEntrevista => 'Convite para entrevista',
            self::TesteTecnico => 'Teste técnico / comportamental',
            self::SolicitacaoDocumentos => 'Solicitação de documentos',
            self::NovaEtapa => 'Nova etapa do processo',
            self::Aprovacao => 'Aprovação',
            self::Reprovacao => 'Reprovação',
            self::ContatoRecrutador => 'Contato de recrutador',
            self::Outro => 'Outro',
        };
    }

    public function suggestedStage(): ?ApplicationStage
    {
        return match ($this) {
            self::ConfirmacaoCandidatura => ApplicationStage::CurriculoRecebido,
            self::ConviteEntrevista => ApplicationStage::EntrevistaAgendada,
            self::TesteTecnico => ApplicationStage::TesteTecnico,
            self::NovaEtapa => ApplicationStage::EmAnalise,
            self::Aprovacao => ApplicationStage::Aprovado,
            self::Reprovacao => ApplicationStage::Reprovado,
            default => null,
        };
    }
}
