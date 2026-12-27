<?php

declare(strict_types=1);

namespace App\Core\Mensageria;

interface EventoHandlerInterface {
    /**
     * Precisa aceitar eventos repetidos e fora de ordem. Uma exceção faz o SQS entregar a mensagem de novo.
     */
    public function tratar(Evento $evento): void;
}
