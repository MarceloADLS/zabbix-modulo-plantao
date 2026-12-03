-- =====================================================================
-- Módulo de Plantão (PostgreSQL) — Script de criação das tabelas
-- Fonte única do DDL do módulo (o Zabbix não cria as tabelas sozinho).
-- Compatível com o schema do Zabbix 7.4 rodando sobre PostgreSQL 13+.
-- Execute com o mesmo usuário/role usado pelo frontend do Zabbix,
-- ANTES de habilitar o módulo. O script é idempotente (pode rodar de novo).
-- =====================================================================

-- Telefone de contato por técnico (userid é a chave única).
CREATE TABLE IF NOT EXISTS module_plantao_phones (
    userid BIGINT NOT NULL,
    phone  VARCHAR(100) NOT NULL DEFAULT '',
    PRIMARY KEY (userid)
);

-- Escala de plantão: um registro por equipe / dia / papel (principal ou reserva).
-- A constraint UNIQUE já cria um índice com prefixo (usrgrpid, schedule_date),
-- que atende as consultas do calendário mensal.
CREATE TABLE IF NOT EXISTS module_plantao_schedule (
    scheduleid    SERIAL NOT NULL,
    usrgrpid      BIGINT NOT NULL,
    userid        BIGINT NOT NULL,
    role_type     VARCHAR(20) NOT NULL,
    schedule_date DATE NOT NULL,
    created_by    BIGINT NOT NULL DEFAULT 0,
    created_at    INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (scheduleid),
    CONSTRAINT module_plantao_schedule_uniq UNIQUE (usrgrpid, schedule_date, role_type)
);

-- Upgrade de versões anteriores: índice redundante com a constraint UNIQUE acima.
DROP INDEX IF EXISTS idx_module_plantao_schedule_group_date;

-- Histórico de alterações (somente inserção): quem, quando, valor anterior e valor novo.
CREATE TABLE IF NOT EXISTS module_plantao_audit (
    auditid       BIGSERIAL NOT NULL,
    clock         INTEGER NOT NULL,                  -- epoch da alteração
    userid        BIGINT NOT NULL,                   -- quem alterou
    username      VARCHAR(100) NOT NULL DEFAULT '',  -- snapshot do login de quem alterou
    entity        VARCHAR(20) NOT NULL,              -- 'schedule' | 'phone'
    action        VARCHAR(10) NOT NULL,              -- 'add' | 'update' | 'delete'
    usrgrpid      BIGINT NOT NULL DEFAULT 0,         -- time em que a alteração foi feita
    target_userid BIGINT NOT NULL DEFAULT 0,         -- dono do telefone (entity = 'phone')
    schedule_date DATE NULL,                         -- dia da escala (entity = 'schedule')
    role_type     VARCHAR(20) NULL,                  -- 'principal' | 'reserva'
    old_value     TEXT NOT NULL DEFAULT '',
    new_value     TEXT NOT NULL DEFAULT '',
    PRIMARY KEY (auditid)
);

CREATE INDEX IF NOT EXISTS idx_module_plantao_audit_group_clock
    ON module_plantao_audit (usrgrpid, clock);

-- Garante que o histórico seja somente inserção: bloqueia UPDATE, DELETE e TRUNCATE.
CREATE OR REPLACE FUNCTION module_plantao_audit_readonly() RETURNS trigger AS $$
BEGIN
    RAISE EXCEPTION 'module_plantao_audit é somente inserção (operação % bloqueada)', TG_OP;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS module_plantao_audit_no_change ON module_plantao_audit;
CREATE TRIGGER module_plantao_audit_no_change
    BEFORE UPDATE OR DELETE ON module_plantao_audit
    FOR EACH ROW EXECUTE FUNCTION module_plantao_audit_readonly();

DROP TRIGGER IF EXISTS module_plantao_audit_no_truncate ON module_plantao_audit;
CREATE TRIGGER module_plantao_audit_no_truncate
    BEFORE TRUNCATE ON module_plantao_audit
    FOR EACH STATEMENT EXECUTE FUNCTION module_plantao_audit_readonly();
