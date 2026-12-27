# Fila da OS. Mesma configuração de src/cmd/criar-mensageria-local.php.

# O worker não lê a DLQ. O alerta fica no New Relic (infra-k8s) e filtra pelo sufixo "-dlq".
resource "aws_sqs_queue" "dlq" {
  name                      = "${var.name_prefix}-os-dlq"
  message_retention_seconds = 1209600 # 14 dias, o máximo, para dar tempo de investigar
}

resource "aws_sqs_queue" "events" {
  name                       = "${var.name_prefix}-os"
  visibility_timeout_seconds = 30

  redrive_policy = jsonencode({
    deadLetterTargetArn = aws_sqs_queue.dlq.arn
    maxReceiveCount     = 5
  })
}

data "aws_iam_policy_document" "sns_to_sqs" {
  statement {
    actions   = ["sqs:SendMessage"]
    resources = [aws_sqs_queue.events.arn]

    principals {
      type        = "Service"
      identifiers = ["sns.amazonaws.com"]
    }

    condition {
      test     = "ArnEquals"
      variable = "aws:SourceArn"
      values   = [data.aws_ssm_parameter.execucao_topic_arn.insecure_value]
    }
  }
}

resource "aws_sqs_queue_policy" "events" {
  queue_url = aws_sqs_queue.events.id
  policy    = data.aws_iam_policy_document.sns_to_sqs.json
}

resource "aws_sns_topic_subscription" "execucao" {
  topic_arn            = data.aws_ssm_parameter.execucao_topic_arn.insecure_value
  protocol             = "sqs"
  endpoint             = aws_sqs_queue.events.arn
  raw_message_delivery = true

  filter_policy = jsonencode({
    tipo = [
      "execucao.diagnostico_iniciado",
      "execucao.iniciada",
      "execucao.finalizada",
    ]
  })

  depends_on = [aws_sqs_queue_policy.events]
}
