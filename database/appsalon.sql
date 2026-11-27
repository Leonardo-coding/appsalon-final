-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 27-11-2026 a las 17:09:22
-- Versión del servidor: 10.11.16-MariaDB
-- Versión de PHP: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `appsalon`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citas`
--

CREATE TABLE `citas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `usuarioId` bigint(20) UNSIGNED NOT NULL,
  `total` decimal(8,2) NOT NULL DEFAULT 0.00,
  `duracion` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `estado` enum('pendiente','confirmada','completada','cancelada') NOT NULL DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `citas`
--

INSERT INTO `citas` (`id`, `fecha`, `hora`, `usuarioId`, `total`, `duracion`, `estado`) VALUES
(1, '2026-11-07', '10:00:00', 3, 55.00, 85, 'completada'),
(2, '2026-11-12', '15:00:00', 4, 30.00, 45, 'completada'),
(3, '2026-11-16', '11:00:00', 5, 120.00, 180, 'completada'),
(4, '2026-11-19', '09:30:00', 6, 10.00, 20, 'completada'),
(5, '2026-11-23', '16:00:00', 2, 60.00, 90, 'cancelada'),
(6, '2026-11-23', '10:00:00', 3, 55.00, 60, 'completada'),
(7, '2026-11-27', '10:00:00', 5, 40.00, 65, 'confirmada'),
(8, '2026-11-27', '15:00:00', 4, 25.00, 40, 'pendiente'),
(9, '2026-11-28', '09:30:00', 2, 55.00, 85, 'pendiente'),
(10, '2026-11-30', '14:00:00', 3, 60.00, 60, 'confirmada'),
(11, '2026-12-02', '11:00:00', 6, 40.00, 60, 'pendiente');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `citasservicios`
--

CREATE TABLE `citasservicios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `citaId` bigint(20) UNSIGNED NOT NULL,
  `servicioId` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `citasservicios`
--

INSERT INTO `citasservicios` (`id`, `citaId`, `servicioId`) VALUES
(1, 1, 1),
(2, 1, 3),
(3, 2, 1),
(4, 3, 2),
(5, 3, 5),
(6, 4, 7),
(7, 5, 3),
(8, 5, 4),
(9, 6, 6),
(10, 7, 1),
(11, 7, 7),
(12, 8, 3),
(13, 9, 1),
(14, 9, 3),
(15, 10, 8),
(16, 11, 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `horarios`
--

CREATE TABLE `horarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `dia_semana` tinyint(3) UNSIGNED NOT NULL,
  `abre` time NOT NULL,
  `cierra` time NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `horarios`
--

INSERT INTO `horarios` (`id`, `dia_semana`, `abre`, `cierra`, `activo`) VALUES
(1, 0, '09:00:00', '13:00:00', 0),
(2, 1, '09:00:00', '18:00:00', 1),
(3, 2, '09:00:00', '18:00:00', 1),
(4, 3, '09:00:00', '18:00:00', 1),
(5, 4, '09:00:00', '18:00:00', 1),
(6, 5, '09:00:00', '18:00:00', 1),
(7, 6, '09:00:00', '18:00:00', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_10_30_000453_create_usuarios_table', 1),
(2, '2026_10_30_000459_create_servicios_table', 1),
(3, '2026_10_30_000505_create_citas_table', 1),
(4, '2026_10_30_000511_create_citas_servicios_table', 1),
(5, '2026_11_25_054122_add_campos_to_servicios_table', 1),
(6, '2026_11_25_054130_add_campos_to_citas_table', 1),
(7, '2026_11_25_054135_add_activo_to_usuarios_table', 1),
(8, '2026_11_25_054139_create_horarios_table', 1),
(9, '2026_11_27_024959_create_personal_access_tokens_table', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios`
--

CREATE TABLE `servicios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(60) NOT NULL,
  `precio` decimal(8,2) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `duracion` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `servicios`
--

INSERT INTO `servicios` (`id`, `nombre`, `precio`, `descripcion`, `duracion`, `activo`) VALUES
(1, 'Corte de cabello', 30.00, 'Corte y peinado básico', 45, 1),
(2, 'Tinte de cabello', 80.00, 'Coloración completa con productos profesionales', 120, 1),
(3, 'Manicure', 25.00, 'Limpieza, limado y esmaltado de uñas de las manos', 40, 1),
(4, 'Pedicure', 35.00, 'Limpieza, limado y esmaltado de uñas de los pies', 50, 1),
(5, 'Peinado', 40.00, 'Peinado para eventos', 60, 1),
(6, 'Tratamiento capilar', 55.00, 'Hidratación profunda del cabello', 60, 1),
(7, 'Cejas', 10.00, 'Diseño y perfilado de cejas', 20, 1),
(8, 'Maquillaje', 60.00, 'Maquillaje profesional para eventos', 60, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nombre` varchar(60) NOT NULL,
  `apellido` varchar(60) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `admin` tinyint(1) NOT NULL DEFAULT 0,
  `confirmado` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `token` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `apellido`, `email`, `password`, `telefono`, `admin`, `confirmado`, `activo`, `token`) VALUES
(1, 'Admin', 'AppSalon', 'admin@appsalon.com', '$2y$12$KydCxLuLsVvgjomlUw9ToOaqMjcQBKcZ7kGltxDldv/tECM5dwuom', '3000000001', 1, 1, 1, NULL),
(2, 'Cliente', 'Prueba', 'cliente@appsalon.com', '$2y$12$0BofG5HUYpm4PumpbAxN3.XCkrBAfwZo0IqsDH9l15WM8Fj7ht4B6', '3000000002', 0, 1, 1, NULL),
(3, 'Laura', 'Gómez', 'laura.gomez@example.com', '$2y$12$1g6BFcR7bu83iXCWT8lVLuRDIeY96UD0rf/fzao.ofuQGa4GLHBRe', '3101234567', 0, 1, 1, NULL),
(4, 'Carlos', 'Pérez', 'carlos.perez@example.com', '$2y$12$rxw5/WJkJvBBJ4BJB/lRDeYTNpA0ZnkplJpiN3T3ZolSC/tSAkxXS', '3157654321', 0, 1, 1, NULL),
(5, 'Marta', 'Rodríguez', 'marta.rodriguez@example.com', '$2y$12$DK2ycpNGsngVcY8EPGMqQOpPM3YKXetP1VnxiR23hpqcSJB326Iuq', '3209876543', 0, 1, 1, NULL),
(6, 'Andrés', 'Torres', 'andres.torres@example.com', '$2y$12$W1//TrCOnAgcnDrxjCaWWOqT/DQGBZN5MO85x4gqp/mq3qq/blBmO', '3012345678', 0, 1, 1, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `citas`
--
ALTER TABLE `citas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `citas_usuarioid_foreign` (`usuarioId`);

--
-- Indices de la tabla `citasservicios`
--
ALTER TABLE `citasservicios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `citasservicios_citaid_foreign` (`citaId`),
  ADD KEY `citasservicios_servicioid_foreign` (`servicioId`);

--
-- Indices de la tabla `horarios`
--
ALTER TABLE `horarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `horarios_dia_semana_unique` (`dia_semana`);

--
-- Indices de la tabla `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indices de la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuarios_email_unique` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `citas`
--
ALTER TABLE `citas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `citasservicios`
--
ALTER TABLE `citasservicios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT de la tabla `horarios`
--
ALTER TABLE `horarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `citas`
--
ALTER TABLE `citas`
  ADD CONSTRAINT `citas_usuarioid_foreign` FOREIGN KEY (`usuarioId`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `citasservicios`
--
ALTER TABLE `citasservicios`
  ADD CONSTRAINT `citasservicios_citaid_foreign` FOREIGN KEY (`citaId`) REFERENCES `citas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `citasservicios_servicioid_foreign` FOREIGN KEY (`servicioId`) REFERENCES `servicios` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
