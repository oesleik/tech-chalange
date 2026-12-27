# ADR-014 - Divisão em quatro microserviços

**Status:** Proposta  
**Data:** 26/12/2026  
**Participantes:** Oeslei, Augusto, Claudio  

## Contexto

A fase 4 pede que a aplicação seja dividida em três microserviços, cada um com banco e pipeline próprios: Ordem de Serviço, Orçamento e Pagamento (Billing) e Execução e Produção. Pelo menos um deles precisa usar banco NoSQL.

Hoje tudo isso está em uma única aplicação PHP com um único MySQL. A situação da OS é o centro do fluxo, e quase todas as outras partes dependem dela.

## Decisão

Dividir a aplicação em quatro serviços:

| Serviço | Responsabilidade | Banco |
|---|---|---|
| OS | Abertura, itens, situação e histórico da OS. Também mantém clientes, veículos, peças e estoque | MySQL (atual) |
| Execução | Fila de trabalho e registro de início e fim do diagnóstico e do reparo | MySQL (mesma instância, com banco e usuário próprios) |
| Orçamento | Geração, envio e aprovação ou rejeição do orçamento | NoSQL |
| Pagamento | Cobrança e integração com o Mercado Pago | A definir |

O repositório atual passa a ser o serviço de OS, à medida que as outras responsabilidades saem dele.

Nenhum serviço acessa o banco de outro. A comunicação está descrita no [ADR-015](015-saga-coreografada.md) e no [ADR-016](016-mensageria-sns-sqs.md).

### A situação oficial fica no serviço de OS

O mecânico pega a próxima OS e registra o início e o fim do trabalho na Execução. Ela avisa por eventos, e o serviço de OS atualiza a situação. A Execução guarda só o que precisa para organizar a fila. Se houver divergência entre os dois, vale o que está na OS.

### Orçamento separado de Pagamento

Preferimos separar porque eles mudam por motivos diferentes: o orçamento muda com as regras de negociação e aprovação, e o pagamento muda com o Mercado Pago e as formas de cobrança. Eles também atuam em momentos distintos, um antes e outro depois da execução, e a cobrança se baseia na OS finalizada, não no orçamento.

### Estoque continua na OS

Por enquanto o estoque não vira um serviço. Assim, a aprovação da OS e a baixa das peças podem acontecer na mesma transação do MySQL.

## Alternativas consideradas

- **Três serviços, com Orçamento e Pagamento juntos:** segue o enunciado ao pé da letra e dá menos trabalho para montar e operar. Foi descartada pela diferença de responsabilidades.
- **Execução só de leitura:** ela apenas manteria a fila, e o mecânico registraria tudo na OS. É mais simples, mas não atende bem ao enunciado, que pede que a Execução atualize o andamento e comunique a finalização.
- **Situação da OS na Execução:** deixaria a informação mais importante do sistema dividida entre dois serviços.

## Consequências

### Positivas

- Cada serviço pode evoluir e ser publicado separadamente.
- Existe um único lugar para consultar a situação oficial da OS.
- Uma falha no Mercado Pago não impede abrir, orçar ou executar uma OS.

### Negativas

- A fila da Execução pode ficar alguns instantes atrasada em relação à OS.
- O serviço de OS continua sendo o maior de todos, por manter estoque e cadastros.

## Pendências

- Escolher o banco NoSQL do Orçamento e o banco do Pagamento.
- Complementar o [ADR-013](013-divisao-repositorios.md) com os novos repositórios e a ordem de deploy.
