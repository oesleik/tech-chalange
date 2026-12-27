<?php

declare(strict_types=1);

namespace Tests\Infrastructure\Mensageria;

use App\Core\Config\MensageriaConfig;
use App\Core\Mensageria\Evento;
use App\Infrastructure\Mensageria\SnsPublicadorEventos;
use AsyncAws\Core\Test\ResultMockFactory;
use AsyncAws\Sns\Result\PublishResponse;
use AsyncAws\Sns\SnsClient;
use PHPUnit\Framework\TestCase;

final class SnsPublicadorEventosTest extends TestCase {
    public function testPublicaEnvelopeComTipoComoAtributo(): void {
        $evento = new Evento('os.aprovada', 7);

        $config = $this->createStub(MensageriaConfig::class);
        $config->method('getTopicoArn')->willReturn('arn:topico');

        $sns = $this->createMock(SnsClient::class);
        $sns->expects($this->once())->method('publish')->with([
            'TopicArn' => 'arn:topico',
            'Message' => $evento->paraJson(),
            'MessageAttributes' => ['tipo' => ['DataType' => 'String', 'StringValue' => 'os.aprovada']],
        ])->willReturn(ResultMockFactory::create(PublishResponse::class));

        new SnsPublicadorEventos($sns, $config)->publicar($evento);
    }
}
