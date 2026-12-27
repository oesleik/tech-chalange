<?php

declare(strict_types=1);

namespace App\Infrastructure\NewRelic;

final class NewRelicAgent implements NewRelicAgentInterface {
    public function isLoaded(): bool {
        return extension_loaded('newrelic');
    }

    // Um worker é um processo só: sem abrir e fechar a transação, nada é enviado até ele encerrar.
    public function startBackgroundTransaction(string $name): void {
        $this->invoke('newrelic_start_transaction', (string) ini_get('newrelic.appname'));
        $this->invoke('newrelic_background_job', true);
        $this->nameTransaction($name);
    }

    public function endTransaction(bool $ignorar = false): void {
        $this->invoke('newrelic_end_transaction', $ignorar);
    }

    public function nameTransaction(string $name): void {
        $this->invoke('newrelic_name_transaction', $name);
    }

    public function addCustomParameter(string $key, string|int|float|bool $value): void {
        $this->invoke('newrelic_add_custom_parameter', $key, $value);
    }

    public function ignoreTransaction(): void {
        $this->invoke('newrelic_ignore_transaction');
    }

    public function noticeError(\Throwable $error): void {
        $this->invoke('newrelic_notice_error', $error);
    }

    // O nome precisa começar com Custom/. O agente trata o valor como milissegundos.
    public function recordMetric(string $name, float $value): void {
        $this->invoke('newrelic_custom_metric', $name, $value);
    }

    private function invoke(string $function, mixed ...$arguments): void {
        if (!$this->isLoaded() || !function_exists($function)) {
            return;
        }

        $function(...$arguments);
    }
}
