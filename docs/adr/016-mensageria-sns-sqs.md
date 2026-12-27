# ADR-016 - Mensageria com SNS e SQS

**Status:** Proposta  
**Data:** 26/12/2026  
**Participantes:** Oeslei, Augusto  

## Contexto

A saga do [ADR-015](015-saga-coreografada.md) depende de eventos. Um mesmo evento pode interessar a mais de um serviço, e nenhum deles deve perder mensagens por estar fora do ar.

Já usamos a AWS ([ADR-011](011-aws.md)) e temos pouco tempo, então a preferência é por serviços gerenciados e com pouca configuração.

## Decisão

Usar **SNS** para publicar e **SQS** para consumir:

- um tópico SNS para cada serviço que publica eventos;
- uma fila SQS para cada serviço que consome, com uma DLQ;
- assinaturas com filtro por tipo de evento, para cada fila receber só o que interessa.

```
OS ──► tópico da OS ──┬──► fila da Execução  ──► worker
                      ├──► fila do Orçamento ──► worker
                      └──► fila do Pagamento ──► worker
```

Cada serviço tem um worker que lê a fila e chama o handler do evento recebido.

### Quem cria o quê

O `tech-challenge-infra-k8s` cria os tópicos e publica os ARNs no SSM, seguindo o contrato do [ADR-013](013-divisao-repositorios.md). Cada serviço cria no próprio repositório a sua fila, a DLQ e as assinaturas. Assim, os tópicos já existem quando os serviços sobem, em qualquer ordem.

### Formato e conteúdo dos eventos

Todos os eventos usam o mesmo envelope, descrito no [catálogo de eventos](../arch/eventos.md).

Um evento pode levar os dados de que o consumidor precisa, ou só a identificação para ele consultar o outro serviço. Decidimos caso a caso, conforme a criticidade e o que o consumidor já tem. Na dúvida, preferimos levar os dados no evento, para que um serviço não dependa do outro para processar a fila.

### Mensagens repetidas ou fora de ordem

O SQS padrão pode entregar a mesma mensagem mais de uma vez e não garante a ordem. Por isso, todo handler segue duas regras:

- **Conferir o estado atual antes de agir.** Se a OS já está cancelada, um "OS aprovada" atrasado é ignorado. Se a cobrança da OS já existe, não gera outra. Quando a repetição causaria um efeito duplicado, como na baixa de estoque e na cobrança, uma chave única no banco reforça essa proteção.
- **Falhar se ainda não dá para processar.** Se o evento depende de outro que ainda não chegou, o handler falha e o SQS entrega a mensagem de novo mais tarde.

Isso não cobre todos os casos. Se uma OS aprovada voltar para orçamento e o "OS aprovada" antigo só chegar depois, ela pode reaparecer na fila sem uma nova aprovação. Como há ações de pessoas entre esses passos, a mensagem teria que atrasar muito, e aceitamos esse risco. Se virar um problema, podemos incluir uma versão nos eventos.

### Falhas

O worker só apaga a mensagem depois de gravar o resultado e publicar os eventos gerados. Se algo falhar antes disso, o SQS entrega a mensagem de novo. Nesse caso, o handler precisa publicar os eventos mesmo que os dados já estejam gravados.

Depois de 5 tentativas, a mensagem vai para a DLQ. O worker não lê a DLQ: ela gera um alerta no New Relic, alguém investiga e reenvia a mensagem.

### Sem outbox por enquanto

Quando a ação começa por uma requisição HTTP, o serviço grava no banco e depois publica o evento. Se o processo cair entre os dois passos, o evento se perde e a OS fica parada. O padrão outbox resolveria, gravando o evento na mesma transação e publicando depois. Por ser um projeto de estudos com prazo curto, aceitamos esse risco.

## Alternativas consideradas

- **Só SQS:** quem publica precisaria conhecer e enviar para a fila de cada consumidor.
- **EventBridge:** tem filtros e roteamento melhores, mas não precisamos deles agora.
- **SNS e SQS FIFO:** garantem a ordem por OS, mas têm mais configuração e não dispensam o cuidado com repetição nos handlers.
- **RabbitMQ ou Kafka:** seriam mais uma infraestrutura para manter, sem ganho para o nosso volume.

## Consequências

### Positivas

- Um serviço fora do ar encontra as mensagens na fila quando volta.
- Incluir um consumidor não exige mudança em quem publica.
- Não há servidor de mensageria para administrar.

### Negativas

- Pode haver perda de evento em ações iniciadas por HTTP, como explicado acima.
- Todo handler precisa tratar repetição e ordem, o que dá mais trabalho e pede testes próprios.
- Os dados ficam consistentes com algum atraso entre os serviços.
- Um tópico novo exige deploy da infra antes do serviço.

## Ambiente local

O AWS Emulator oficial roda no Docker Compose deste repositório e atendeu ao que usamos: filtro por tipo, entrega sem envelope do SNS e DLQ. Ele guarda tudo em memória, então cada worker recria a própria fila ao subir.
