<?php

declare(strict_types=1);

namespace App\Infrastructure\Mensageria;

use App\Core\Config\MensageriaConfig;
use App\Core\Mensageria\Evento;
use App\Core\Mensageria\PublicadorEventosInterface;
use AsyncAws\Sns\SnsClient;

final class SnsPublicadorEventos implements PublicadorEventosInterface {
    public function __construct(
        private readonly SnsClient $sns,
        private readonly MensageriaConfig $config,
    ) {}

    public function publicar(Evento $evento): void {
        // resolve() espera a resposta e lança exceção se o SNS recusar.
        $this->sns->publish([
            'TopicArn' => $this->config->getTopicoArn(),
            'Message' => $evento->paraJson(),
            'MessageAttributes' => [
                'tipo' => ['DataType' => 'String', 'StringValue' => $evento->tipo],
            ],
        ])->resolve();
    }
}
