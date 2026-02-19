-- Migration: Agregar columna 'leido' a historial_devoluciones
ALTER TABLE historial_devoluciones
ADD COLUMN IF NOT EXISTS leido TINYINT(1) NOT NULL DEFAULT 0;

-- Nota: ejecutar este archivo en la base de datos (phpMyAdmin, CLI, o herramienta de migración)
