<?php

declare(strict_types=1);

// Consome a fila SQS do serviço até receber SIGTERM, SIGINT ou SIGQUIT.

use App\Infrastructure\Mensageria\ConsumidorFila;
use App\Core\ServiceContainerBuilder;
use App\Infrastructure\NewRelic\NewRelicAgentInterface;

require_once __DIR__ . '/../bootstrap.php';

$container = new ServiceContainerBuilder()->build();
$consumidor = $container->get(ConsumidorFila::class);

// O agente abre uma transação ao iniciar o processo. Aqui, cada evento tem a sua.
$container->get(NewRelicAgentInterface::class)->endTransaction(ignorar: true);

$parar = false;
$encerrar = function () use (&$parar): void {
    $parar = true;
};
pcntl_async_signals(true);
pcntl_signal(SIGTERM, $encerrar);
pcntl_signal(SIGINT, $encerrar);
pcntl_signal(SIGQUIT, $encerrar); // sinal de parada da imagem php:fpm

while (!$parar) {
    $consumidor->processarLote();
}
