<?php

declare(strict_types=1);

namespace Tests\Infrastructure\Mensageria;

use App\Core\Config\MensageriaConfig;
use App\Infrastructure\Mensageria\ConsumidorFila;
use App\Core\Mensageria\Evento;
use App\Core\Mensageria\EventoHandlerInterface;
use App\Infrastructure\NewRelic\NewRelicAgentInterface;
use AsyncAws\Core\Result;
use AsyncAws\Core\Test\ResultMockFactory;
use AsyncAws\Sqs\Result\ReceiveMessageResult;
use AsyncAws\Sqs\SqsClient;
use AsyncAws\Sqs\ValueObject\Message;
use PDOException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

final class ConsumidorFilaTest extends TestCase {
    private SqsClient&MockObject $sqs;
    private EventoHandlerInterface&MockObject $handler;

    protected function setUp(): void {
        $this->sqs = $this->createMock(SqsClient::class);
        $this->handler = $this->createMock(EventoHandlerInterface::class);
    }

    public function testApagaMensagemDepoisDeProcessar(): void {
        $this->receber(new Evento('os.criada', 5)->paraJson());
        $this->handler->expects($this->once())->method('tratar')
            ->with($this->callback(fn(Evento $e) => $e->tipo === 'os.criada' && $e->idOS === 5));
        $this->sqs->expects($this->once())->method('deleteMessage')
            ->with(['QueueUrl' => 'http://fila', 'ReceiptHandle' => 'recibo'])
            ->willReturn(ResultMockFactory::create(Result::class));

        $this->consumidor()->processarLote();
    }

    public function testMantemMensagemNaFilaQuandoHandlerFalha(): void {
        $this->receber(new Evento('os.criada', 5)->paraJson());
        $this->handler->method('tratar')->willThrowException(new RuntimeException('falhou'));
        $this->sqs->expects($this->never())->method('deleteMessage');

        $this->consumidor()->processarLote();
    }

    public function testMantemMensagemInvalidaNaFila(): void {
        $this->receber('não é json');
        $this->handler->expects($this->never())->method('tratar');
        $this->sqs->expects($this->never())->method('deleteMessage');

        $this->consumidor()->processarLote();
    }

    public function testEncerraQuandoBancoFalha(): void {
        $this->receber(new Evento('os.criada', 5)->paraJson());
        $this->handler->method('tratar')->willThrowException(new PDOException('conexão perdida'));
        $this->sqs->expects($this->never())->method('deleteMessage');

        $this->expectException(PDOException::class);
        $this->consumidor()->processarLote();
    }

    private function receber(string $corpo): void {
        $this->sqs->method('receiveMessage')->willReturn(ResultMockFactory::create(ReceiveMessageResult::class, [
            'messages' => [new Message(['MessageId' => 'm1', 'ReceiptHandle' => 'recibo', 'Body' => $corpo])],
        ]));
    }

    private function consumidor(): ConsumidorFila {
        $config = $this->createStub(MensageriaConfig::class);
        $config->method('getFilaUrl')->willReturn('http://fila');

        return new ConsumidorFila($this->sqs, $config, $this->handler, new NullLogger(), $this->createStub(NewRelicAgentInterface::class));
    }
}
