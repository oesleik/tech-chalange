<?php

declare(strict_types=1);

namespace App\OrdemServico\Application\UseCase\AtualizarSituacao;

use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use InvalidArgumentException;

final class AtualizarSituacaoInputDTO {
    public function __construct(
        public readonly int $idOrdemServico,
        public readonly SituacaoOrdemServicoEnum $novaSituacao,
        public readonly ?string $motivoCancelamento = null,
    ) {
        if ($novaSituacao === SituacaoOrdemServicoEnum::CANCELADA && ($motivoCancelamento === null || $motivoCancelamento === '')) {
            throw new InvalidArgumentException('Informe o motivo do cancelamento.');
        }
    }
}
