<?php

declare(strict_types=1);

// Cria no emulador o que o Terraform cria na AWS: a fila deste serviço, a DLQ e a assinatura.
// Pode rodar várias vezes. Os tópicos entram aqui para os serviços subirem em qualquer ordem.

use AsyncAws\Sns\SnsClient;
use AsyncAws\Sqs\SqsClient;

require_once __DIR__ . '/../../vendor/autoload.php';

const FILA = 'tech-challenge-os';
const ORIGEM = 'tech-challenge-execucao';
const EVENTOS = ['execucao.diagnostico_iniciado', 'execucao.iniciada', 'execucao.finalizada'];

if (!getenv('AWS_ENDPOINT_URL')) {
    fwrite(STDERR, "AWS_ENDPOINT_URL não definida: este script é só para o emulador local.\n");
    exit(1);
}

$sns = new SnsClient();
$sqs = new SqsClient();

$sns->createTopic(['Name' => 'tech-challenge-os'])->resolve();
$topicoOrigem = $sns->createTopic(['Name' => ORIGEM])->getTopicArn();

$criarFila = function (string $nome, array $atributos = []) use ($sqs): string {
    $url = $sqs->createQueue(['QueueName' => $nome, 'Attributes' => $atributos])->getQueueUrl();
    $dados = $sqs->getQueueAttributes(['QueueUrl' => $url, 'AttributeNames' => ['QueueArn']])->getAttributes();

    return $dados['QueueArn'];
};

$dlqArn = $criarFila(FILA . '-dlq');
$filaArn = $criarFila(FILA, [
    'VisibilityTimeout' => '30',
    'RedrivePolicy' => json_encode(['deadLetterTargetArn' => $dlqArn, 'maxReceiveCount' => 5]),
    'Policy' => json_encode([
        'Version' => '2012-10-17',
        'Statement' => [[
            'Effect' => 'Allow',
            'Principal' => ['Service' => 'sns.amazonaws.com'],
            'Action' => 'sqs:SendMessage',
            'Resource' => '*',
            'Condition' => ['ArnEquals' => ['aws:SourceArn' => $topicoOrigem]],
        ]],
    ]),
]);

$sns->subscribe([
    'TopicArn' => $topicoOrigem,
    'Protocol' => 'sqs',
    'Endpoint' => $filaArn,
    'Attributes' => [
        'RawMessageDelivery' => 'true',
        'FilterPolicy' => json_encode(['tipo' => EVENTOS]),
    ],
])->resolve();

echo 'Fila ' . FILA . " pronta.\n";
