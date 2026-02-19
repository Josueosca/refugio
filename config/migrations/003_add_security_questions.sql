-- Migration 003: Añadir columnas para 3 preguntas/respuestas de seguridad
ALTER TABLE usuarios
  ADD COLUMN pregunta_seguridad_2 VARCHAR(255) DEFAULT NULL,
  ADD COLUMN pregunta_seguridad_3 VARCHAR(255) DEFAULT NULL,
  ADD COLUMN respuesta_seguridad_2 VARCHAR(255) DEFAULT NULL,
  ADD COLUMN respuesta_seguridad_3 VARCHAR(255) DEFAULT NULL;
