-- Create application schemas and test database for GURINDAM-KEU
CREATE SCHEMA IF NOT EXISTS staging;
CREATE SCHEMA IF NOT EXISTS analytics;

CREATE EXTENSION IF NOT EXISTS pgcrypto;

SELECT 'CREATE DATABASE gurindam_keu_test OWNER gurindam'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'gurindam_keu_test')\gexec

\connect gurindam_keu_test;
CREATE SCHEMA IF NOT EXISTS staging;
CREATE SCHEMA IF NOT EXISTS analytics;
CREATE EXTENSION IF NOT EXISTS pgcrypto;
