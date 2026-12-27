ALTER TABLE `ordens_servico`
    MODIFY COLUMN `situacao` ENUM('Recebida', 'EmDiagnostico', 'AguardandoAprovacao', 'Aprovada', 'Rejeitada', 'EmExecucao', 'Finalizada', 'Entregue', 'Cancelada') NOT NULL DEFAULT 'Recebida',
    ADD COLUMN `motivo_cancelamento` VARCHAR(255) NULL AFTER `data_situacao`;
