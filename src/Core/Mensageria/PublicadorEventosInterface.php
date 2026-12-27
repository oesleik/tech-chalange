<?php

declare(strict_types=1);

namespace App\Core\Mensageria;

interface PublicadorEventosInterface {
    public function publicar(Evento $evento): void;
}
