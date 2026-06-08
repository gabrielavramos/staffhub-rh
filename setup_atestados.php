<?php
include("conexao.php");

$sql = "CREATE TABLE IF NOT EXISTS atestados (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    id_funcionario      INT NOT NULL,

    -- Informações do Atestado
    data_inicio         DATE NOT NULL,
    data_fim            DATE NOT NULL,
    justificativa       TEXT NOT NULL,
    arquivo_anexo       VARCHAR(255) NOT NULL,
    
    -- Status / Fluxo de Aprovação
    status              ENUM('pendente','aprovado','rejeitado') DEFAULT 'pendente',
    observacao_gestor   TEXT NULL,
    aprovado_por        INT NULL,
    data_aprovacao      DATETIME NULL,

    -- Controle
    created_at          DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (id_funcionario) REFERENCES membros(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql)) {
    echo "Tabela atestados criada com sucesso!";
} else {
    echo "Erro ao criar tabela: " . mysqli_error($conn);
}
?>
