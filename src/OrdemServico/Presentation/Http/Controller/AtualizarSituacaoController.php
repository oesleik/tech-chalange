<?php

declare(strict_types=1);

namespace App\OrdemServico\Presentation\Http\Controller;

use App\Core\Presentation\Http\HttpStatusCodeEnum;
use App\Core\Presentation\Http\PresenterInterface;
use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoInputDTO;
use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoUseCaseInterface;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use App\OrdemServico\Domain\Exception\OrdemServicoNaoEncontradaException;
use App\OrdemServico\Domain\Exception\SituacaoBloqueadaException;
use App\OrdemServico\Presentation\Http\DTO\CancelarOrdemServicoMapper;
use App\OrdemServico\Presentation\Http\DTO\OrdemServicoResumidaResponseDTO;
use InvalidArgumentException;
use OpenApi\Attributes as OA;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AtualizarSituacaoController {
    public function __construct(
        private readonly AtualizarSituacaoUseCaseInterface $useCase,
        private readonly PresenterInterface $presenter,
    ) {}

    #[OA\Put(path: '/ordens-servico/{id}/aguardando-aprovacao', operationId: 'atualizarParaAguardandoAprovacao', summary: 'Atualizar para aguardando aprovação', tags: ['Ordens de Serviço - Situação'])]
    #[OA\Put(path: '/ordens-servico/{id}/entregue', operationId: 'atualizarParaEntregue', summary: 'Atualizar para entregue', tags: ['Ordens de Serviço - Situação'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Situação atualizada', content: new OA\JsonContent(ref: OrdemServicoResumidaResponseDTO::class))]
    #[OA\Response(response: 404, description: 'Não encontrada')]
    #[OA\Response(response: 409, description: 'Transição não permitida')]
    public function atualizarParaAguardandoAprovacao(int $id, ResponseInterface $response): ResponseInterface {
        return $this->alterarSituacao($id, SituacaoOrdemServicoEnum::AGUARDANDO_APROVACAO, $response);
    }

    public function atualizarParaEntregue(int $id, ResponseInterface $response): ResponseInterface {
        return $this->alterarSituacao($id, SituacaoOrdemServicoEnum::ENTREGUE, $response);
    }

    #[OA\Put(path: '/ordens-servico/{id}/cancelada', operationId: 'atualizarParaCancelada', summary: 'Cancelar a ordem de serviço', description: 'Só é possível antes do início da execução.', tags: ['Ordens de Serviço - Situação'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(required: true, content: new OA\JsonContent(ref: CancelarOrdemServicoMapper::class))]
    #[OA\Response(response: 200, description: 'Ordem de Serviço cancelada', content: new OA\JsonContent(ref: OrdemServicoResumidaResponseDTO::class))]
    #[OA\Response(response: 400, description: 'Motivo ausente ou inválido')]
    #[OA\Response(response: 404, description: 'Não encontrada')]
    #[OA\Response(response: 409, description: 'Transição não permitida')]
    public function atualizarParaCancelada(int $id, ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
        try {
            $input = CancelarOrdemServicoMapper::parse($id, (array) json_decode((string) $request->getBody(), true));
        } catch (InvalidArgumentException $e) {
            return $this->presenter->error($response, $e->getMessage(), HttpStatusCodeEnum::BadRequest);
        }

        return $this->executar($input, $response);
    }

    public function alterarSituacao(int $id, SituacaoOrdemServicoEnum $novaSituacao, ResponseInterface $response): ResponseInterface {
        return $this->executar(new AtualizarSituacaoInputDTO($id, $novaSituacao), $response);
    }

    private function executar(AtualizarSituacaoInputDTO $input, ResponseInterface $response): ResponseInterface {
        try {
            $os = $this->useCase->executar($input);

            return $this->presenter->success(
                $response,
                OrdemServicoResumidaResponseDTO::fromEntity($os),
                HttpStatusCodeEnum::Ok,
            );
        } catch (OrdemServicoNaoEncontradaException $e) {
            return $this->presenter->error($response, $e->getMessage(), HttpStatusCodeEnum::NotFound);
        } catch (SituacaoBloqueadaException $e) {
            return $this->presenter->error($response, $e->getMessage(), HttpStatusCodeEnum::Conflict);
        }
    }
}
