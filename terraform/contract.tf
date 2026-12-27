# Parâmetros do tech-challenge-infra-k8s. Se algum não existir, o plan falha aqui (o
# workflow de deploy checa antes, com mensagem melhor).

data "aws_ssm_parameter" "cluster_name" {
  name = "${var.ssm_prefix}/eks/cluster_name"
}

# Tópico em que este serviço publica.
data "aws_ssm_parameter" "os_topic_arn" {
  name = "${var.ssm_prefix}/sns/os_topic_arn"
}

# Tópico que este serviço assina.
data "aws_ssm_parameter" "execucao_topic_arn" {
  name = "${var.ssm_prefix}/sns/execucao_topic_arn"
}
