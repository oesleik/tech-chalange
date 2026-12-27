<?php

declare(strict_types=1);

namespace App\OrdemServico\Presentation\Http\DTO;

use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoInputDTO;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use InvalidArgumentException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'CancelarOrdemServicoInputDTO',
    required: ['motivo'],
    properties: [
        new OA\Property(property: 'motivo', type: 'string', maxLength: 255, example: 'Cliente desistiu do serviço'),
    ],
)]
final class CancelarOrdemServicoMapper {
    private const TAMANHO_MAXIMO = 255;

    /** @param array<mixed> $data */
    public static function parse(int $id, array $data): AtualizarSituacaoInputDTO {
        $motivo = is_string($data['motivo'] ?? null) ? trim($data['motivo']) : '';

        if ($motivo === '' || mb_strlen($motivo) > self::TAMANHO_MAXIMO) {
            throw new InvalidArgumentException('O campo motivo é obrigatório e deve ter até ' . self::TAMANHO_MAXIMO . ' caracteres.');
        }

        return new AtualizarSituacaoInputDTO($id, SituacaoOrdemServicoEnum::CANCELADA, $motivo);
    }
}
