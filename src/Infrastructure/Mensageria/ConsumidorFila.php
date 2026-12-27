<?php

declare(strict_types=1);

namespace App\Infrastructure\Mensageria;

use App\Core\Config\MensageriaConfig;
use App\Core\Mensageria\Evento;
use App\Core\Mensageria\EventoHandlerInterface;
use App\Infrastructure\NewRelic\NewRelicAgentInterface;
use AsyncAws\Sqs\SqsClient;
use AsyncAws\Sqs\ValueObject\Message;
use PDOException;
use Psr\Log\LoggerInterface;

/**
 * Lê a fila do serviço e entrega cada evento ao handler. A mensagem só é apagada depois do
 * processamento; se falhar, o SQS entrega de novo e, no limite, manda para a DLQ (ADR-016).
 */
final class ConsumidorFila {
    public function __construct(
        private readonly SqsClient $sqs,
        private readonly MensageriaConfig $config,
        private readonly EventoHandlerInterface $handler,
        private readonly LoggerInterface $logger,
        private readonly NewRelicAgentInterface $newRelic,
    ) {}

    public function processarLote(int $esperaSegundos = 20): void {
        $resultado = $this->sqs->receiveMessage([
            'QueueUrl' => $this->config->getFilaUrl(),
            'MaxNumberOfMessages' => 1,
            'WaitTimeSeconds' => $esperaSegundos,
        ]);

        foreach ($resultado->getMessages() as $mensagem) {
            $this->processar($mensagem);
        }
    }

    private function processar(Message $mensagem): void {
        $contexto = ['messageId' => $mensagem->getMessageId()];
        $this->newRelic->startBackgroundTransaction('Worker/evento');

        try {
            $evento = Evento::deJson($mensagem->getBody() ?? '');
            $contexto += ['eventId' => $evento->eventId, 'tipo' => $evento->tipo, 'idOS' => $evento->idOS];

            $this->newRelic->nameTransaction('Worker/' . $evento->tipo);
            $this->newRelic->addCustomParameter('idOS', $evento->idOS);

            $this->handler->tratar($evento);

            $this->sqs->deleteMessage([
                'QueueUrl' => $this->config->getFilaUrl(),
                'ReceiptHandle' => $mensagem->getReceiptHandle() ?? '',
            ])->resolve();

            $this->logger->info('Evento processado', $contexto);
        } catch (\Throwable $e) {
            $this->logger->error('Falha ao processar evento', $contexto + ['erro' => $e->getMessage()]);
            $this->newRelic->noticeError($e);

            // A conexão pode ter caído: encerra o worker para o orquestrador subir outro.
            if ($e instanceof PDOException) {
                throw $e;
            }
        } finally {
            $this->newRelic->endTransaction();
        }
    }
}
