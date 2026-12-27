variable "aws_region" {
  type    = string
  default = "us-east-1"
}

variable "name_prefix" {
  type        = string
  default     = "tech-challenge"
  description = "Prefixo dos nomes. A role de deploy só tem permissão em recursos com este prefixo."
}

variable "ssm_prefix" {
  type        = string
  default     = "/tech-challenge"
  description = "Prefixo dos parâmetros SSM (contrato entre repositórios)."
}

variable "k8s_namespace" {
  type        = string
  default     = "tech-challenge"
  description = "Mesmo K8S_NAMESPACE do workflow de deploy."
}

variable "k8s_service_account" {
  type        = string
  default     = "app"
  description = "Mesmo serviceAccount do chart Helm."
}
