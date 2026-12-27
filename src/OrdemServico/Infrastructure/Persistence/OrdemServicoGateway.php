<?php

declare(strict_types=1);

namespace App\OrdemServico\Infrastructure\Persistence;

use App\Core\AppDatabase;
use App\OrdemServico\Application\Gateway\OrdemServicoGatewayInterface;
use App\OrdemServico\Domain\Entity\OrdemServico;
use App\OrdemServico\Domain\Enum\SituacaoOrdemServicoEnum;
use App\OrdemServico\Domain\Exception\SituacaoBloqueadaException;
use App\OrdemServico\Domain\ValueObject\FiltroOrdemServico;

final class OrdemServicoGateway implements OrdemServicoGatewayInterface {
    private const TABELA = 'ordens_servico';

    public function __construct(
        private readonly AppDatabase $pdo,
    ) {}

    public function buscarPorId(int $id): ?OrdemServico {
        $stmt = $this->pdo->prepare('SELECT * FROM ' . self::TABELA . ' WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $row ? OrdemServicoMapper::paraEntidade($row) : null;
    }

    public function listar(FiltroOrdemServico $filtro): array {
        [$where, $params] = $this->montarWhere($filtro);
        $terminalCondition = 'situacao NOT IN (?, ?)';
        $terminalParams = [SituacaoOrdemServicoEnum::FINALIZADA->value, SituacaoOrdemServicoEnum::ENTREGUE->value];
        $where = $where ? "($where) AND $terminalCondition" : $terminalCondition;
        $params = array_merge($params, $terminalParams);
        $queryWhere = "WHERE $where";

        $query = "SELECT * FROM " . self::TABELA . " $queryWhere
            ORDER BY CASE situacao
                WHEN 'EmExecucao' THEN 1
                WHEN 'AguardandoAprovacao' THEN 2
                WHEN 'EmDiagnostico' THEN 3
                WHEN 'Recebida' THEN 4
                WHEN 'Aprovada' THEN 5
                WHEN 'Rejeitada' THEN 6
                WHEN 'Cancelada' THEN 7
                ELSE 99
            END, data_solicitacao ASC";

        if ($filtro->limit > 0) {
            $query .= ' LIMIT ' . $filtro->limit;
        }

        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);

        $resultado = [];
        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            $resultado[] = OrdemServicoMapper::paraEntidade($row);
        }

        return $resultado;
    }

    public function inserir(OrdemServico $ordemServico): OrdemServico {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ' . self::TABELA . ' (id_cliente, id_veiculo, situacao, valor_total, data_solicitacao, data_situacao)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $ordemServico->idCliente(),
            $ordemServico->idVeiculo(),
            $ordemServico->situacao()->value,
            $ordemServico->valorTotal(),
            $ordemServico->dataSolicitacao()->format('Y-m-d H:i:s'),
            $ordemServico->dataSituacao()->format('Y-m-d H:i:s'),
        ]);

        return $ordemServico->comId((int) $this->pdo->lastInsertId());
    }

    public function atualizarSituacao(OrdemServico $ordemServico, SituacaoOrdemServicoEnum $situacaoAnterior): OrdemServico {
        $sql    = 'UPDATE ' . self::TABELA . ' SET situacao = ?, data_situacao = ?';
        $params = [
            $ordemServico->situacao()->value,
            $ordemServico->dataSituacao()->format('Y-m-d H:i:s'),
        ];

        if ($ordemServico->dataAprovacao() !== null) {
            $sql      .= ', data_aprovacao = ?';
            $params[]  = $ordemServico->dataAprovacao()->format('Y-m-d H:i:s');
        }

        if ($ordemServico->motivoCancelamento() !== null) {
            $sql      .= ', motivo_cancelamento = ?';
            $params[]  = $ordemServico->motivoCancelamento();
        }

        $sql      .= ' WHERE id = ? AND situacao = ?';
        $params[]  = $ordemServico->id();
        $params[]  = $situacaoAnterior->value;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            throw new SituacaoBloqueadaException('A situação da ordem de serviço mudou. Consulte e tente de novo.');
        }

        return $ordemServico;
    }

    public function atualizarValorTotal(int $id, float $valorTotal): void {
        $this->pdo->prepare('UPDATE ' . self::TABELA . ' SET valor_total = ? WHERE id = ?')
            ->execute([$valorTotal, $id]);
    }

    /** @return array{string, array<mixed>} */
    private function montarWhere(FiltroOrdemServico $filtro): array {
        $conds  = [];
        $params = [];

        if ($filtro->situacao !== null) {
            $conds[]  = 'situacao = ?';
            $params[] = $filtro->situacao->value;
        }
        if ($filtro->idCliente !== null) {
            $conds[]  = 'id_cliente = ?';
            $params[] = $filtro->idCliente;
        }
        if ($filtro->idVeiculo !== null) {
            $conds[]  = 'id_veiculo = ?';
            $params[] = $filtro->idVeiculo;
        }

        return [implode(' AND ', $conds), $params];
    }
}
