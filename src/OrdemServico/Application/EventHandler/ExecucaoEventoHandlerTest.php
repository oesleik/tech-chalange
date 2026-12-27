<?php

declare(strict_types=1);

namespace Tests\OrdemServico\Application\EventHandler;

use App\Core\Mensageria\Evento;
use App\OrdemServico\Application\EventHandler\ExecucaoEventoHandler;
use App\OrdemServico\Application\Gateway\OrdemServicoGatewayInterface;
use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoInputDTO;
use App\OrdemServico\Application\UseCase\AtualizarSituacao\AtualizarSituacaoUseCaseInterface;
use App\OrdemServico\Domain\Entity\OrdemServico;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum as Situacao;
use App\OrdemServico\Domain\Exception\OrdemServicoNaoEncontradaException;
use DateTime;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExecucaoEventoHandlerTest extends TestCase {
    #[DataProvider('eventosAplicados')]
    public function testAtualizaSituacao(string $tipo, Situacao $atual, Situacao $nova): void {
        $useCase = $this->createMock(AtualizarSituacaoUseCaseInterface::class);
        $useCase->expects($this->once())->method('executar')
            ->with($this->callback(fn(AtualizarSituacaoInputDTO $i) => $i->idOrdemServico === 1 && $i->novaSituacao === $nova))
            ->willReturn(new OrdemServico(1, 10, 20, $nova, 0, new DateTime()));

        $this->handler($atual, $useCase)->tratar(new Evento($tipo, 1));
    }

    /** @return iterable<array{string, Situacao, Situacao}> */
    public static function eventosAplicados(): iterable {
        yield ['execucao.diagnostico_iniciado', Situacao::RECEBIDA, Situacao::EM_DIAGNOSTICO];
        yield ['execucao.iniciada', Situacao::APROVADA, Situacao::EM_EXECUCAO];
        yield ['execucao.finalizada', Situacao::EM_EXECUCAO, Situacao::FINALIZADA];
    }

    #[DataProvider('eventosIgnorados')]
    public function testIgnoraEventoRepetidoOuAtrasado(string $tipo, Situacao $atual): void {
        $useCase = $this->createMock(AtualizarSituacaoUseCaseInterface::class);
        $useCase->expects($this->never())->method('executar');

        $this->handler($atual, $useCase)->tratar(new Evento($tipo, 1));
    }

    /** @return iterable<array{string, Situacao}> */
    public static function eventosIgnorados(): iterable {
        yield ['execucao.diagnostico_iniciado', Situacao::EM_DIAGNOSTICO];
        yield ['execucao.diagnostico_iniciado', Situacao::AGUARDANDO_APROVACAO];
        yield ['execucao.iniciada', Situacao::EM_EXECUCAO];
        yield ['execucao.iniciada', Situacao::FINALIZADA];
        yield ['execucao.finalizada', Situacao::ENTREGUE];
    }

    public function testFalhaQuandoFinalizadaChegaAntesDeIniciada(): void {
        $this->expectException(RuntimeException::class);
        $this->handler(Situacao::APROVADA)->tratar(new Evento('execucao.finalizada', 1));
    }

    public function testFalhaQuandoOrdemNaoExiste(): void {
        $this->expectException(OrdemServicoNaoEncontradaException::class);
        $this->handler(null)->tratar(new Evento('execucao.iniciada', 1));
    }

    public function testFalhaComEventoDesconhecido(): void {
        $this->expectException(InvalidArgumentException::class);
        $this->handler(Situacao::RECEBIDA)->tratar(new Evento('execucao.outra', 1));
    }

    private function handler(?Situacao $situacao, ?AtualizarSituacaoUseCaseInterface $useCase = null): ExecucaoEventoHandler {
        $gateway = $this->createStub(OrdemServicoGatewayInterface::class);
        $gateway->method('buscarPorId')->willReturn($situacao ? new OrdemServico(1, 10, 20, $situacao, 0, new DateTime()) : null);

        return new ExecucaoEventoHandler($gateway, $useCase ?? $this->createStub(AtualizarSituacaoUseCaseInterface::class));
    }
}
