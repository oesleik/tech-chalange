# Catálogo de eventos

Aqui ficam os eventos trocados entre os microserviços. As decisões por trás deles estão no [ADR-015](../adr/015-saga-coreografada.md) (saga) e no [ADR-016](../adr/016-mensageria-sns-sqs.md) (mensageria).

## Envelope

Todo evento tem estes campos:

| Campo | Tipo | Descrição |
|---|---|---|
| `eventId` | string (UUID) | Identifica a mensagem. Útil para logs e investigação |
| `tipo` | string | Nome do evento, no formato `<origem>.<fato>` |
| `idOS` | int | OS relacionada. Também serve para acompanhar o fluxo nos logs e traces |
| `ocorridoEm` | string (ISO 8601) | Quando o fato aconteceu, com fuso horário e microssegundos. A Execução usa essa data para descartar eventos da OS mais antigos que o último aplicado |
| `dados` | object | Informações específicas do evento. Pode ser vazio |

O `tipo` também vai como atributo da mensagem no SNS, porque é ele que as assinaturas usam no filtro.

## Regras

- O nome conta algo que já aconteceu: `os.criada`, e não `os.criar`.
- Só publicamos depois de gravar no banco.
- Campos novos são opcionais. Não renomeamos nem removemos os existentes.
- Um evento novo entra no catálogo antes de ser implementado.
- **Repetição:** o mesmo evento pode chegar mais de uma vez. Quem consome precisa chegar ao mesmo resultado.
- **Falha ou evento fora de ordem:** quem consome falha e o SQS tenta de novo. Depois de 5 tentativas, a mensagem vai para a DLQ.

## Eventos

| Evento | Publicado quando | `dados` | Quem consome e o que faz |
|---|---|---|---|
| `os.criada` | A OS é registrada | `dataSolicitacao` | Execução: põe na fila de diagnóstico |
| `os.aguardando_aprovacao` | O orçamento é enviado, ou refeito depois da aprovação | — | Execução: tira da fila |
| `os.aprovada` | O cliente aprova o orçamento | `dataAprovacao` | Execução: põe na fila de reparo |
| `os.rejeitada` | O cliente rejeita o orçamento | — | Execução: mantém fora da fila |
| `os.cancelada` | A OS é cancelada antes do início da execução | `motivo` | Execução: tira da fila em definitivo |
| `execucao.diagnostico_iniciado` | Um mecânico pega uma OS recebida | — | OS: muda para `EmDiagnostico` |
| `execucao.iniciada` | Um mecânico pega uma OS aprovada | — | OS: muda para `EmExecucao` |
| `execucao.finalizada` | O reparo termina | — | OS: muda para `Finalizada` |

O prefixo do evento indica quem publica. Todos os campos de `dados` são strings obrigatórias, e as datas seguem a ISO 8601.

Um evento só ganha seção própria se a tabela não bastar, como no caso de uma compensação.

## Exemplo

```json
{
  "eventId": "7d9f2c1e-4b8a-4f63-9a57-2e1c0b6d8f34",
  "tipo": "os.criada",
  "idOS": 123,
  "ocorridoEm": "2026-12-26T14:30:00.123456-03:00",
  "dados": {
    "dataSolicitacao": "2026-12-26T14:30:00-03:00"
  }
}
```
