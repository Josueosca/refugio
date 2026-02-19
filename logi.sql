-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         12.0.2-MariaDB - mariadb.org binary distribution
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.11.0.7065
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para mision
CREATE DATABASE IF NOT EXISTS `mision` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci */;
USE `mision`;

-- Volcando estructura para tabla mision.adopciones
CREATE TABLE IF NOT EXISTS `adopciones` (
  `id_adopcion` int(11) NOT NULL AUTO_INCREMENT,
  `id_animal` int(11) DEFAULT NULL,
  `id_adoptante` varchar(50) DEFAULT NULL,
  `fecha_solicitud` date DEFAULT NULL,
  `fecha_aprobacion` date DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `estado` enum('solicitada','entrevista','aprobada','rechazada','completada','devuelto') DEFAULT 'solicitada',
  `contrato_url` varchar(255) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  PRIMARY KEY (`id_adopcion`),
  KEY `id_animal` (`id_animal`),
  KEY `idx_adopciones_estado` (`estado`),
  KEY `idx_adopciones_fecha` (`fecha_solicitud`),
  KEY `adopciones_ibfk_3` (`id_adoptante`),
  CONSTRAINT `adopciones_ibfk_1` FOREIGN KEY (`id_animal`) REFERENCES `animales` (`id_animal`),
  CONSTRAINT `adopciones_ibfk_2` FOREIGN KEY (`id_adoptante`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `adopciones_ibfk_3` FOREIGN KEY (`id_adoptante`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.animales
CREATE TABLE IF NOT EXISTS `animales` (
  `id_animal` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_qr` varchar(50) DEFAULT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `especie` enum('caninos','felinos','aves','ofidios','roedores''peses','tortugas') DEFAULT NULL,
  `raza` varchar(100) DEFAULT NULL,
  `edad_meses` int(11) DEFAULT NULL,
  `tamaño` enum('pequeño','mediano','grande') DEFAULT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `sexo` enum('macho','hembra') DEFAULT NULL,
  `fecha_rescate` date DEFAULT NULL,
  `lugar_rescate` varchar(200) DEFAULT NULL,
  `estado_salud` varchar(100) DEFAULT NULL,
  `temperamento` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('rescatado','tratamiento','adoptable','adoptado','en_proceso') DEFAULT 'rescatado',
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_animal`),
  UNIQUE KEY `codigo_qr` (`codigo_qr`),
  KEY `idx_animales_estado` (`estado`),
  KEY `idx_animales_especie` (`especie`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.animal_fotos
CREATE TABLE IF NOT EXISTS `animal_fotos` (
  `id_foto` int(11) NOT NULL AUTO_INCREMENT,
  `id_animal` int(11) DEFAULT NULL,
  `foto_url` varchar(255) DEFAULT NULL,
  `es_principal` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id_foto`),
  KEY `id_animal` (`id_animal`),
  CONSTRAINT `animal_fotos_ibfk_1` FOREIGN KEY (`id_animal`) REFERENCES `animales` (`id_animal`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.denuncias
CREATE TABLE IF NOT EXISTS `denuncias` (
  `id_denuncia` int(11) NOT NULL AUTO_INCREMENT,
  `id_reportante` varchar(50) DEFAULT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `urgencia` enum('baja','media','alta','emergencia') DEFAULT NULL,
  `estado` enum('pendiente','asignada','en_camino','resuelta') DEFAULT NULL,
  `fecha_reporte` timestamp NULL DEFAULT current_timestamp(),
  `fecha_resolucion` date DEFAULT NULL,
  `id_voluntario_asignado` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_denuncia`),
  KEY `idx_denuncias_estado` (`estado`),
  KEY `idx_denuncias_urgencia` (`urgencia`),
  KEY `denuncias_ibfk_3` (`id_reportante`),
  KEY `denuncias_ibfk_4` (`id_voluntario_asignado`),
  CONSTRAINT `denuncias_ibfk_2` FOREIGN KEY (`id_voluntario_asignado`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `denuncias_ibfk_3` FOREIGN KEY (`id_reportante`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE,
  CONSTRAINT `denuncias_ibfk_4` FOREIGN KEY (`id_voluntario_asignado`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.donaciones
CREATE TABLE IF NOT EXISTS `donaciones` (
  `id_donacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_donante` varchar(50) DEFAULT NULL,
  `tipo` enum('efectivo','especie','servicio') DEFAULT NULL,
  `monto` decimal(10,2) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_donacion` date DEFAULT NULL,
  `comprobante_url` varchar(255) DEFAULT NULL,
  `estado` enum('recibida','verificada','aplicada') DEFAULT NULL,
  PRIMARY KEY (`id_donacion`),
  KEY `donaciones_ibfk_1` (`id_donante`),
  CONSTRAINT `donaciones_ibfk_1` FOREIGN KEY (`id_donante`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.historial_medico
CREATE TABLE IF NOT EXISTS `historial_medico` (
  `id_consulta` int(11) NOT NULL AUTO_INCREMENT,
  `id_animal` int(11) DEFAULT NULL,
  `fecha_consulta` date DEFAULT NULL,
  `veterinario` varchar(100) DEFAULT NULL,
  `diagnostico` text DEFAULT NULL,
  `tratamiento` text DEFAULT NULL,
  `medicamentos` text DEFAULT NULL,
  `proximo_control` date DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  PRIMARY KEY (`id_consulta`),
  KEY `id_animal` (`id_animal`),
  CONSTRAINT `historial_medico_ibfk_1` FOREIGN KEY (`id_animal`) REFERENCES `animales` (`id_animal`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.inventario
CREATE TABLE IF NOT EXISTS `inventario` (
  `id_item` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('medicamento','alimento','insumo') DEFAULT NULL,
  `nombre` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `cantidad_actual` int(11) DEFAULT NULL,
  `cantidad_minima` int(11) DEFAULT NULL,
  `unidad` varchar(50) DEFAULT NULL,
  `proveedor` varchar(200) DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `ubicacion` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.jornadas
CREATE TABLE IF NOT EXISTS `jornadas` (
  `id_jornada` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('esterilizacion','vacunacion','desparasitacion','consulta') DEFAULT NULL,
  `titulo` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `capacidad_maxima` int(11) DEFAULT NULL,
  `veterinarios_asignados` text DEFAULT NULL,
  `estado` enum('programada','en_curso','completada','cancelada') DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_jornada`),
  KEY `idx_jornadas_fecha` (`fecha`),
  KEY `idx_jornadas_estado` (`estado`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.jornada_inscripciones
CREATE TABLE IF NOT EXISTS `jornada_inscripciones` (
  `id_inscripcion` int(11) NOT NULL AUTO_INCREMENT,
  `id_jornada` int(11) DEFAULT NULL,
  `id_usuario` varchar(50) DEFAULT NULL,
  `id_animal` int(11) DEFAULT NULL,
  `tipo_animal` enum('propio','callejero') DEFAULT NULL,
  `nombre_animal` varchar(100) DEFAULT NULL,
  `especie` enum('perro','gato') DEFAULT NULL,
  `raza` varchar(100) DEFAULT NULL,
  `edad_meses` int(11) DEFAULT NULL,
  `sexo` enum('macho','hembra') DEFAULT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `hora_cita` time DEFAULT NULL,
  `asistio` tinyint(1) DEFAULT 0,
  `procedimiento_realizado` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('pendiente','confirmada','completada','cancelada') DEFAULT NULL,
  `fecha_inscripcion` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_inscripcion`),
  KEY `id_jornada` (`id_jornada`),
  KEY `id_animal` (`id_animal`),
  KEY `jornada_inscripciones_ibfk_4` (`id_usuario`),
  CONSTRAINT `jornada_inscripciones_ibfk_1` FOREIGN KEY (`id_jornada`) REFERENCES `jornadas` (`id_jornada`) ON DELETE CASCADE,
  CONSTRAINT `jornada_inscripciones_ibfk_3` FOREIGN KEY (`id_animal`) REFERENCES `animales` (`id_animal`) ON DELETE SET NULL,
  CONSTRAINT `jornada_inscripciones_ibfk_4` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.jornada_inventario
CREATE TABLE IF NOT EXISTS `jornada_inventario` (
  `id_registro` int(11) NOT NULL AUTO_INCREMENT,
  `id_jornada` int(11) DEFAULT NULL,
  `id_item_inventario` int(11) DEFAULT NULL,
  `cantidad_utilizada` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  PRIMARY KEY (`id_registro`),
  KEY `id_jornada` (`id_jornada`),
  KEY `id_item_inventario` (`id_item_inventario`),
  CONSTRAINT `jornada_inventario_ibfk_1` FOREIGN KEY (`id_jornada`) REFERENCES `jornadas` (`id_jornada`) ON DELETE CASCADE,
  CONSTRAINT `jornada_inventario_ibfk_2` FOREIGN KEY (`id_item_inventario`) REFERENCES `inventario` (`id_item`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.jornada_procedimientos
CREATE TABLE IF NOT EXISTS `jornada_procedimientos` (
  `id_procedimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_inscripcion` int(11) DEFAULT NULL,
  `tipo_procedimiento` enum('esterilizacion','vacuna','desparasitacion','consulta') DEFAULT NULL,
  `detalles` text DEFAULT NULL,
  `veterinario_responsable` varchar(100) DEFAULT NULL,
  `medicamentos_utilizados` text DEFAULT NULL,
  `observaciones_postoperatorias` text DEFAULT NULL,
  `recomendaciones` text DEFAULT NULL,
  `fecha_procedimiento` datetime DEFAULT NULL,
  PRIMARY KEY (`id_procedimiento`),
  KEY `id_inscripcion` (`id_inscripcion`),
  CONSTRAINT `jornada_procedimientos_ibfk_1` FOREIGN KEY (`id_inscripcion`) REFERENCES `jornada_inscripciones` (`id_inscripcion`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.seguimiento_adopcion
CREATE TABLE IF NOT EXISTS `seguimiento_adopcion` (
  `id_seguimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_adopcion` int(11) DEFAULT NULL,
  `tipo` enum('1_mes','3_meses','6_meses','1_año') DEFAULT NULL,
  `fecha_seguimiento` date DEFAULT NULL,
  `estado_animal` varchar(100) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `fotos` text DEFAULT NULL,
  `completado` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id_seguimiento`),
  KEY `id_adopcion` (`id_adopcion`),
  CONSTRAINT `seguimiento_adopcion_ibfk_1` FOREIGN KEY (`id_adopcion`) REFERENCES `adopciones` (`id_adopcion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id_usuario` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `pregunta_seguridad` varchar(255) DEFAULT NULL,
  `respuesta_seguridad` varchar(255) DEFAULT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `apellido` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `tipo_documento` varchar(20) DEFAULT NULL,
  `rol` enum('admin','publico') DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_usuarios_rol` (`rol`),
  KEY `idx_usuarios_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.vacunas
CREATE TABLE IF NOT EXISTS `vacunas` (
  `id_vacuna` int(11) NOT NULL AUTO_INCREMENT,
  `id_animal` int(11) DEFAULT NULL,
  `tipo_vacuna` varchar(100) DEFAULT NULL,
  `fecha_aplicacion` date DEFAULT NULL,
  `proxima_dosis` date DEFAULT NULL,
  `aplicada_por` varchar(100) DEFAULT NULL,
  `lote` varchar(50) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  PRIMARY KEY (`id_vacuna`),
  KEY `id_animal` (`id_animal`),
  CONSTRAINT `vacunas_ibfk_1` FOREIGN KEY (`id_animal`) REFERENCES `animales` (`id_animal`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

-- Volcando estructura para tabla mision.voluntarios
CREATE TABLE IF NOT EXISTS `voluntarios` (
  `id_voluntario` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` varchar(50) DEFAULT NULL,
  `habilidades` text DEFAULT NULL,
  `disponibilidad` text DEFAULT NULL,
  `horas_voluntariado` int(11) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` date DEFAULT NULL,
  PRIMARY KEY (`id_voluntario`),
  KEY `idx_voluntarios_activo` (`activo`),
  KEY `voluntarios_ibfk_1` (`id_usuario`),
  CONSTRAINT `voluntarios_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- La exportación de datos fue deseleccionada.

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
