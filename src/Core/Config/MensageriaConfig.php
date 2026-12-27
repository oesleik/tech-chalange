<?php

declare(strict_types=1);

namespace App\Core\Config;

class MensageriaConfig extends AbstractConfig {
    public function getTopicoArn(): string {
        return $this->getStringEnv("SNS_TOPIC_ARN") ?: throw MissingConfigException::make("SNS_TOPIC_ARN");
    }

    public function getFilaUrl(): string {
        return $this->getStringEnv("SQS_QUEUE_URL") ?: throw MissingConfigException::make("SQS_QUEUE_URL");
    }
}
