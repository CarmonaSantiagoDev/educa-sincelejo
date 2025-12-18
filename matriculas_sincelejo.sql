-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 11-07-2025 a las 19:43:46
-- Versión del servidor: 9.1.0
-- Versión de PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `matriculas_sincelejo`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calificaciones`
--

DROP TABLE IF EXISTS `calificaciones`;
CREATE TABLE IF NOT EXISTS `calificaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `colegio_id` int NOT NULL,
  `nombre_usuario` varchar(100) NOT NULL,
  `calificacion` int NOT NULL,
  `comentario` text,
  `fecha_calificacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`)
) ;

--
-- Volcado de datos para la tabla `calificaciones`
--

INSERT INTO `calificaciones` (`id`, `colegio_id`, `nombre_usuario`, `calificacion`, `comentario`, `fecha_calificacion`) VALUES
(1, 1, 'María González', 3, 'Excelente institución, muy recomendada', '2025-07-09 22:01:38'),
(2, 1, 'Juan Pérez', 4, 'Instalaciones adecuadas y personal amable', '2025-07-09 22:01:38'),
(3, 1, 'Ana Rodríguez', 4, 'Muy satisfecho con la educación de mi hijo', '2025-07-09 22:01:38'),
(4, 1, 'Ana Rodríguez', 4, 'Recomiendo esta institución', '2025-07-09 22:01:38'),
(5, 2, 'Carlos López', 4, 'Instalaciones adecuadas y personal amable', '2025-07-09 22:01:38'),
(6, 2, 'Juan Pérez', 5, 'Buen nivel académico y buenos profesores', '2025-07-09 22:01:38'),
(7, 2, 'Laura Martínez', 3, 'Recomiendo esta institución', '2025-07-09 22:01:38'),
(8, 2, 'María González', 4, 'Buen nivel académico y buenos profesores', '2025-07-09 22:01:38'),
(9, 2, 'Laura Martínez', 5, 'Muy satisfecho con la educación de mi hijo', '2025-07-09 22:01:38'),
(10, 2, 'Laura Martínez', 4, 'Buen nivel académico y buenos profesores', '2025-07-09 22:01:38'),
(11, 2, 'Juan Pérez', 4, 'Instalaciones adecuadas y personal amable', '2025-07-09 22:01:38'),
(12, 3, 'Ana Rodríguez', 5, 'Recomiendo esta institución', '2025-07-09 22:01:38'),
(13, 3, 'Laura Martínez', 3, 'Muy satisfecho con la educación de mi hijo', '2025-07-09 22:01:38'),
(14, 3, 'María González', 3, 'Excelente institución, muy recomendada', '2025-07-09 22:01:38'),
(15, 4, 'Carlos López', 3, 'Buen nivel académico y buenos profesores', '2025-07-09 22:01:38'),
(16, 4, 'María González', 4, 'Excelente institución, muy recomendada', '2025-07-09 22:01:38'),
(17, 4, 'María González', 5, 'Muy satisfecho con la educación de mi hijo', '2025-07-09 22:01:38'),
(18, 4, 'Ana Rodríguez', 4, 'Excelente institución, muy recomendada', '2025-07-09 22:01:38'),
(19, 5, 'Ana Rodríguez', 5, 'Recomiendo esta institución', '2025-07-09 22:01:38'),
(20, 5, 'Laura Martínez', 3, 'Excelente institución, muy recomendada', '2025-07-09 22:01:38'),
(21, 5, 'Ana Rodríguez', 5, 'Excelente institución, muy recomendada', '2025-07-09 22:01:38'),
(22, 5, 'Laura Martínez', 3, 'Recomiendo esta institución', '2025-07-09 22:01:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `colegios`
--

DROP TABLE IF EXISTS `colegios`;
CREATE TABLE IF NOT EXISTS `colegios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) NOT NULL,
  `tipo` enum('publico','privado') NOT NULL,
  `direccion` text NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `zona` varchar(50) DEFAULT NULL,
  `jornada` enum('mañana','tarde','completa') NOT NULL,
  `calendario` enum('A','B') NOT NULL,
  `niveles_educativos` json DEFAULT NULL,
  `descripcion` text,
  `imagen` varchar(255) DEFAULT NULL,
  `destacado` tinyint(1) DEFAULT '0',
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `colegios`
--

INSERT INTO `colegios` (`id`, `nombre`, `tipo`, `direccion`, `telefono`, `email`, `zona`, `jornada`, `calendario`, `niveles_educativos`, `descripcion`, `imagen`, `destacado`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'Institución Educativa Normal Superior de Sincelejo', 'publico', 'Calle 15 # 23-45, Centro', '(605) 123-4567', 'contacto@normal.edu.co', 'centro', 'completa', 'A', '[\"preescolar\", \"primaria\", \"secundaria\", \"media\"]', 'Institución pública con más de 50 años de experiencia educativa', NULL, 1, 1, '2025-07-09 22:01:37', '2025-07-09 22:01:37'),
(2, 'Colegio San José de Sincelejo', 'privado', 'Carrera 25 # 12-34, Norte', '(605) 234-5678', 'info@sanjose.edu.co', 'norte', 'mañana', 'B', '[\"preescolar\", \"primaria\", \"secundaria\"]', 'Colegio privado con enfoque en valores cristianos', NULL, 1, 1, '2025-07-09 22:01:37', '2025-07-09 22:01:37'),
(4, 'Colegio Bilingüe San Martín', 'publico', 'Carrera 40 # 67-89, Este', '(605) 456-7890', 'info@sanmartin.edu.co', 'rural', 'tarde', 'A', '[\"preescolar\", \"primaria\", \"secundaria\", \"media\"]', 'Colegio bilingüe con programa internacional', NULL, 0, 1, '2025-07-09 22:01:37', '2025-07-11 18:58:16'),
(5, 'Institución Educativa San Francisco', 'publico', 'Calle 50 # 89-12, Oeste', '(605) 567-8901', 'contacto@sanfrancisco.edu.co', 'oeste', 'mañana', 'A', '[\"preescolar\", \"primaria\", \"secundaria\"]', 'Institución pública con enfoque en ciencias', NULL, 1, 1, '2025-07-09 22:01:37', '2025-07-09 22:01:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cupos`
--

DROP TABLE IF EXISTS `cupos`;
CREATE TABLE IF NOT EXISTS `cupos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `colegio_id` int NOT NULL,
  `grado` varchar(20) NOT NULL,
  `cupos_disponibles` int DEFAULT '0',
  `cupos_ocupados` int DEFAULT '0',
  `cupos_total` int DEFAULT '0',
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`)
) ENGINE=MyISAM AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcado de datos para la tabla `cupos`
-- (ejemplo con grados específicos)
INSERT INTO `cupos` (`id`, `colegio_id`, `grado`, `cupos_disponibles`, `cupos_ocupados`, `cupos_total`, `fecha_actualizacion`) VALUES
(1, 1, 'Transición', 10, 5, 15, '2025-07-09 22:01:38'),
(2, 1, '2', 7, 26, 33, '2025-07-09 22:01:38'),
(3, 1, '3', 17, 9, 26, '2025-07-09 22:01:38'),
(4, 1, '4', 29, 8, 37, '2025-07-09 22:01:38'),
(5, 2, 'Transición', 32, 6, 38, '2025-07-09 22:01:38'),
(6, 2, '2', 20, 8, 28, '2025-07-09 22:01:38'),
(7, 2, '3', 22, 16, 38, '2025-07-09 22:01:38'),
(8, 2, '4', 20, 7, 27, '2025-07-09 22:01:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `opiniones`
--

DROP TABLE IF EXISTS `opiniones`;
CREATE TABLE IF NOT EXISTS `opiniones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `colegio_id` int NOT NULL,
  `usuario_id` int DEFAULT NULL,
  `calificacion` int NOT NULL,
  `comentario` text,
  `fecha` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `preinscripciones`
--

DROP TABLE IF EXISTS `preinscripciones`;
CREATE TABLE IF NOT EXISTS `preinscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre_estudiante` varchar(200) NOT NULL,
  `documento_estudiante` varchar(20) NOT NULL,
  `colegio_id` int NOT NULL,
  `grado` varchar(20) NOT NULL,
  `nombre_acudiente` varchar(200) NOT NULL,
  `telefono_acudiente` varchar(20) NOT NULL,
  `email_acudiente` varchar(100) NOT NULL,
  `direccion` text NOT NULL,
  `documentos` json DEFAULT NULL,
  `observaciones` text,
  `estado` enum('pendiente','aprobada','rechazada') DEFAULT 'pendiente',
  `fecha_solicitud` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_revision` timestamp NULL DEFAULT NULL,
  `admin_revisor_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `colegio_id` (`colegio_id`),
  KEY `admin_revisor_id` (`admin_revisor_id`)
) ENGINE=MyISAM AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Volcado de datos para la tabla `preinscripciones`
-- (ejemplo con grados específicos)
INSERT INTO `preinscripciones` (`id`, `nombre_estudiante`, `documento_estudiante`, `colegio_id`, `grado`, `nombre_acudiente`, `telefono_acudiente`, `email_acudiente`, `direccion`, `documentos`, `observaciones`, `estado`, `fecha_solicitud`, `fecha_revision`, `admin_revisor_id`) VALUES
(2, 'Andrés Silva', '45678901', 3, '2', 'Carlos García', '3001234567', 'carlos@email.com', 'Calle 100 # 48-46, Sincelejo', NULL, 'Preinscripción de ejemplo', 'rechazada', '2025-07-09 22:01:38', '2025-07-10 20:28:46', NULL),
(3, 'Andrés Silva', '45678901', 1, '4', 'Carlos García', '3001234567', 'carlos@email.com', 'Calle 32 # 86-9, Sincelejo', NULL, 'Preinscripción de ejemplo', 'aprobada', '2025-07-09 22:01:38', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `rol` enum('admin_colegio','admin_secretaria','visitante') NOT NULL,
  `colegio_id` int DEFAULT NULL,
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `username`, `password`, `email`, `nombre`, `rol`, `colegio_id`, `activo`, `created_at`, `updated_at`) VALUES
(1, 'admin_secretaria', '$2y$10$CFTLj8TZH1kfOeXblFzhOOoNCxh6mjX.8BFS0sKyVS6F85OkYCj5W', 'admin@sincelejo.edu.co', 'Administrador Secretaría', 'admin_secretaria', NULL, 1, '2025-07-09 22:01:37', '2025-07-09 22:01:37'),
(2, 'colegio_biling_ue_san_mart_in', '$2y$10$CFTLj8TZH1kfOeXblFzhOOoNCxh6mjX.8BFS0sKyVS6F85OkYCj5W', 'admin@colegio1.edu.co', 'Administrador Colegio 1', 'admin_colegio', 4, 1, '2025-07-09 22:01:37', '2025-07-11 19:25:47'),
(3, 'admin_colegio2', '$2y$10$CFTLj8TZH1kfOeXblFzhOOoNCxh6mjX.8BFS0sKyVS6F85OkYCj5W', 'admin@colegio2.edu.co', 'Administrador Colegio 2', 'admin_colegio', 2, 1, '2025-07-09 22:01:37', '2025-07-11 18:18:43');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
