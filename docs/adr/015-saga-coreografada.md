# ADR-015 - Saga coreografada e compensação

**Status:** Proposta  
**Data:** 26/12/2026  
**Participantes:** Oeslei, Augusto  

## Contexto

Com a divisão do [ADR-014](014-divisao-microservicos.md), o fluxo de uma OS passa por quatro serviços, e não dá mais para resolver tudo em uma transação de banco. A fase 4 pede o uso do Saga Pattern, com rollback e compensação em caso de falha.

O fluxo principal é:

```
OS criada → diagnóstico → orçamento → aprovação → execução → OS finalizada → pagamento → entrega
```

O pagamento só acontece depois da execução. Isso pesa na decisão: depois que o reparo começou, não existe uma forma automática de desfazer o trabalho.

## Decisão

Usar uma saga **coreografada**. Cada serviço publica o que aconteceu com ele e reage aos eventos dos outros, sem um coordenador central.

### Quando tentar de novo e quando compensar

Se a falha é técnica, tentamos de novo. É o caso de um serviço fora do ar ou de um e-mail que não saiu. Se continuar falhando, a mensagem vai para a DLQ, como descrito no [ADR-016](016-mensageria-sns-sqs.md).

Compensamos quando o negócio desiste de algo que já teve efeito em outros serviços:

| Situação | O que fazemos |
|---|---|
| Serviço fora do ar ou erro temporário | Tentar de novo e, no limite, DLQ |
| Orçamento rejeitado | A OS vai para `Rejeitada`. Ainda não há baixa de estoque para desfazer |
| OS cancelada antes da execução | Compensar |
| OS aprovada voltou para orçamento | Compensar |
| Pagamento recusado ou expirado | Cancelar a cobrança e gerar outra, com limite de tentativas. O reparo já foi feito |

### OS cancelada

Criamos a situação `Cancelada`, com um campo para o motivo. O cancelamento pode ser:

- **manual**, quando o cliente desiste;
- **automático**, por um processo recorrente que cancela a OS quando vence o prazo de resposta do cliente ou de espera por peças.

Só é possível cancelar antes do início da execução. Ao receber "OS cancelada", cada serviço desfaz a sua parte:

- **OS:** estorna a baixa de estoque, se ela aconteceu, na mesma transação do cancelamento.
- **Orçamento:** invalida o orçamento e avisa o cliente.
- **Execução:** tira a OS da fila.
- **Pagamento:** não faz nada, porque ainda não existe cobrança.

`Cancelada` é diferente de `Rejeitada`: na rejeição, o cliente nunca aprovou o orçamento.

Se o cancelamento e o início do trabalho acontecerem ao mesmo tempo, vale o que o serviço de OS gravar primeiro.

### OS voltou para orçamento

Para manter simples, consideramos que uma OS que volta para orçamento não teve nenhum trabalho efetivado. A OS estorna a baixa de estoque, o Orçamento invalida o anterior e gera outro, a Execução tira a OS da fila e o fluxo recomeça da aprovação.

### Falta de peças

A falta de peças não cancela a OS na hora. Ela continua aprovada, mas não é liberada para execução. Quando entram peças no estoque, tentamos a baixa de novo, começando pela OS aprovada há mais tempo. A baixa é feita para todas as peças da OS ou para nenhuma.

### Cobrança

O Pagamento reage a "OS finalizada", que leva o valor final. Depois de aprovada, a OS não pode ter itens nem valor alterados. Se algo mudar, ela volta para orçamento. Assim, o valor cobrado é sempre um valor que o cliente aprovou.

A OS só é entregue depois de paga. Rejeitadas e canceladas podem ser entregues sem pagamento.

## Alternativas consideradas

O Augusto montou os cenários na [issue 153](https://github.com/oesleik/tech-chalange/issues/153):

- **Orquestração com REST:** é fácil de acompanhar, mas o orquestrador depende de todos os serviços estarem no ar e precisa cuidar das tentativas. As esperas longas, como a aprovação do cliente, exigiriam callbacks.
- **Orquestração com mensageria:** deixa o estado da saga em um só lugar e centraliza as compensações. Seria a melhor opção se o pagamento viesse antes da execução, porque uma recusa exigiria desfazer passos em vários serviços. No nosso fluxo, o orquestrador seria uma peça a mais para pouca compensação.

## Consequências

### Positivas

- Os serviços não dependem uns dos outros estarem no ar para trabalhar.
- As esperas longas não prendem nenhum recurso.
- Dá para incluir um novo consumidor sem mexer em quem publica.

### Negativas

- Não há um lugar único que mostre em que ponto está a saga. Dependemos do `idOS` nos logs e traces, e a situação da OS dá só a visão geral.
- O fluxo completo fica espalhado entre os serviços. O [catálogo de eventos](../arch/eventos.md) precisa estar sempre atualizado.
- Uma compensação também pode falhar. Ela segue a mesma regra de novas tentativas e DLQ.

### O que muda no código atual

- Incluir `Cancelada` e rever as transições de situação. Hoje é possível ir de `Recebida` ou `EmDiagnostico` direto para `EmExecucao`, sem aprovação.
- Impedir a edição de itens depois da aprovação. Hoje ela não verifica a situação da OS.
- Relacionar os lançamentos de estoque com a OS. Sem isso, não dá para saber o que estornar nem evitar uma baixa repetida.
