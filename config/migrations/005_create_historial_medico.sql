-- Migration 005: (Re)crear tabla historial_medico completa
-- Ejecuta este archivo si la tabla se eliminó accidentalmente.

CREATE TABLE IF NOT EXISTS `historial_medico` (
  `id_consulta` int(11) NOT NULL AUTO_INCREMENT,
  `id_animal` int(11) DEFAULT NULL,
  `fecha_consulta` date DEFAULT NULL,
  `veterinario` varchar(100) DEFAULT NULL,
  `diagnostico` text DEFAULT NULL,
  `tratamiento` text DEFAULT NULL,
  `medicamentos` text DEFAULT NULL,
  `peso` DECIMAL(5,2) DEFAULT NULL,
  `temperatura` DECIMAL(5,2) DEFAULT NULL,
  `estado_salud` varchar(100) DEFAULT NULL,
  `proxima_cita` date DEFAULT NULL,
  `proximo_control` date DEFAULT NULL,
  `costo` DECIMAL(10,2) DEFAULT 0,
  `observaciones` text DEFAULT NULL,
  `id_usuario` varchar(50) DEFAULT NULL,
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_consulta`),
  KEY `id_animal` (`id_animal`),
  KEY `idx_historial_id_usuario` (`id_usuario`),
  CONSTRAINT `historial_medico_ibfk_1` FOREIGN KEY (`id_animal`) REFERENCES `animales` (`id_animal`) ON DELETE CASCADE,
  CONSTRAINT `historial_medico_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Nota: si quieres preservar datos anteriores, restaura desde un backup antes de ejecutar.
