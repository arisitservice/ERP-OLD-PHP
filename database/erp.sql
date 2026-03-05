-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 09-07-2025 a las 23:24:30
-- Versión del servidor: 8.4.2
-- Versión de PHP: 8.3.23

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `erp_vica`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cat_tiempo_retencion`
--

CREATE TABLE `cat_tiempo_retencion` (
  `id` tinyint UNSIGNED NOT NULL,
  `descripcion` char(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `valor` tinyint UNSIGNED NOT NULL,
  `estatus` tinyint UNSIGNED NOT NULL,
  `created_by` smallint UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_by` smallint UNSIGNED DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

--
-- Volcado de datos para la tabla `cat_tiempo_retencion`
--

INSERT INTO `cat_tiempo_retencion` (`id`, `descripcion`, `valor`, `estatus`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES
(1, '1 año', 1, 1, 0, '2024-06-04 02:46:53', NULL, NULL),
(2, '2 años', 2, 1, 0, '2024-06-04 02:46:53', NULL, NULL),
(3, '3 años', 3, 1, 0, '2024-06-04 02:46:53', NULL, NULL),
(4, '4 años', 4, 1, 0, '2024-06-04 02:46:53', NULL, NULL),
(5, '5 años', 5, 1, 0, '2024-06-04 02:46:53', NULL, NULL),
(6, '10 años', 10, 1, 0, '2024-06-04 02:46:53', NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `docs_controlado`
--

CREATE TABLE `docs_controlado` (
  `id` int UNSIGNED NOT NULL,
  `id_folder` tinyint UNSIGNED NOT NULL,
  `id_doc` int UNSIGNED DEFAULT NULL,
  `version` smallint UNSIGNED NOT NULL,
  `nombre` char(100) COLLATE utf8mb4_spanish_ci NOT NULL,
  `codigo` char(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci NOT NULL,
  `id_almacen` tinyint UNSIGNED NOT NULL,
  `id_archive` int UNSIGNED DEFAULT NULL,
  `estatus_revision` tinyint UNSIGNED DEFAULT NULL,
  `revisores` json NOT NULL,
  `estatus_aprobacion` tinyint UNSIGNED DEFAULT NULL,
  `aprobadores` json NOT NULL,
  `vencimiento` date DEFAULT NULL,
  `tiempo_retencion` tinyint UNSIGNED NOT NULL,
  `descargable` tinyint UNSIGNED DEFAULT NULL,
  `estatus` tinyint UNSIGNED NOT NULL,
  `created_by` smallint UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_by` smallint UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci COMMENT='Registro de documentación controlada';

--
-- Volcado de datos para la tabla `docs_controlado`
--

INSERT INTO `docs_controlado` (`id`, `id_folder`, `id_doc`, `version`, `nombre`, `codigo`, `id_almacen`, `id_archive`, `estatus_revision`, `revisores`, `estatus_aprobacion`, `aprobadores`, `vencimiento`, `tiempo_retencion`, `descargable`, `estatus`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES
(1, 1, NULL, 0, 'Documento Prueba', 'COD-01', 1, NULL, 2, '{\"6\": {\"fecha\": \"\", \"estatus\": 2}, \"36\": {\"fecha\": \"\", \"estatus\": 2}}', 1, '{\"6\": {\"fecha\": \"\", \"estatus\": 2}, \"36\": {\"fecha\": \"\", \"estatus\": 2}}', '2026-07-09', 1, 0, 1, 9, '2025-07-09 15:21:41', NULL, '2025-07-09 21:21:41');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `cat_tiempo_retencion`
--
ALTER TABLE `cat_tiempo_retencion`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `docs_controlado`
--
ALTER TABLE `docs_controlado`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `cat_tiempo_retencion`
--
ALTER TABLE `cat_tiempo_retencion`
  MODIFY `id` tinyint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `docs_controlado`
--
ALTER TABLE `docs_controlado`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
