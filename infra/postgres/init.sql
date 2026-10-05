-- Infra init: БД под каждый сервис + тестовые БД (TICKET-001).
-- Выполняется один раз при первом старте volume pgdata (docker-entrypoint-initdb.d).
-- Расширения (pgcrypto/pg_trgm/vector/citext) ставятся per-DB в миграциях сервисов
-- (коннект суперюзером postgres), здесь — только сами базы.
SELECT 'CREATE DATABASE auth_db'       WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'auth_db')\gexec
SELECT 'CREATE DATABASE world_db'      WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'world_db')\gexec
SELECT 'CREATE DATABASE chat_db'       WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'chat_db')\gexec
SELECT 'CREATE DATABASE ai_db'         WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'ai_db')\gexec
SELECT 'CREATE DATABASE auth_db_test'  WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'auth_db_test')\gexec
SELECT 'CREATE DATABASE world_db_test' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'world_db_test')\gexec
SELECT 'CREATE DATABASE chat_db_test'  WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'chat_db_test')\gexec
SELECT 'CREATE DATABASE ai_db_test'    WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'ai_db_test')\gexec
SELECT 'CREATE DATABASE admin_db'      WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'admin_db')\gexec
SELECT 'CREATE DATABASE admin_db_test' WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'admin_db_test')\gexec
