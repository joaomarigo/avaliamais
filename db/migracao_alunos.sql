-- Permite que usuários tenham o cargo de 'aluno'
ALTER TABLE `usuarios` MODIFY COLUMN `cargo` ENUM('professor','coordenador','aluno') NOT NULL DEFAULT 'professor';

-- Adiciona o código de acesso para a instituição (para os alunos se cadastrarem nela)
SET @dbname = DATABASE();
SET @tablename = 'instituicoes';
SET @columnname = 'codigo_acesso';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (table_name = @tablename) AND (table_schema = @dbname) AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD ", @columnname, " VARCHAR(20) UNIQUE NULL;")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Gera um código padrão para a Escola Padrão (ID 1) se estiver vazio
UPDATE `instituicoes` SET `codigo_acesso` = 'ESCOLA-PADRAO-123' WHERE `id` = 1 AND `codigo_acesso` IS NULL;

-- Adiciona a coluna usuario_id em respostas_aluno
SET @tablename = 'respostas_aluno';
SET @columnname = 'usuario_id';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE (table_name = @tablename) AND (table_schema = @dbname) AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD ", @columnname, " INT(11) NULL, ADD CONSTRAINT fk_resposta_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE;")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Cria a tabela de redações feitas pelos alunos
CREATE TABLE IF NOT EXISTS `redacoes_aluno` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `redacao_id` INT(11) NOT NULL,
  `usuario_id` INT(11) NOT NULL,
  `texto` LONGTEXT NOT NULL,
  `nota` DECIMAL(5,2) NULL,
  `feedback_ia` LONGTEXT NULL,
  `data_envio` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_redacao_aluno_ref` FOREIGN KEY (`redacao_id`) REFERENCES `redacoes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_redacao_usuario_ref` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
