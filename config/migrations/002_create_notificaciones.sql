-- Migration: crear tabla notificaciones
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id_notificacion` INT(11) NOT NULL AUTO_INCREMENT,
  `tipo` ENUM('adopcion','jornada','devolucion','sistema','denuncia') NOT NULL,
  `tipo_id` INT(11) DEFAULT NULL,
  `mensaje` TEXT NOT NULL,
  `destino_usuario` VARCHAR(50) DEFAULT NULL,
  `leido` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id_notificacion`),
  KEY `idx_notificaciones_destino` (`destino_usuario`),
  KEY `idx_notificaciones_leido` (`leido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Nota: ejecutar este archivo para crear la tabla de notificaciones
