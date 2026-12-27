<?php

declare(strict_types=1);

namespace App\OrdemServico\Application\UseCase\AtualizarSituacao;

use App\Core\Mensageria\Evento;
use App\Core\Mensageria\PublicadorEventosInterface;
use App\OrdemServico\Application\Gateway\OrdemServicoGatewayInterface;
use App\OrdemServico\Application\Metrics\OrdemServicoMetricsInterface;
use App\OrdemServico\Domain\Entity\OrdemServico;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use App\OrdemServico\Domain\Exception\OrdemServicoNaoEncontradaException;
use App\OrdemServico\Domain\Exception\SituacaoBloqueadaException;
use DateTime;
use DateTimeZone;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

final class AtualizarSituacaoUseCase implements AtualizarSituacaoUseCaseInterface {
    public function __construct(
        private readonly OrdemServicoGatewayInterface $gateway,
        private readonly OrdemServicoMetricsInterface $metrics,
        private readonly ClockInterface $clock,
        private readonly PublicadorEventosInterface $publicador,
    ) {}

    public function executar(AtualizarSituacaoInputDTO $input): OrdemServico {
        $ordemServico = $this->gateway->buscarPorId($input->idOrdemServico)
            ?? throw OrdemServicoNaoEncontradaException::comId($input->idOrdemServico);

        if ($ordemServico->id() === 0) {
            throw new InvalidArgumentException('Id da ordem de serviço não informado');
        }

        if ($ordemServico->situacao() === $input->novaSituacao) {
            // Publica de novo: a tentativa anterior pode ter gravado e falhado ao publicar.
            $this->publicarSituacao($ordemServico);

            return $ordemServico;
        }

        if (!$ordemServico->situacao()->podeAlterarSituacao($input->novaSituacao)) {
            throw new SituacaoBloqueadaException(sprintf(
                'Não é possível alterar uma ordem de serviço de %s para %s.',
                $ordemServico->situacao()->getFormattedValue(),
                $input->novaSituacao->getFormattedValue(),
            ));
        }

        $anterior = $ordemServico;
        $agora = $this->agora();
        $ordemServico = $ordemServico->comSituacao($input->novaSituacao, $agora);

        if ($input->novaSituacao->deveModificarDataAprovacao()) {
            $ordemServico = $ordemServico->comDataAprovacao(clone $agora);
        }

        if ($input->motivoCancelamento !== null) {
            $ordemServico = $ordemServico->comMotivoCancelamento($input->motivoCancelamento);
        }

        $ordemServico = $this->gateway->atualizarSituacao($ordemServico, $anterior->situacao());

        $this->metrics->registrarTransicao(
            $anterior->situacao(),
            $input->novaSituacao,
            $this->milissegundosEntre($anterior->dataSituacao(), $agora),
        );

        $this->publicarSituacao($ordemServico);

        return $ordemServico;
    }

    private function publicarSituacao(OrdemServico $ordemServico): void {
        $tipo = match ($ordemServico->situacao()) {
            SituacaoOrdemServicoEnum::AGUARDANDO_APROVACAO => 'os.aguardando_aprovacao',
            SituacaoOrdemServicoEnum::APROVADA             => 'os.aprovada',
            SituacaoOrdemServicoEnum::REJEITADA            => 'os.rejeitada',
            SituacaoOrdemServicoEnum::CANCELADA            => 'os.cancelada',
            default                                        => null,
        };

        if ($tipo === null) {
            return;
        }

        $dados = match ($ordemServico->situacao()) {
            SituacaoOrdemServicoEnum::APROVADA  => ['dataAprovacao' => $ordemServico->dataAprovacao()?->format(DATE_ATOM)],
            SituacaoOrdemServicoEnum::CANCELADA => ['motivo' => $ordemServico->motivoCancelamento()],
            default                             => [],
        };

        $this->publicador->publicar(new Evento($tipo, $ordemServico->id(), $dados));
    }

    // As datas são gravadas sem fuso. Mantém o fuso padrão do PHP, o mesmo usado na leitura.
    private function agora(): DateTime {
        return DateTime::createFromImmutable($this->clock->now())
            ->setTimezone(new DateTimeZone(date_default_timezone_get()));
    }

    private function milissegundosEntre(DateTime $inicio, DateTime $fim): float {
        $diferenca = (float) $fim->format('U.u') - (float) $inicio->format('U.u');

        return max(0.0, $diferenca * 1000);
    }
}
