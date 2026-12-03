-- =====================================================================
-- Módulo de Plantão (PostgreSQL) — Remoção das tabelas
-- Rode SOMENTE depois de desabilitar o módulo em Administration → General → Modules.
-- ATENÇÃO: apaga definitivamente a escala, os telefones e o histórico.
-- =====================================================================

DROP TABLE IF EXISTS module_plantao_audit;
DROP FUNCTION IF EXISTS module_plantao_audit_readonly();
DROP TABLE IF EXISTS module_plantao_schedule;
DROP TABLE IF EXISTS module_plantao_phones;
