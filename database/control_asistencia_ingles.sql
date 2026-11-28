-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20260404.342135b31b
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Oct 19, 2026 at 04:30 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `control_asistencia_ingles`
--

-- --------------------------------------------------------

--
-- Table structure for table `alumnos`
--

CREATE TABLE `alumnos` (
  `matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semestre_actual` tinyint UNSIGNED NOT NULL,
  `grupo_academico` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_carrera` int UNSIGNED NOT NULL,
  `sede_modalidad` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imagen_alumno` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `asignaciones_alumno`
--

CREATE TABLE `asignaciones_alumno` (
  `id_asignacion_alumno` int UNSIGNED NOT NULL,
  `matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo` int UNSIGNED NOT NULL,
  `id_periodo` int UNSIGNED NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date DEFAULT NULL,
  `asignacion_activa` tinyint GENERATED ALWAYS AS ((case when (`fecha_fin` is null) then 1 else NULL end)) STORED
) ;

-- --------------------------------------------------------

--
-- Table structure for table `asignaciones_docente`
--

CREATE TABLE `asignaciones_docente` (
  `id_asignacion_docente` int UNSIGNED NOT NULL,
  `numero_docente` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo` int UNSIGNED NOT NULL,
  `id_periodo` int UNSIGNED NOT NULL,
  `estado` enum('Activa','Inactiva') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activa',
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `asistencias`
--

CREATE TABLE `asistencias` (
  `id_asistencia` int UNSIGNED NOT NULL,
  `id_sesion` int UNSIGNED NOT NULL,
  `matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_asistencia` enum('Asistencia','Retardo','Falta','Permiso') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_hora_escaneo` datetime DEFAULT NULL,
  `metodo_registro` enum('QR','Manual','Sistema') COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_docente_registro` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `carreras`
--

CREATE TABLE `carreras` (
  `id_carrera` int UNSIGNED NOT NULL,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `grupos`
--

CREATE TABLE `grupos` (
  `id_grupo` int UNSIGNED NOT NULL,
  `id_nivel` int UNSIGNED NOT NULL,
  `nombre_grupo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `grupos`
--

INSERT INTO `grupos` (`id_grupo`, `id_nivel`, `nombre_grupo`, `estado`) VALUES
(1, 1, 'Grupo A-R', 'Activo'),
(2, 2, 'Grupo A', 'Activo');

-- --------------------------------------------------------

--
-- Table structure for table `niveles`
--

CREATE TABLE `niveles` (
  `id_nivel` int UNSIGNED NOT NULL,
  `nombre_level` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `niveles`
--

INSERT INTO `niveles` (`id_nivel`, `nombre_level`, `estado`) VALUES
(1, 'A1-1', 'Activo'),
(2, 'A1-2', 'Activo'),
(3, 'A1-3', 'Activo'),
(4, 'A1-4', 'Activo'),
(5, 'A1-5', 'Activo'),
(6, 'B1-1', 'Activo'),
(7, 'B1-2', 'Activo'),
(8, 'B1-3', 'Activo'),
(9, 'B1-4', 'Activo'),
(10, 'B1-5', 'Activo');

-- --------------------------------------------------------

--
-- Table structure for table `periodos_escolares`
--

CREATE TABLE `periodos_escolares` (
  `id_periodo` int UNSIGNED NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('Activo','Cerrado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_rol` int UNSIGNED NOT NULL,
  `nombre` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre`) VALUES
(1, 'Coordinador'),
(2, 'Docente');

-- --------------------------------------------------------

--
-- Table structure for table `sesiones_asistencia`
--

CREATE TABLE `sesiones_asistencia` (
  `id_sesion` int UNSIGNED NOT NULL,
  `id_asignacion_docente` int UNSIGNED NOT NULL,
  `fecha_hora_inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_hora_fin` datetime DEFAULT NULL,
  `estado` enum('Iniciada','Finalizada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Iniciada'
) ;

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `numero_identificador` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_rol` int UNSIGNED NOT NULL,
  `nombre` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_institucional` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena_visible` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`numero_identificador`, `id_rol`, `nombre`, `apellido_paterno`, `apellido_materno`, `telefono`, `correo_institucional`, `contrasena_hash`, `estado`, `fecha_registro`) VALUES
('DEV-COORD-001', 1, 'Coordinador', 'Desarrollo', 'Local', NULL, 'coordinador.dev@itsjc.edu.mx', '$2y$10$jJgmpmfkM0mBoA.E0WYK0.ukltjHlYYlP3z/9tLUgvLs.vfR4kufC', 'Activo', '2026-10-13 19:04:21'),
('M04042', 2, 'MATIAS', 'ROBLES', 'JULIAN', '9721134634', 'matia@itsjc.edu.mx', '$2y$10$/Bw2N2pCaf80QRREuDd0EOLKp6DuVGfmUYlG8GkFhCAvKqkVj7aKW', 'Activo', '2026-10-13 22:08:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alumnos`
--
ALTER TABLE `alumnos`
  ADD PRIMARY KEY (`matricula`),
  ADD KEY `fk_alumnos_carrera` (`id_carrera`);

--
-- Indexes for table `asignaciones_alumno`
--
ALTER TABLE `asignaciones_alumno`
  ADD PRIMARY KEY (`id_asignacion_alumno`),
  ADD UNIQUE KEY `uq_alumno_asignacion_activa` (`matricula`,`asignacion_activa`),
  ADD KEY `fk_asig_alumno_periodo` (`id_periodo`),
  ADD KEY `idx_asig_alumno_activa` (`matricula`,`fecha_fin`),
  ADD KEY `idx_asig_alumno_grupo_periodo` (`id_grupo`,`id_periodo`);

--
-- Indexes for table `asignaciones_docente`
--
ALTER TABLE `asignaciones_docente`
  ADD PRIMARY KEY (`id_asignacion_docente`),
  ADD KEY `fk_asig_docente_periodo` (`id_periodo`),
  ADD KEY `idx_asig_docente_usuario` (`numero_docente`),
  ADD KEY `idx_asig_docente_grupo_periodo` (`id_grupo`,`id_periodo`,`estado`);

--
-- Indexes for table `asistencias`
--
ALTER TABLE `asistencias`
  ADD PRIMARY KEY (`id_asistencia`),
  ADD UNIQUE KEY `uq_asistencia_sesion_alumno` (`id_sesion`,`matricula`),
  ADD KEY `fk_asistencia_usuario` (`numero_docente_registro`),
  ADD KEY `idx_asistencia_estado` (`estado_asistencia`),
  ADD KEY `idx_asistencia_matricula` (`matricula`),
  ADD KEY `idx_asistencia_fecha_escaneo` (`fecha_hora_escaneo`);

--
-- Indexes for table `carreras`
--
ALTER TABLE `carreras`
  ADD PRIMARY KEY (`id_carrera`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indexes for table `grupos`
--
ALTER TABLE `grupos`
  ADD PRIMARY KEY (`id_grupo`),
  ADD UNIQUE KEY `uq_grupo_nivel_nombre` (`id_nivel`,`nombre_grupo`);

--
-- Indexes for table `niveles`
--
ALTER TABLE `niveles`
  ADD PRIMARY KEY (`id_nivel`),
  ADD UNIQUE KEY `codigo_nivel` (`nombre_level`);

--
-- Indexes for table `periodos_escolares`
--
ALTER TABLE `periodos_escolares`
  ADD PRIMARY KEY (`id_periodo`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indexes for table `sesiones_asistencia`
--
ALTER TABLE `sesiones_asistencia`
  ADD PRIMARY KEY (`id_sesion`),
  ADD KEY `idx_sesion_asignacion_fecha` (`id_asignacion_docente`,`fecha_hora_inicio`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`numero_identificador`),
  ADD UNIQUE KEY `correo_institucional` (`correo_institucional`),
  ADD KEY `fk_usuarios_rol` (`id_rol`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `asignaciones_alumno`
--
ALTER TABLE `asignaciones_alumno`
  MODIFY `id_asignacion_alumno` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `asignaciones_docente`
--
ALTER TABLE `asignaciones_docente`
  MODIFY `id_asignacion_docente` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `asistencias`
--
ALTER TABLE `asistencias`
  MODIFY `id_asistencia` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `carreras`
--
ALTER TABLE `carreras`
  MODIFY `id_carrera` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `grupos`
--
ALTER TABLE `grupos`
  MODIFY `id_grupo` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `niveles`
--
ALTER TABLE `niveles`
  MODIFY `id_nivel` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `periodos_escolares`
--
ALTER TABLE `periodos_escolares`
  MODIFY `id_periodo` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sesiones_asistencia`
--
ALTER TABLE `sesiones_asistencia`
  MODIFY `id_sesion` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alumnos`
--
ALTER TABLE `alumnos`
  ADD CONSTRAINT `fk_alumnos_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `asignaciones_alumno`
--
ALTER TABLE `asignaciones_alumno`
  ADD CONSTRAINT `fk_asig_alumno_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos` (`id_grupo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_alumno_matricula` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_alumno_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `asignaciones_docente`
--
ALTER TABLE `asignaciones_docente`
  ADD CONSTRAINT `fk_asig_docente_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos` (`id_grupo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_docente_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_docente_usuario` FOREIGN KEY (`numero_docente`) REFERENCES `usuarios` (`numero_identificador`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `fk_asistencia_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asistencia_sesion` FOREIGN KEY (`id_sesion`) REFERENCES `sesiones_asistencia` (`id_sesion`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asistencia_usuario` FOREIGN KEY (`numero_docente_registro`) REFERENCES `usuarios` (`numero_identificador`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `grupos`
--
ALTER TABLE `grupos`
  ADD CONSTRAINT `fk_grupos_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `sesiones_asistencia`
--
ALTER TABLE `sesiones_asistencia`
  ADD CONSTRAINT `fk_sesion_asignacion_docente` FOREIGN KEY (`id_asignacion_docente`) REFERENCES `asignaciones_docente` (`id_asignacion_docente`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
