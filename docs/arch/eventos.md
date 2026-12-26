# Catálogo de eventos

Aqui ficam os eventos trocados entre os microserviços. As decisões por trás deles estão no [ADR-015](../adr/015-saga-coreografada.md) (saga) e no [ADR-016](../adr/016-mensageria-sns-sqs.md) (mensageria).

## Envelope

Todo evento tem estes campos:

| Campo | Tipo | Descrição |
|---|---|---|
| `eventId` | string (UUID) | Identifica a mensagem. Útil para logs e investigação |
| `tipo` | string | Nome do evento, no formato `<origem>.<fato>` |
| `idOS` | int | OS relacionada. Também serve para acompanhar o fluxo nos logs e traces |
| `ocorridoEm` | string (ISO 8601) | Quando o fato aconteceu, com fuso horário |
| `dados` | object | Informações específicas do evento. Pode ser vazio |

O `tipo` também vai como atributo da mensagem no SNS, porque é ele que as assinaturas usam no filtro.

## Regras

- O nome conta algo que já aconteceu: `os.criada`, e não `os.criar`.
- Só publicamos depois de gravar no banco.
- Campos novos são opcionais. Não renomeamos nem removemos os existentes.
- Um evento novo entra no catálogo antes de ser implementado.

## Eventos

| Evento | Quem publica | Quem consome |
|---|---|---|
| [`os.criada`](#oscriada) | OS | Execução |

### `os.criada`

Uma nova OS foi registrada e está pronta para diagnóstico.

**Publicado por:** OS, depois de salvar a OS com a situação `Recebida`.

**Consumido por:**

| Serviço | O que faz | Se chegar repetido |
|---|---|---|
| Execução | Coloca a OS na fila de diagnóstico | Ignora, porque a OS já está registrada |

**Dados:**

| Campo | Tipo | Obrigatório | Descrição |
|---|---|---|---|
| `dataSolicitacao` | string (ISO 8601) | Sim | Define a ordem na fila: a OS mais antiga vem primeiro |

**Exemplo:**

```json
{
  "eventId": "7d9f2c1e-4b8a-4f63-9a57-2e1c0b6d8f34",
  "tipo": "os.criada",
  "idOS": 123,
  "ocorridoEm": "2026-12-26T14:30:00-03:00",
  "dados": {
    "dataSolicitacao": "2026-12-26T14:30:00-03:00"
  }
}
```

**Se falhar:** o SQS tenta de novo e, depois de 5 tentativas, manda a mensagem para a DLQ. Não há compensação, já que nada precisa ser desfeito na OS.
