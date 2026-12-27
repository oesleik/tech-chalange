<?php

declare(strict_types=1);

namespace App\OrdemServico\Application\Gateway;

use App\OrdemServico\Domain\Entity\OrdemServico;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use App\OrdemServico\Domain\Exception\SituacaoBloqueadaException;
use App\OrdemServico\Domain\ValueObject\FiltroOrdemServico;

interface OrdemServicoGatewayInterface {
    public function buscarPorId(int $id): ?OrdemServico;

    /** @return OrdemServico[] */
    public function listar(FiltroOrdemServico $filtro): array;

    public function inserir(OrdemServico $ordemServico): OrdemServico;

    /**
     * Grava somente se a situação no banco ainda for $situacaoAnterior.
     *
     * @throws SituacaoBloqueadaException se outro processo alterou antes
     */
    public function atualizarSituacao(OrdemServico $ordemServico, SituacaoOrdemServicoEnum $situacaoAnterior): OrdemServico;

    public function atualizarValorTotal(int $id, float $valorTotal): void;
}
