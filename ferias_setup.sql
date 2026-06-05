-- =============================================
-- StaffHub — Gestão de Férias
-- Script de criação da tabela 'ferias'
-- =============================================

USE staffhub;

CREATE TABLE IF NOT EXISTS ferias (
    id                          INT AUTO_INCREMENT PRIMARY KEY,
    id_funcionario              INT NOT NULL,

    -- Período Aquisitivo
    data_admissao               DATE NOT NULL,
    periodo_aquisitivo_inicio   DATE NOT NULL,
    periodo_aquisitivo_fim      DATE NOT NULL,

    -- Período de Gozo (férias solicitadas)
    data_inicio_ferias          DATE NOT NULL,
    data_fim_ferias             DATE NOT NULL,
    dias_solicitados            INT NOT NULL,

    -- Abono pecuniário (venda de até 1/3 das férias)
    dias_abono                  INT DEFAULT 0,

    -- Status / Fluxo de Aprovação
    status                      ENUM('pendente','aprovada','reprovada','cancelada') DEFAULT 'pendente',
    motivo_reprovacao           TEXT NULL,
    aprovado_por                INT NULL,
    data_aprovacao              DATETIME NULL,

    -- Controle
    observacoes                 TEXT NULL,
    created_at                  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at                  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (id_funcionario) REFERENCES membros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
