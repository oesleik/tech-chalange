<?php

declare(strict_types=1);

namespace App\Core\Mensageria;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Envelope comum dos eventos trocados entre os microserviços (docs/arch/eventos.md do serviço de OS).
 */
final class Evento {
    // Com microssegundos, porque a data também serve para descartar eventos antigos.
    public const FORMATO_DATA = 'Y-m-d\TH:i:s.uP';

    public readonly string $eventId;
    public readonly DateTimeImmutable $ocorridoEm;

    /** @param array<string, mixed> $dados */
    public function __construct(
        public readonly string $tipo,
        public readonly int $idOS,
        public readonly array $dados = [],
        ?DateTimeImmutable $ocorridoEm = null,
        ?string $eventId = null,
    ) {
        $this->ocorridoEm = $ocorridoEm ?? new DateTimeImmutable();
        $this->eventId = $eventId ?? self::gerarUuid();
    }

    public function paraJson(): string {
        return json_encode([
            'eventId' => $this->eventId,
            'tipo' => $this->tipo,
            'idOS' => $this->idOS,
            'ocorridoEm' => $this->ocorridoEm->format(self::FORMATO_DATA),
            'dados' => (object) $this->dados,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function deJson(string $json): self {
        $envelope = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        if (
            !is_array($envelope)
            || !is_string($envelope['eventId'] ?? null)
            || !is_string($envelope['tipo'] ?? null)
            || !is_int($envelope['idOS'] ?? null)
            || !is_string($envelope['ocorridoEm'] ?? null)
            || !is_array($envelope['dados'] ?? [])
        ) {
            throw new InvalidArgumentException('Envelope de evento inválido.');
        }

        return new self(
            tipo: $envelope['tipo'],
            idOS: $envelope['idOS'],
            dados: $envelope['dados'] ?? [],
            ocorridoEm: new DateTimeImmutable($envelope['ocorridoEm']),
            eventId: $envelope['eventId'],
        );
    }

    private static function gerarUuid(): string {
        $bytes = random_bytes(16);
        $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
        $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
