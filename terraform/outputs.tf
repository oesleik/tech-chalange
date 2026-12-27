output "queue_url" {
  value       = aws_sqs_queue.events.url
  description = "SQS_QUEUE_URL do worker."
}

output "topic_arn" {
  value       = data.aws_ssm_parameter.os_topic_arn.insecure_value
  description = "SNS_TOPIC_ARN em que o serviço publica."
}
