<?php

declare(strict_types=1);

namespace Tests\Core\Mensageria;

use App\Core\Mensageria\Evento;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EventoTest extends TestCase {
    public function testConverteParaJsonEVolta(): void {
        $evento = new Evento('os.criada', 123, ['campo' => 'valor'], new DateTimeImmutable('2026-12-26T14:30:00.123456-03:00'));

        $lido = Evento::deJson($evento->paraJson());

        $this->assertEquals($evento, $lido);
        $this->assertStringContainsString('"ocorridoEm":"2026-12-26T14:30:00.123456-03:00"', $evento->paraJson());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $evento->eventId);
    }

    public function testDadosVaziosViramObjeto(): void {
        $this->assertStringContainsString('"dados":{}', new Evento('os.rejeitada', 1)->paraJson());
    }

    #[DataProvider('envelopesInvalidos')]
    public function testRecusaEnvelopeInvalido(string $json): void {
        $this->expectException(InvalidArgumentException::class);
        Evento::deJson($json);
    }

    /** @return iterable<array{string}> */
    public static function envelopesInvalidos(): iterable {
        yield ['"texto"'];
        yield ['{}'];
        yield ['{"eventId":"a","tipo":"os.criada","idOS":"1","ocorridoEm":"2026-01-01"}'];
    }
}
