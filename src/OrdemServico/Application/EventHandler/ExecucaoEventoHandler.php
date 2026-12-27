<?php

declare(strict_types=1);

namespace App\OrdemServico\Application\EventHandler;

use App\Core\Mensageria\Evento;
use App\Core\Mensageria\EventoHandlerInterface;
use App\OrdemServico\Application\Gateway\OrdemServicoGatewayInterface;
use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoInputDTO;
use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoUseCaseInterface;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use App\OrdemServico\Domain\Exception\OrdemServicoNaoEncontradaException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Atualiza a situação oficial da OS com o que aconteceu no serviço de Execução.
 */
final class ExecucaoEventoHandler implements EventoHandlerInterface {
    public function __construct(
        private readonly OrdemServicoGatewayInterface $gateway,
        private readonly AtualizarSituacaoUseCaseInterface $atualizarSituacao,
    ) {}

    public function tratar(Evento $evento): void {
        $novaSituacao = match ($evento->tipo) {
            'execucao.diagnostico_iniciado' => SituacaoOrdemServicoEnum::EM_DIAGNOSTICO,
            'execucao.iniciada'             => SituacaoOrdemServicoEnum::EM_EXECUCAO,
            'execucao.finalizada'           => SituacaoOrdemServicoEnum::FINALIZADA,
            default => throw new InvalidArgumentException("Evento não suportado: {$evento->tipo}"),
        };

        $ordemServico = $this->gateway->buscarPorId($evento->idOS)
            ?? throw OrdemServicoNaoEncontradaException::comId($evento->idOS);

        // O "execucao.iniciada" ainda não chegou: falha para o SQS entregar de novo mais tarde.
        if ($novaSituacao === SituacaoOrdemServicoEnum::FINALIZADA && $ordemServico->situacao() === SituacaoOrdemServicoEnum::APROVADA) {
            throw new RuntimeException("OS {$evento->idOS} finalizada antes de iniciar a execução.");
        }

        // Evento repetido ou atrasado: vale o que já está gravado na OS.
        if (!$ordemServico->situacao()->podeAlterarSituacao($novaSituacao)) {
            return;
        }

        $this->atualizarSituacao->executar(new AtualizarSituacaoInputDTO($evento->idOS, $novaSituacao));
    }
}
