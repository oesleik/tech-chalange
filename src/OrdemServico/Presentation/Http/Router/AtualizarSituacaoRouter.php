<?php

declare(strict_types=1);

namespace App\OrdemServico\Presentation\Http\Router;

use App\OrdemServico\Presentation\Http\Controller\AtualizarSituacaoController;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AtualizarSituacaoRouter {
    public function __construct(private readonly AtualizarSituacaoController $controller) {}

    public function atualizarParaAguardandoAprovacao(int $id, ResponseInterface $response): ResponseInterface {
        return $this->controller->atualizarParaAguardandoAprovacao($id, $response);
    }

    public function atualizarParaEntregue(int $id, ResponseInterface $response): ResponseInterface {
        return $this->controller->atualizarParaEntregue($id, $response);
    }

    public function atualizarParaCancelada(int $id, ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
        return $this->controller->atualizarParaCancelada($id, $request, $response);
    }
}
