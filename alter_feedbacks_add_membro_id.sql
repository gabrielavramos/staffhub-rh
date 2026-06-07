-- Adiciona coluna membro_id e FK para tabela feedbacks
ALTER TABLE feedbacks
  ADD COLUMN membro_id INT NULL AFTER avaliacao;

ALTER TABLE feedbacks
  ADD CONSTRAINT fk_feedbacks_membros FOREIGN KEY (membro_id) REFERENCES membros(id) ON DELETE SET NULL;
