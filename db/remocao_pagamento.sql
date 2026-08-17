-- Remove as colunas de assinatura/pagamento (Stripe/MercadoPago) de `instituicoes`.
-- Rode manualmente (phpMyAdmin ou `mysql`) contra o banco já existente —
-- os arquivos db/migracao_*.sql só rodam automaticamente em um volume novo/vazio.

SET @dbname = DATABASE();
SET @tablename = 'instituicoes';

-- stripe_customer_id
SET @columnname = 'stripe_customer_id';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name=@tablename AND table_schema=@dbname AND column_name=@columnname) > 0,
  CONCAT("ALTER TABLE ", @tablename, " DROP COLUMN ", @columnname, ";"),
  "SELECT 1"
));
PREPARE dropIfExists FROM @preparedStatement;
EXECUTE dropIfExists;
DEALLOCATE PREPARE dropIfExists;

-- stripe_subscription_id
SET @columnname = 'stripe_subscription_id';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name=@tablename AND table_schema=@dbname AND column_name=@columnname) > 0,
  CONCAT("ALTER TABLE ", @tablename, " DROP COLUMN ", @columnname, ";"),
  "SELECT 1"
));
PREPARE dropIfExists FROM @preparedStatement;
EXECUTE dropIfExists;
DEALLOCATE PREPARE dropIfExists;

-- plano_ativo
SET @columnname = 'plano_ativo';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name=@tablename AND table_schema=@dbname AND column_name=@columnname) > 0,
  CONCAT("ALTER TABLE ", @tablename, " DROP COLUMN ", @columnname, ";"),
  "SELECT 1"
));
PREPARE dropIfExists FROM @preparedStatement;
EXECUTE dropIfExists;
DEALLOCATE PREPARE dropIfExists;

-- trial_expira_em
SET @columnname = 'trial_expira_em';
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE table_name=@tablename AND table_schema=@dbname AND column_name=@columnname) > 0,
  CONCAT("ALTER TABLE ", @tablename, " DROP COLUMN ", @columnname, ";"),
  "SELECT 1"
));
PREPARE dropIfExists FROM @preparedStatement;
EXECUTE dropIfExists;
DEALLOCATE PREPARE dropIfExists;
