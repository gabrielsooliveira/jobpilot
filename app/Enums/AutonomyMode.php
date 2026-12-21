<?php

namespace App\Enums;

enum AutonomyMode: string
{
    case Assistido = 'assistido';
    case Semiautomatico = 'semiautomatico';
    case Automatico = 'automatico';

    public function label(): string
    {
        return match ($this) {
            self::Assistido => 'Assistido',
            self::Semiautomatico => 'Semiautomático',
            self::Automatico => 'Automático',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Assistido => 'O agente encontra vagas, analisa compatibilidade e sugere candidaturas e respostas.',
            self::Semiautomatico => 'O agente prepara candidaturas e mensagens, solicitando aprovação antes de executar ações externas.',
            self::Automatico => 'O agente executa ações previamente autorizadas, respeitando nota mínima e limite diário.',
        };
    }

    /**
     * @return array<int, array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $mode) => [
            'value' => $mode->value,
            'label' => $mode->label(),
            'description' => $mode->description(),
        ], self::cases());
    }
}
