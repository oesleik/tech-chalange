<?php

declare(strict_types=1);

namespace App\OrdemServico\Domain\Enum;

enum SituacaoOrdemServicoEnum: string {
    case RECEBIDA = 'Recebida';
    case EM_DIAGNOSTICO = 'EmDiagnostico';
    case AGUARDANDO_APROVACAO = 'AguardandoAprovacao';
    case APROVADA = 'Aprovada';
    case REJEITADA = 'Rejeitada';
    case EM_EXECUCAO = 'EmExecucao';
    case FINALIZADA = 'Finalizada';
    case ENTREGUE = 'Entregue';
    case CANCELADA = 'Cancelada';

    public function getFormattedValue(): string {
        return match ($this) {
            self::RECEBIDA             => 'recebida',
            self::EM_DIAGNOSTICO       => 'em diagnóstico',
            self::AGUARDANDO_APROVACAO => 'aguardando aprovação',
            self::APROVADA             => 'aprovada',
            self::REJEITADA            => 'rejeitada',
            self::EM_EXECUCAO          => 'em execução',
            self::FINALIZADA           => 'finalizada',
            self::ENTREGUE             => 'entregue',
            self::CANCELADA            => 'cancelada',
        };
    }

    public function podeAlterarSituacao(self $novaSituacao): bool {
        $situacoesPermitidas = match ($novaSituacao) {
            self::EM_DIAGNOSTICO       => [self::RECEBIDA],
            self::AGUARDANDO_APROVACAO => [self::RECEBIDA, self::EM_DIAGNOSTICO, self::APROVADA, self::REJEITADA, self::EM_EXECUCAO],
            self::APROVADA             => [self::AGUARDANDO_APROVACAO],
            self::REJEITADA            => [self::AGUARDANDO_APROVACAO],
            self::EM_EXECUCAO          => [self::APROVADA],
            self::FINALIZADA           => [self::EM_EXECUCAO],
            self::ENTREGUE             => [self::FINALIZADA, self::REJEITADA, self::CANCELADA],
            // Só antes do início da execução (ADR-015).
            self::CANCELADA            => [self::RECEBIDA, self::EM_DIAGNOSTICO, self::AGUARDANDO_APROVACAO, self::APROVADA],
            default                    => [],
        };

        return in_array($this, $situacoesPermitidas, true);
    }

    public function deveModificarDataAprovacao(): bool {
        return in_array($this, [self::APROVADA, self::REJEITADA], true);
    }

    /** Não aceita mais alteração de itens. */
    public function estaFinalizada(): bool {
        return in_array($this, [self::FINALIZADA, self::ENTREGUE, self::CANCELADA], true);
    }

    public static function values(): array {
        return array_column(self::cases(), 'value');
    }
}
