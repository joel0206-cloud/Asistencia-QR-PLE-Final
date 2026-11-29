-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 29-11-2026 a las 23:30:09
-- Versión del servidor: 8.0.30
-- Versión de PHP: 8.2.35

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `control_asistencia_ingles`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `actividades`
--

CREATE TABLE `actividades` (
  `actividad_id` int UNSIGNED NOT NULL,
  `tema_id` int UNSIGNED NOT NULL,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `tipo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ponderacion` decimal(5,2) NOT NULL,
  `fecha_publicacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_limite` datetime NOT NULL,
  `permite_entrega_tardia` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `actividades`
--

INSERT INTO `actividades` (`actividad_id`, `tema_id`, `titulo`, `descripcion`, `tipo`, `ponderacion`, `fecha_publicacion`, `fecha_limite`, `permite_entrega_tardia`, `activo`) VALUES
(1, 1, 'Verbo To Be', 'Roleplay rápido de presentación en parejas (saludo formal vs. informal).', 'Tarea', 40.00, '2026-11-04 22:59:45', '2026-11-11 23:59:00', 0, 1),
(2, 1, 'The Spelling Bee Challenge (El desafío del deletreo)', 'Un concurso en el que los alumnos deben escuchar y deletrear palabras clave (como nombres propios, correos electrónicos o ciudades) en inglés para acumular puntos y afianzar el alfabeto.', 'Tarea', 20.00, '2026-11-04 23:04:27', '2026-11-18 23:59:00', 0, 1),
(3, 4, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 50.00, '2026-11-04 23:23:04', '2026-11-11 23:59:00', 0, 1),
(4, 4, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 20.00, '2026-11-04 23:24:06', '2026-11-11 23:59:00', 0, 1),
(5, 5, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 30.00, '2026-11-04 23:25:07', '2026-11-18 23:59:00', 0, 1),
(6, 5, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 35.00, '2026-11-04 23:25:52', '2026-11-18 23:59:00', 0, 1),
(7, 6, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 35.00, '2026-11-04 23:54:39', '2026-11-11 23:59:00', 0, 1),
(8, 6, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 15.00, '2026-11-04 23:54:39', '2026-11-11 23:59:00', 0, 1),
(9, 7, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 35.00, '2026-11-04 23:54:39', '2026-11-18 23:59:00', 0, 1),
(10, 7, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 25.00, '2026-11-04 23:54:39', '2026-11-18 23:59:00', 0, 1),
(11, 8, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 35.00, '2026-11-04 23:59:42', '2026-11-11 23:59:00', 0, 1),
(12, 8, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 15.00, '2026-11-04 23:59:42', '2026-11-11 23:59:00', 0, 1),
(13, 9, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 35.00, '2026-11-04 23:59:42', '2026-11-18 23:59:00', 0, 1),
(14, 9, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 25.00, '2026-11-04 23:59:42', '2026-11-18 23:59:00', 0, 1),
(15, 10, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 35.00, '2026-11-05 00:04:29', '2026-11-11 23:59:00', 0, 1),
(16, 10, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 15.00, '2026-11-05 00:04:29', '2026-11-11 23:59:00', 0, 1),
(17, 11, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 35.00, '2026-11-05 00:04:29', '2026-11-18 23:59:00', 0, 1),
(18, 11, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 25.00, '2026-11-05 00:04:29', '2026-11-18 23:59:00', 0, 1),
(19, 12, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 35.00, '2026-11-05 01:33:46', '2026-11-11 23:59:00', 0, 1),
(20, 12, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 15.00, '2026-11-05 01:33:46', '2026-11-11 23:59:00', 0, 1),
(21, 14, 'Instalacion del SGBD', 'Realizar la instalacion y elaborar un reporte de practica del SGBD.', 'Tarea', 50.00, '2026-11-05 12:45:26', '2026-11-06 22:59:00', 0, 1),
(22, 15, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 35.00, '2026-11-05 12:49:00', '2026-11-11 23:59:00', 0, 1),
(23, 15, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 15.00, '2026-11-05 12:49:00', '2026-11-11 23:59:00', 0, 1),
(24, 16, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 35.00, '2026-11-05 12:49:00', '2026-11-18 23:59:00', 0, 1),
(25, 16, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 25.00, '2026-11-05 12:49:00', '2026-11-18 23:59:00', 0, 1),
(26, 17, 'Tarea 1: The International Icebreaker (Rompehielos internacional)', 'En parejas, los estudiantes simulan conocerse en el primer día de un curso internacional. Deben saludarse, intercambiar nombres, deletrear sus apellidos y decir de qué país y nacionalidad son.', 'Tarea', 35.00, '2026-11-17 05:11:46', '2026-11-11 23:59:00', 0, 1),
(27, 17, 'Tarea 2: The Student Registry (El registro escolar)', 'Un juego de rol donde un alumno actúa como asistente de control escolar y el otro como nuevo estudiante. El asistente debe hacer preguntas para completar una ficha digital con el número de teléfono, correo y fecha de nacimiento de su compañero.', 'Tarea', 15.00, '2026-11-17 05:11:46', '2026-11-11 23:59:00', 0, 1),
(28, 18, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 35.00, '2026-11-17 05:11:46', '2026-11-18 23:59:00', 0, 1),
(29, 18, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 25.00, '2026-11-17 05:11:46', '2026-11-18 23:59:00', 0, 1),
(30, 19, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 35.00, '2026-11-17 05:22:20', '2026-11-18 23:59:00', 0, 1),
(31, 19, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 25.00, '2026-11-17 05:22:20', '2026-11-18 23:59:00', 0, 1),
(32, 1, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'ljjcghd', 'Tarea', 40.00, '2026-11-17 06:40:21', '2026-11-18 06:40:00', 0, 1),
(33, 20, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'Los alumnos redactan un párrafo describiendo su día a día y sus horarios habituales. Después, entrevistan a un compañero para encontrar tres actividades o pasatiempos que tengan en común durante la semana.', 'Tarea', 50.00, '2026-11-17 06:42:55', '2026-11-18 23:59:00', 0, 1),
(34, 20, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'Los estudiantes se desplazan por el aula haciendo preguntas específicas de frecuencia a diferentes compañeros (\"How often do you play video games?\") para recopilar datos y hacer un breve reporte escrito sobre los hábitos del grupo.', 'Tarea', 50.00, '2026-11-17 06:42:55', '2026-11-18 23:59:00', 0, 1),
(35, 14, 'Tarea 4: The Hobby Survey (La encuesta de pasatiempos)', 'dfg', 'Tarea', 25.00, '2026-11-17 07:14:05', '2026-11-17 07:13:00', 1, 1),
(36, 14, 'Tarea 3: The Perfect Weekly Routine (La rutina semanal perfecta)', 'hgfd', 'Tarea', 25.00, '2026-11-17 07:45:58', '2026-11-17 07:39:00', 1, 1),
(37, 21, 'tarea 1', 'normal', 'Tarea', 40.00, '2026-11-17 13:37:28', '2026-11-18 13:37:00', 0, 1),
(38, 21, 'tarea 2', 'normal', 'Tarea', 40.00, '2026-11-17 13:38:03', '2026-11-18 13:38:00', 0, 1),
(39, 21, 'tarea 3', 'mmmm', 'Tarea', 20.00, '2026-11-17 13:38:53', '2026-11-18 13:38:00', 1, 1),
(40, 1, 'e3', 'go', 'Tarea', 20.00, '2026-11-17 14:01:35', '2026-11-16 14:01:00', 0, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alumnos`
--

CREATE TABLE `alumnos` (
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_institucional` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semestre_actual` tinyint UNSIGNED NOT NULL,
  `grupo_academico` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo_academico` int UNSIGNED DEFAULT NULL,
  `id_carrera` int UNSIGNED NOT NULL,
  `sede_modalidad` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `imagen_alumno` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `contrasena` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `alumnos`
--

INSERT INTO `alumnos` (`matricula`, `nombre`, `apellido_paterno`, `apellido_materno`, `correo_institucional`, `telefono`, `semestre_actual`, `grupo_academico`, `id_grupo_academico`, `id_carrera`, `sede_modalidad`, `imagen_alumno`, `estado`, `contrasena`, `fecha_registro`) VALUES
('22180001', 'Ana Sofía', 'López', 'Martínez', 'alumno22180001@itsjc.edu.mx', '971 234 2342', 1, '102-A', 1, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180002', 'Luis Fernando', 'García', 'Pérez', 'alumno22180002@itsjc.edu.mx', '972 251 2479', 2, '204-A', 31, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180003', 'María José', 'Hernández', 'Sánchez', 'alumno22180003@itsjc.edu.mx', '971 268 2616', 3, '303-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180004', 'Carlos Eduardo', 'Ramírez', 'Torres', 'alumno22180004@itsjc.edu.mx', '972 285 2753', 4, '404-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180005', 'Valeria', 'Cruz', 'Gómez', 'alumno22180005@itsjc.edu.mx', '971 302 2890', 5, '505-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180006', 'José Antonio', 'Santiago', 'López', 'alumno22180006@itsjc.edu.mx', '972 319 3027', 6, '602-A', 16, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180007', 'Camila', 'Pérez', 'Díaz', 'alumno22180007@itsjc.edu.mx', '971 336 3164', 7, '704-A', 46, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180008', 'Diego Alejandro', 'Martínez', 'Ruiz', 'alumno22180008@itsjc.edu.mx', '972 353 3301', 8, '803-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180009', 'Fernanda', 'Gómez', 'Castillo', 'alumno22180009@itsjc.edu.mx', '971 370 3438', 9, '904-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180010', 'Miguel Ángel', 'Torres', 'Vásquez', 'alumno22180010@itsjc.edu.mx', '972 387 3575', 1, '105-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180011', 'Daniela', 'Jiménez', 'Morales', 'alumno22180011@itsjc.edu.mx', '971 404 3712', 2, '202-A', 4, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180012', 'Jorge Luis', 'Ruiz', 'Hernández', 'alumno22180012@itsjc.edu.mx', '972 421 3849', 3, '304-A', 34, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180013', 'Ximena', 'Sánchez', 'Mendoza', 'alumno22180013@itsjc.edu.mx', '971 438 3986', 4, '403-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180014', 'Ángel Gabriel', 'Vásquez', 'Cruz', 'alumno22180014@itsjc.edu.mx', '972 455 4123', 5, '504-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180015', 'Regina', 'Morales', 'Flores', 'alumno22180015@itsjc.edu.mx', '971 472 4260', 6, '605-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180016', 'Jesús Emmanuel', 'Castillo', 'Santiago', 'alumno22180016@itsjc.edu.mx', '972 489 4397', 7, '702-A', 19, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180017', 'Paola', 'Mendoza', 'Reyes', 'alumno22180017@itsjc.edu.mx', '971 506 4534', 8, '804-A', 49, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180018', 'Ricardo', 'Flores', 'Gutiérrez', 'alumno22180018@itsjc.edu.mx', '972 523 4671', 9, '903-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180019', 'Andrea', 'Reyes', 'Ramírez', 'alumno22180019@itsjc.edu.mx', '971 540 4808', 1, '104-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180020', 'Manuel', 'Gutiérrez', 'Jiménez', 'alumno22180020@itsjc.edu.mx', '972 557 4945', 2, '205-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180021', 'Natalia', 'Díaz', 'Ortiz', 'alumno22180021@itsjc.edu.mx', '971 574 5082', 3, '302-A', 7, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180022', 'Óscar Daniel', 'Ortiz', 'Medina', 'alumno22180022@itsjc.edu.mx', '972 591 5219', 4, '404-A', 37, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180023', 'Elena', 'Medina', 'Aguilar', 'alumno22180023@itsjc.edu.mx', '971 608 5356', 5, '503-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180024', 'GUSTAVO ANGEL', 'JACINTO', 'APOLINAR', 'gustavoangel.0024@itsjc.edu.mx', '972 292 2929', 9, '902-A', 25, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-10-21 21:41:38'),
('22180025', 'Eduardo', 'Perez', 'Morales', 'peres.0025@itsjc.edu.mx', '972 213 1231', 3, '304-A', 34, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-02 10:17:32'),
('22180026', 'Héctor Iván', 'Cabrera', 'García', 'alumno22180026@itsjc.edu.mx', '972 659 5767', 8, '802-A', 22, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180027', 'Adriana', 'López', 'Martínez', 'alumno22180027@itsjc.edu.mx', '972 310 1100', 1, '102-A', 1, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180028', 'Roberto', 'García', 'Gómez', 'alumno22180028@itsjc.edu.mx', '971 319 1213', 2, '204-A', 31, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180029', 'Gabriela', 'Hernández', 'Torres', 'alumno22180029@itsjc.edu.mx', '972 328 1326', 3, '303-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180030', 'David', 'Ramírez', 'Jiménez', 'alumno22180030@itsjc.edu.mx', '971 337 1439', 4, '404-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180031', 'Isabel', 'Cruz', 'Ruiz', 'alumno22180031@itsjc.edu.mx', '972 346 1552', 5, '505-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180032', 'Alberto', 'Santiago', 'Sánchez', 'alumno22180032@itsjc.edu.mx', '971 355 1665', 6, '602-A', 16, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180033', 'Claudia', 'Pérez', 'Vásquez', 'alumno22180033@itsjc.edu.mx', '972 364 1778', 7, '704-A', 46, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180034', 'Francisco', 'Martínez', 'Morales', 'alumno22180034@itsjc.edu.mx', '971 373 1891', 8, '803-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180035', 'Verónica', 'Gómez', 'Castillo', 'alumno22180035@itsjc.edu.mx', '972 382 2004', 9, '904-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180036', 'Pedro', 'Torres', 'Mendoza', 'alumno22180036@itsjc.edu.mx', '971 391 2117', 1, '105-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180037', 'Alejandra', 'Jiménez', 'Flores', 'alumno22180037@itsjc.edu.mx', '972 400 2230', 2, '202-A', 4, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180038', 'Sergio', 'Ruiz', 'Reyes', 'alumno22180038@itsjc.edu.mx', '971 409 2343', 3, '304-A', 34, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180039', 'Patricia', 'Sánchez', 'Gutiérrez', 'alumno22180039@itsjc.edu.mx', '972 418 2456', 4, '403-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180040', 'Raúl', 'Vásquez', 'Díaz', 'alumno22180040@itsjc.edu.mx', '971 427 2569', 1, '102-A', 1, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180041', 'Mariana', 'Morales', 'Ortiz', 'alumno22180041@itsjc.edu.mx', '972 436 2682', 2, '204-A', 31, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180042', 'Eduardo', 'Castillo', 'Medina', 'alumno22180042@itsjc.edu.mx', '971 445 2795', 3, '303-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180043', 'Beatriz', 'Mendoza', 'Aguilar', 'alumno22180043@itsjc.edu.mx', '972 454 2908', 4, '404-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180044', 'Arturo', 'Flores', 'Ríos', 'alumno22180044@itsjc.edu.mx', '971 463 3021', 5, '505-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180045', 'Lorena', 'Reyes', 'López', 'alumno22180045@itsjc.edu.mx', '972 472 3134', 6, '602-A', 16, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180046', 'Andrés', 'Gutiérrez', 'García', 'alumno22180046@itsjc.edu.mx', '971 481 3247', 7, '704-A', 46, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180047', 'Cecilia', 'Díaz', 'Hernández', 'alumno22180047@itsjc.edu.mx', '972 490 3360', 8, '803-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180048', 'Enrique', 'Ortiz', 'Ramírez', 'alumno22180048@itsjc.edu.mx', '971 499 3473', 9, '904-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180049', 'Mónica', 'Medina', 'Cruz', 'alumno22180049@itsjc.edu.mx', '972 508 3586', 1, '105-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180050', 'Rubén', 'Aguilar', 'Santiago', 'alumno22180050@itsjc.edu.mx', '971 517 3699', 2, '202-A', 4, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180051', 'Diana', 'Ríos', 'Pérez', 'alumno22180051@itsjc.edu.mx', '972 526 3812', 3, '304-A', 34, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180052', 'Pablo', 'López', 'Martínez', 'alumno22180052@itsjc.edu.mx', '971 535 3925', 4, '403-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180053', 'Teresa', 'García', 'Gómez', 'alumno22180053@itsjc.edu.mx', '972 544 4038', 1, '102-A', 1, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180054', 'Víctor', 'Hernández', 'Torres', 'alumno22180054@itsjc.edu.mx', '971 553 4151', 2, '204-A', 31, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180055', 'Rosa', 'Ramírez', 'Jiménez', 'alumno22180055@itsjc.edu.mx', '972 562 4264', 3, '303-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180056', 'Julio', 'Cruz', 'Ruiz', 'alumno22180056@itsjc.edu.mx', '971 571 4377', 4, '404-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180057', 'Carolina', 'Santiago', 'Sánchez', 'alumno22180057@itsjc.edu.mx', '972 580 4490', 5, '505-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180058', 'Ernesto', 'Pérez', 'Vásquez', 'alumno22180058@itsjc.edu.mx', '971 589 4603', 6, '602-A', 16, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180059', 'Silvia', 'Martínez', 'Morales', 'alumno22180059@itsjc.edu.mx', '972 598 4716', 7, '704-A', 46, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180060', 'Rodrigo', 'Gómez', 'Castillo', 'alumno22180060@itsjc.edu.mx', '971 607 4829', 8, '803-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180061', 'Susana', 'Torres', 'Mendoza', 'alumno22180061@itsjc.edu.mx', '972 616 4942', 9, '904-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180062', 'Marco Antonio', 'Jiménez', 'Flores', 'alumno22180062@itsjc.edu.mx', '971 625 5055', 1, '105-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180063', 'Estefanía', 'Ruiz', 'Reyes', 'alumno22180063@itsjc.edu.mx', '972 634 5168', 2, '202-A', 4, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180064', 'Salvador', 'Sánchez', 'Gutiérrez', 'alumno22180064@itsjc.edu.mx', '971 643 5281', 3, '304-A', 34, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180065', 'Renata', 'Vásquez', 'Díaz', 'alumno22180065@itsjc.edu.mx', '972 652 5394', 4, '403-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180066', 'Iván', 'Morales', 'Ortiz', 'alumno22180066@itsjc.edu.mx', '971 661 5507', 1, '102-A', 1, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180067', 'Daniela Itzel', 'Castillo', 'Medina', 'alumno22180067@itsjc.edu.mx', '972 670 5620', 2, '204-A', 31, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180068', 'Bruno', 'Mendoza', 'Aguilar', 'alumno22180068@itsjc.edu.mx', '971 679 5733', 3, '303-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180069', 'Paulina', 'Flores', 'Ríos', 'alumno22180069@itsjc.edu.mx', '972 688 5846', 4, '404-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180070', 'Emilio', 'Reyes', 'López', 'alumno22180070@itsjc.edu.mx', '971 697 5959', 5, '505-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180071', 'Karla', 'Gutiérrez', 'García', 'alumno22180071@itsjc.edu.mx', '972 706 6072', 6, '602-A', 16, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180072', 'Leonardo', 'Díaz', 'Hernández', 'alumno22180072@itsjc.edu.mx', '971 715 6185', 7, '704-A', 46, 2, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180073', 'Montserrat', 'Ortiz', 'Ramírez', 'alumno22180073@itsjc.edu.mx', '972 724 6298', 8, '803-A', NULL, 3, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180074', 'Sebastián', 'Medina', 'Cruz', 'alumno22180074@itsjc.edu.mx', '971 733 6411', 9, '904-A', NULL, 4, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180075', 'Alicia', 'Aguilar', 'Santiago', 'alumno22180075@itsjc.edu.mx', '972 742 6524', 1, '105-A', NULL, 5, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180076', 'Mauricio', 'Ríos', 'Pérez', 'alumno22180076@itsjc.edu.mx', '971 751 6637', 2, '202-A', 4, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-04 12:37:09'),
('22180200', 'Joel', 'Francisco', 'Hernández', 'lolis@itsjc.edu.mx', '973 182 4756', 3, '302 - C', 8, 1, 'Sayula', NULL, 'Activo', '0', '2026-11-26 12:43:10'),
('24180040', 'Eddie Ronald', 'Isidro', 'Ruiz', 'amantedelolis@itsjc.edu.mx', '973 182 4756', 5, '502 - A', 13, 1, 'Escolarizado', NULL, 'Activo', '0', '2026-11-26 12:13:01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alumnos_grupos_respaldo_historico`
--

CREATE TABLE `alumnos_grupos_respaldo_historico` (
  `id_respaldo` int UNSIGNED NOT NULL,
  `matricula` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_carrera_original` int UNSIGNED DEFAULT NULL,
  `semestre_original` tinyint UNSIGNED DEFAULT NULL,
  `grupo_academico_original` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sede_modalidad_original` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_respaldo` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `alumnos_grupos_respaldo_historico`
--

INSERT INTO `alumnos_grupos_respaldo_historico` (`id_respaldo`, `matricula`, `id_carrera_original`, `semestre_original`, `grupo_academico_original`, `sede_modalidad_original`, `fecha_respaldo`) VALUES
(1, '22180001', 1, 1, '101-A', 'Escolarizado', '2026-11-25 00:14:00'),
(2, '22180002', 2, 2, '202-A', 'Escolarizado', '2026-11-25 00:14:00'),
(3, '22180003', 3, 3, '303-A', 'Escolarizado', '2026-11-25 00:14:00'),
(4, '22180004', 4, 4, '404-A', 'Escolarizado', '2026-11-25 00:14:00'),
(5, '22180005', 5, 5, '505-A', 'Escolarizado', '2026-11-25 00:14:00'),
(6, '22180006', 1, 6, '601-A', 'Escolarizado', '2026-11-25 00:14:00'),
(7, '22180007', 2, 7, '702-A', 'Escolarizado', '2026-11-25 00:14:00'),
(8, '22180008', 3, 8, '803-A', 'Escolarizado', '2026-11-25 00:14:00'),
(9, '22180009', 4, 9, '904-A', 'Escolarizado', '2026-11-25 00:14:00'),
(10, '22180010', 5, 1, '105-A', 'Escolarizado', '2026-11-25 00:14:00'),
(11, '22180011', 1, 2, '201-A', 'Escolarizado', '2026-11-25 00:14:00'),
(12, '22180012', 2, 3, '302-A', 'Escolarizado', '2026-11-25 00:14:00'),
(13, '22180013', 3, 4, '403-A', 'Escolarizado', '2026-11-25 00:14:00'),
(14, '22180014', 4, 5, '504-A', 'Escolarizado', '2026-11-25 00:14:00'),
(15, '22180015', 5, 6, '605-A', 'Escolarizado', '2026-11-25 00:14:00'),
(16, '22180016', 1, 7, '701-A', 'Escolarizado', '2026-11-25 00:14:00'),
(17, '22180017', 2, 8, '802-A', 'Escolarizado', '2026-11-25 00:14:00'),
(18, '22180018', 3, 9, '903-A', 'Escolarizado', '2026-11-25 00:14:00'),
(19, '22180019', 4, 1, '104-A', 'Escolarizado', '2026-11-25 00:14:00'),
(20, '22180020', 5, 2, '205-A', 'Escolarizado', '2026-11-25 00:14:00'),
(21, '22180021', 1, 3, '301-A', 'Escolarizado', '2026-11-25 00:14:00'),
(22, '22180022', 2, 4, '402-A', 'Escolarizado', '2026-11-25 00:14:00'),
(23, '22180023', 3, 5, '503-A', 'Escolarizado', '2026-11-25 00:14:00'),
(24, '22180024', 1, 9, '902 - E', 'Escolarizado', '2026-11-25 00:14:00'),
(25, '22180025', 2, 3, '302 -E', 'Escolarizado', '2026-11-25 00:14:00'),
(26, '22180026', 1, 8, '801-A', 'Escolarizado', '2026-11-25 00:14:00'),
(27, '22180027', 1, 1, '101-A', 'Escolarizado', '2026-11-25 00:14:00'),
(28, '22180028', 2, 2, '202-A', 'Escolarizado', '2026-11-25 00:14:00'),
(29, '22180029', 3, 3, '303-A', 'Escolarizado', '2026-11-25 00:14:00'),
(30, '22180030', 4, 4, '404-A', 'Escolarizado', '2026-11-25 00:14:00'),
(31, '22180031', 5, 5, '505-A', 'Escolarizado', '2026-11-25 00:14:00'),
(32, '22180032', 1, 6, '601-A', 'Escolarizado', '2026-11-25 00:14:00'),
(33, '22180033', 2, 7, '702-A', 'Escolarizado', '2026-11-25 00:14:00'),
(34, '22180034', 3, 8, '803-A', 'Escolarizado', '2026-11-25 00:14:00'),
(35, '22180035', 4, 9, '904-A', 'Escolarizado', '2026-11-25 00:14:00'),
(36, '22180036', 5, 1, '105-A', 'Escolarizado', '2026-11-25 00:14:00'),
(37, '22180037', 1, 2, '201-A', 'Escolarizado', '2026-11-25 00:14:00'),
(38, '22180038', 2, 3, '302-A', 'Escolarizado', '2026-11-25 00:14:00'),
(39, '22180039', 3, 4, '403-A', 'Escolarizado', '2026-11-25 00:14:00'),
(40, '22180040', 1, 1, '101-A', 'Escolarizado', '2026-11-25 00:14:00'),
(41, '22180041', 2, 2, '202-A', 'Escolarizado', '2026-11-25 00:14:00'),
(42, '22180042', 3, 3, '303-A', 'Escolarizado', '2026-11-25 00:14:00'),
(43, '22180043', 4, 4, '404-A', 'Escolarizado', '2026-11-25 00:14:00'),
(44, '22180044', 5, 5, '505-A', 'Escolarizado', '2026-11-25 00:14:00'),
(45, '22180045', 1, 6, '601-A', 'Escolarizado', '2026-11-25 00:14:00'),
(46, '22180046', 2, 7, '702-A', 'Escolarizado', '2026-11-25 00:14:00'),
(47, '22180047', 3, 8, '803-A', 'Escolarizado', '2026-11-25 00:14:00'),
(48, '22180048', 4, 9, '904-A', 'Escolarizado', '2026-11-25 00:14:00'),
(49, '22180049', 5, 1, '105-A', 'Escolarizado', '2026-11-25 00:14:00'),
(50, '22180050', 1, 2, '201-A', 'Escolarizado', '2026-11-25 00:14:00'),
(51, '22180051', 2, 3, '302-A', 'Escolarizado', '2026-11-25 00:14:00'),
(52, '22180052', 3, 4, '403-A', 'Escolarizado', '2026-11-25 00:14:00'),
(53, '22180053', 1, 1, '101-A', 'Escolarizado', '2026-11-25 00:14:00'),
(54, '22180054', 2, 2, '202-A', 'Escolarizado', '2026-11-25 00:14:00'),
(55, '22180055', 3, 3, '303-A', 'Escolarizado', '2026-11-25 00:14:00'),
(56, '22180056', 4, 4, '404-A', 'Escolarizado', '2026-11-25 00:14:00'),
(57, '22180057', 5, 5, '505-A', 'Escolarizado', '2026-11-25 00:14:00'),
(58, '22180058', 1, 6, '601-A', 'Escolarizado', '2026-11-25 00:14:00'),
(59, '22180059', 2, 7, '702-A', 'Escolarizado', '2026-11-25 00:14:00'),
(60, '22180060', 3, 8, '803-A', 'Escolarizado', '2026-11-25 00:14:00'),
(61, '22180061', 4, 9, '904-A', 'Escolarizado', '2026-11-25 00:14:00'),
(62, '22180062', 5, 1, '105-A', 'Escolarizado', '2026-11-25 00:14:00'),
(63, '22180063', 1, 2, '201-A', 'Escolarizado', '2026-11-25 00:14:00'),
(64, '22180064', 2, 3, '302-A', 'Escolarizado', '2026-11-25 00:14:00'),
(65, '22180065', 3, 4, '403-A', 'Escolarizado', '2026-11-25 00:14:00'),
(66, '22180066', 1, 1, '101-A', 'Escolarizado', '2026-11-25 00:14:00'),
(67, '22180067', 2, 2, '202-A', 'Escolarizado', '2026-11-25 00:14:00'),
(68, '22180068', 3, 3, '303-A', 'Escolarizado', '2026-11-25 00:14:00'),
(69, '22180069', 4, 4, '404-A', 'Escolarizado', '2026-11-25 00:14:00'),
(70, '22180070', 5, 5, '505-A', 'Escolarizado', '2026-11-25 00:14:00'),
(71, '22180071', 1, 6, '601-A', 'Escolarizado', '2026-11-25 00:14:00'),
(72, '22180072', 2, 7, '702-A', 'Escolarizado', '2026-11-25 00:14:00'),
(73, '22180073', 3, 8, '803-A', 'Escolarizado', '2026-11-25 00:14:00'),
(74, '22180074', 4, 9, '904-A', 'Escolarizado', '2026-11-25 00:14:00'),
(75, '22180075', 5, 1, '105-A', 'Escolarizado', '2026-11-25 00:14:00'),
(76, '22180076', 1, 2, '201-A', 'Escolarizado', '2026-11-25 00:14:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignaciones_alumno`
--

CREATE TABLE `asignaciones_alumno` (
  `id_asignacion_alumno` int UNSIGNED NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo` int UNSIGNED NOT NULL,
  `id_periodo` int UNSIGNED NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date DEFAULT NULL,
  `asignacion_activa` tinyint GENERATED ALWAYS AS ((case when (`fecha_fin` is null) then 1 else NULL end)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `asignaciones_alumno`
--

INSERT INTO `asignaciones_alumno` (`id_asignacion_alumno`, `matricula`, `id_grupo`, `id_periodo`, `fecha_inicio`, `fecha_fin`) VALUES
(1, '22180075', 19, 8, '2026-11-05', NULL),
(2, '22180050', 19, 8, '2026-11-05', NULL),
(3, '22180026', 19, 8, '2026-11-05', NULL),
(4, '22180067', 19, 8, '2026-11-05', NULL),
(5, '22180042', 19, 8, '2026-11-05', NULL),
(6, '22180016', 19, 8, '2026-11-05', NULL),
(7, '22180031', 19, 8, '2026-11-05', NULL),
(8, '22180056', 19, 8, '2026-11-05', NULL),
(9, '22180005', 19, 8, '2026-11-05', NULL),
(10, '22180047', 19, 8, '2026-11-05', NULL),
(11, '22180072', 19, 8, '2026-11-05', NULL),
(12, '22180021', 19, 8, '2026-11-05', NULL),
(13, '22180044', 17, 8, '2026-11-05', NULL),
(14, '22180069', 17, 8, '2026-11-05', NULL),
(15, '22180018', 17, 8, '2026-11-05', NULL),
(16, '22180002', 17, 8, '2026-11-05', NULL),
(17, '22180028', 17, 8, '2026-11-05', NULL),
(18, '22180053', 17, 8, '2026-11-05', NULL),
(19, '22180009', 17, 8, '2026-11-05', NULL),
(20, '22180060', 17, 8, '2026-11-05', NULL),
(21, '22180035', 17, 8, '2026-11-05', NULL),
(22, '22180046', 17, 8, '2026-11-05', NULL),
(23, '22180071', 17, 8, '2026-11-05', NULL),
(24, '22180020', 17, 8, '2026-11-05', NULL),
(25, '22180029', 17, 8, '2026-11-05', NULL),
(26, '22180003', 17, 8, '2026-11-05', NULL),
(27, '22180054', 17, 8, '2026-11-05', NULL),
(28, '22180024', 18, 8, '2026-11-25', NULL),
(29, '22180008', 18, 8, '2026-11-25', NULL),
(30, '22180052', 18, 8, '2026-11-25', NULL),
(31, '22180001', 18, 8, '2026-11-25', NULL),
(32, '22180027', 18, 8, '2026-11-25', NULL),
(33, '22180062', 18, 8, '2026-11-25', NULL),
(34, '22180011', 18, 8, '2026-11-25', NULL),
(35, '22180037', 18, 8, '2026-11-25', NULL),
(36, '22180034', 18, 8, '2026-11-25', NULL),
(37, '22180059', 18, 8, '2026-11-25', NULL),
(38, '22180023', 18, 8, '2026-11-25', NULL),
(39, '22180049', 18, 8, '2026-11-25', NULL),
(40, '22180074', 18, 8, '2026-11-25', NULL),
(41, '22180043', 18, 8, '2026-11-25', NULL),
(42, '22180068', 18, 8, '2026-11-25', NULL),
(43, '24180040', 19, 8, '2026-11-26', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignaciones_docente`
--

CREATE TABLE `asignaciones_docente` (
  `id_asignacion_docente` int UNSIGNED NOT NULL,
  `numero_docente` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_grupo` int UNSIGNED NOT NULL,
  `id_periodo` int UNSIGNED NOT NULL,
  `dias_semana` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `estado` enum('Activa','Inactiva') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activa',
  `asignacion_activa` tinyint GENERATED ALWAYS AS ((case when (`estado` = _utf8mb4'Activa') then 1 else NULL end)) STORED,
  `fecha_asignacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asignaciones_docente`
--

INSERT INTO `asignaciones_docente` (`id_asignacion_docente`, `numero_docente`, `id_grupo`, `id_periodo`, `dias_semana`, `hora_inicio`, `hora_fin`, `estado`, `fecha_asignacion`) VALUES
(22, 'MA2032ITSJC', 16, 8, NULL, NULL, NULL, 'Activa', '2026-10-30 17:49:45'),
(23, 'MAT212LO', 19, 8, NULL, NULL, NULL, 'Activa', '2026-11-04 00:54:18'),
(24, 'MAT212LO', 17, 8, NULL, NULL, NULL, 'Activa', '2026-11-04 00:54:36'),
(25, 'MAT212LO', 18, 8, NULL, NULL, NULL, 'Activa', '2026-11-04 00:54:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asistencias`
--

CREATE TABLE `asistencias` (
  `id_asistencia` int UNSIGNED NOT NULL,
  `id_sesion` int UNSIGNED NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_asistencia` enum('Asistencia','Retardo','Falta','Permiso') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_hora_escaneo` datetime DEFAULT NULL,
  `metodo_registro` enum('QR','Manual','Sistema') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_docente_registro` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observacion` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `asistencias`
--

INSERT INTO `asistencias` (`id_asistencia`, `id_sesion`, `matricula`, `estado_asistencia`, `fecha_hora_escaneo`, `metodo_registro`, `numero_docente_registro`, `observacion`, `fecha_registro`) VALUES
(1, 1, '22180075', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(2, 1, '22180050', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(3, 1, '22180026', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(4, 1, '22180067', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(5, 1, '22180042', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(6, 1, '22180016', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(7, 1, '22180031', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(8, 1, '22180056', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(9, 1, '22180005', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(10, 1, '22180047', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(11, 1, '22180072', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(12, 1, '22180021', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:14'),
(13, 2, '22180044', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(14, 2, '22180069', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(15, 2, '22180018', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(16, 2, '22180002', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(17, 2, '22180028', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(18, 2, '22180053', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(19, 2, '22180009', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(20, 2, '22180060', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(21, 2, '22180035', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(22, 2, '22180046', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(23, 2, '22180071', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(24, 2, '22180020', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(25, 2, '22180029', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(26, 2, '22180003', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(27, 2, '22180054', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:21'),
(28, 3, '22180044', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(29, 3, '22180069', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(30, 3, '22180018', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(31, 3, '22180002', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(32, 3, '22180028', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(33, 3, '22180053', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(34, 3, '22180009', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(35, 3, '22180060', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(36, 3, '22180035', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(37, 3, '22180046', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(38, 3, '22180071', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(39, 3, '22180020', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(40, 3, '22180029', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(41, 3, '22180003', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(42, 3, '22180054', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:26'),
(43, 4, '22180044', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(44, 4, '22180069', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(45, 4, '22180018', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(46, 4, '22180002', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(47, 4, '22180028', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(48, 4, '22180053', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(49, 4, '22180009', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(50, 4, '22180060', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(51, 4, '22180035', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(52, 4, '22180046', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(53, 4, '22180071', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(54, 4, '22180020', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(55, 4, '22180029', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(56, 4, '22180003', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(57, 4, '22180054', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-25 06:56:31'),
(58, 5, '22180075', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(59, 5, '22180050', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(60, 5, '22180026', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(61, 5, '22180067', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(62, 5, '22180042', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(63, 5, '22180016', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(64, 5, '22180031', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(65, 5, '22180056', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(66, 5, '22180005', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(67, 5, '22180047', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(68, 5, '22180072', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(69, 5, '22180021', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(70, 5, '24180040', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:29:18'),
(71, 6, '22180075', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(72, 6, '22180050', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(73, 6, '22180026', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(74, 6, '22180067', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(75, 6, '22180042', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(76, 6, '22180016', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(77, 6, '22180031', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(78, 6, '22180056', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(79, 6, '22180005', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(80, 6, '22180047', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(81, 6, '22180072', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(82, 6, '22180021', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28'),
(83, 6, '24180040', 'Falta', NULL, 'Sistema', 'MAT212LO', NULL, '2026-11-26 12:30:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calificaciones`
--

CREATE TABLE `calificaciones` (
  `calificacion_id` int UNSIGNED NOT NULL,
  `entrega_id` int UNSIGNED NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nota` decimal(5,2) NOT NULL,
  `comentario` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_calificacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `calificaciones`
--

INSERT INTO `calificaciones` (`calificacion_id`, `entrega_id`, `matricula`, `nota`, `comentario`, `fecha_calificacion`, `activo`) VALUES
(1, 1, '22180075', 90.00, 'mejore su redacción', '2026-11-05 01:16:16', 1),
(2, 2, '22180075', 90.00, 'good job', '2026-11-05 01:20:38', 1),
(3, 3, '22180075', 90.00, 'Sin comentarios', '2026-11-05 12:55:12', 1),
(4, 4, '22180075', 70.00, 'entregue a tiempo la proxima vez', '2026-11-17 07:47:44', 1),
(5, 5, '22180075', 55.00, 'sin comentarios', '2026-11-17 13:43:25', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `carreras`
--

CREATE TABLE `carreras` (
  `id_carrera` int UNSIGNED NOT NULL,
  `nombre` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo_terminacion` char(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `carreras`
--

INSERT INTO `carreras` (`id_carrera`, `nombre`, `codigo_terminacion`, `estado`) VALUES
(1, 'Ingenieria En Sistemas Computacionales', '02', 'Activo'),
(2, 'Ingenieria En Gestion Empresarial', '04', 'Activo'),
(3, 'Licenciatura en Medicina Veterinaria y Zootecnia', NULL, 'Activo'),
(4, 'Ingenieria Forestal', NULL, 'Activo'),
(5, 'Ingenieria En Agronomia', NULL, 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entregas`
--

CREATE TABLE `entregas` (
  `entrega_id` int UNSIGNED NOT NULL,
  `actividad_id` int UNSIGNED NOT NULL,
  `matricula` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `archivos_ruta` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_entrega` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_anulacion` datetime DEFAULT NULL,
  `tardio` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `entregas`
--

INSERT INTO `entregas` (`entrega_id`, `actividad_id`, `matricula`, `archivos_ruta`, `fecha_entrega`, `fecha_anulacion`, `tardio`, `activo`) VALUES
(1, 1, '22180075', 'uploads/ple_entregas/ent_1_22180075_20261105070802_Captura_de_pantalla_2026-11-04_235823.png', '2026-11-05 01:08:02', NULL, 0, 1),
(2, 2, '22180075', 'uploads/ple_entregas/ent_2_22180075_20261105071936_niveles_2026-10-31.pdf', '2026-11-05 01:19:36', NULL, 0, 1),
(3, 21, '22180075', 'uploads/ple_entregas/ent_21_22180075_20261105185253_1.pdf', '2026-11-05 12:52:53', NULL, 0, 1),
(4, 36, '22180075', 'uploads/ple_entregas/ent_36_22180075_20261117134625_Diagrama_de_Secuencia_para_el_Ciclo_de_Entregas_y_Validaci__n_de_Tiempos.drawio.png', '2026-11-17 07:46:25', NULL, 1, 1),
(5, 32, '22180075', 'uploads/ple_entregas/ent_32_22180075_20261117194249__optimizado_Diagrama_de_clases.png', '2026-11-17 13:42:49', NULL, 0, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `extensiones_tarea`
--

CREATE TABLE `extensiones_tarea` (
  `id` int UNSIGNED NOT NULL,
  `id_tarea` int UNSIGNED NOT NULL,
  `matricula_alumno` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nueva_fecha_limite` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `extensiones_tarea`
--

INSERT INTO `extensiones_tarea` (`id`, `id_tarea`, `matricula_alumno`, `nueva_fecha_limite`) VALUES
(1, 35, '22180075', '2026-11-18 07:13:00'),
(2, 40, '22180075', '2026-11-16 14:01:00'),
(3, 1, '22180050', '2026-11-11 23:59:00'),
(5, 1, '22180026', '2026-11-12 23:59:00'),
(6, 1, '22180067', '2026-11-13 23:59:00'),
(7, 32, '22180050', '2026-11-20 06:40:00'),
(9, 1, '22180042', '2026-11-14 23:59:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `grupos`
--

CREATE TABLE `grupos` (
  `id_grupo` int UNSIGNED NOT NULL,
  `id_nivel` int UNSIGNED NOT NULL,
  `nombre_grupo` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `grupos`
--

INSERT INTO `grupos` (`id_grupo`, `id_nivel`, `nombre_grupo`, `estado`) VALUES
(16, 1, 'Grupo A', 'Activo'),
(17, 2, 'Grupo A', 'Activo'),
(18, 2, 'Grupo B', 'Activo'),
(19, 1, 'Grupo B', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `grupos_academicos`
--

CREATE TABLE `grupos_academicos` (
  `id_grupo_academico` int UNSIGNED NOT NULL,
  `id_carrera` int UNSIGNED NOT NULL,
  `semestre` tinyint UNSIGNED NOT NULL,
  `sede` enum('A','C','E') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'A=Escolarizado (Carranza), C=Sayula, E=Matías',
  `codigo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Código canónico [Semestre][Terminación]-[Sede], ej: 202-A',
  `nombre_descriptivo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Volcado de datos para la tabla `grupos_academicos`
--

INSERT INTO `grupos_academicos` (`id_grupo_academico`, `id_carrera`, `semestre`, `sede`, `codigo`, `nombre_descriptivo`, `estado`, `fecha_creacion`) VALUES
(1, 1, 1, 'A', '102-A', '102-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(2, 1, 1, 'C', '102-C', '102-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(3, 1, 1, 'E', '102-E', '102-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(4, 1, 2, 'A', '202-A', '202-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(5, 1, 2, 'C', '202-C', '202-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(6, 1, 2, 'E', '202-E', '202-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(7, 1, 3, 'A', '302-A', '302-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(8, 1, 3, 'C', '302-C', '302-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(9, 1, 3, 'E', '302-E', '302-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(10, 1, 4, 'A', '402-A', '402-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(11, 1, 4, 'C', '402-C', '402-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(12, 1, 4, 'E', '402-E', '402-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(13, 1, 5, 'A', '502-A', '502-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(14, 1, 5, 'C', '502-C', '502-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(15, 1, 5, 'E', '502-E', '502-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(16, 1, 6, 'A', '602-A', '602-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(17, 1, 6, 'C', '602-C', '602-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(18, 1, 6, 'E', '602-E', '602-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(19, 1, 7, 'A', '702-A', '702-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(20, 1, 7, 'C', '702-C', '702-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(21, 1, 7, 'E', '702-E', '702-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(22, 1, 8, 'A', '802-A', '802-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(23, 1, 8, 'C', '802-C', '802-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(24, 1, 8, 'E', '802-E', '802-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(25, 1, 9, 'A', '902-A', '902-A ISC Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(26, 1, 9, 'C', '902-C', '902-C ISC Sayula', 'Activo', '2026-11-25 00:14:00'),
(27, 1, 9, 'E', '902-E', '902-E ISC Matías', 'Activo', '2026-11-25 00:14:00'),
(28, 2, 1, 'A', '104-A', '104-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(29, 2, 1, 'C', '104-C', '104-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(30, 2, 1, 'E', '104-E', '104-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(31, 2, 2, 'A', '204-A', '204-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(32, 2, 2, 'C', '204-C', '204-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(33, 2, 2, 'E', '204-E', '204-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(34, 2, 3, 'A', '304-A', '304-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(35, 2, 3, 'C', '304-C', '304-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(36, 2, 3, 'E', '304-E', '304-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(37, 2, 4, 'A', '404-A', '404-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(38, 2, 4, 'C', '404-C', '404-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(39, 2, 4, 'E', '404-E', '404-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(40, 2, 5, 'A', '504-A', '504-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(41, 2, 5, 'C', '504-C', '504-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(42, 2, 5, 'E', '504-E', '504-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(43, 2, 6, 'A', '604-A', '604-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(44, 2, 6, 'C', '604-C', '604-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(45, 2, 6, 'E', '604-E', '604-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(46, 2, 7, 'A', '704-A', '704-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(47, 2, 7, 'C', '704-C', '704-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(48, 2, 7, 'E', '704-E', '704-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(49, 2, 8, 'A', '804-A', '804-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(50, 2, 8, 'C', '804-C', '804-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(51, 2, 8, 'E', '804-E', '804-E IGE Matías', 'Activo', '2026-11-25 00:14:00'),
(52, 2, 9, 'A', '904-A', '904-A IGE Escolarizado', 'Activo', '2026-11-25 00:14:00'),
(53, 2, 9, 'C', '904-C', '904-C IGE Sayula', 'Activo', '2026-11-25 00:14:00'),
(54, 2, 9, 'E', '904-E', '904-E IGE Matías', 'Activo', '2026-11-25 00:14:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `material`
--

CREATE TABLE `material` (
  `material_id` int UNSIGNED NOT NULL,
  `tema_id` int UNSIGNED NOT NULL,
  `actividad_id` int UNSIGNED DEFAULT NULL,
  `nombre_archivo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruta` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_archivo` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `comentario` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_subida` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `material`
--

INSERT INTO `material` (`material_id`, `tema_id`, `actividad_id`, `nombre_archivo`, `ruta`, `tipo_archivo`, `comentario`, `fecha_subida`, `activo`) VALUES
(1, 1, 1, 'Imagen de pronombres personales', 'uploads/ple/materiales/mat_1_580ebcbc8ac2.png', 'PNG', NULL, '2026-11-04 23:00:30', 1),
(2, 1, 1, 'Imagen de pronombres personales', 'uploads/ple/materiales/mat_1_1b0d07134cb6.png', 'PNG', NULL, '2026-11-05 05:45:35', 1),
(3, 1, 1, 'Imagen de pronombres personales 2parte', 'uploads/ple/materiales/mat_1_e4b46331eb1d.png', 'PNG', NULL, '2026-11-05 05:46:19', 1),
(4, 14, 21, 'Material de apoyo', 'uploads/ple/materiales/mat_21_d5603eb83134.pdf', 'PDF', NULL, '2026-11-05 12:46:09', 1),
(5, 14, 21, 'Manual de instalación', 'uploads/ple/materiales/mat_21_63e35e250de4.pdf', 'PDF', NULL, '2026-11-05 12:46:39', 1),
(6, 14, 21, 'Imagen', 'uploads/ple/materiales/mat_21_ae3ec1b362fb.png', 'PNG', NULL, '2026-11-05 12:47:43', 1),
(7, 1, 2, '(optimizado)Diagrama de clases', 'uploads/ple/materiales/mat_2_f773a9d78c8d.png', 'PNG', 'Nada en particular', '2026-11-17 05:00:36', 1),
(8, 1, 2, '1', 'uploads/ple/materiales/mat_2_256365777526.pdf', 'PDF', NULL, '2026-11-17 05:00:36', 1),
(9, 14, 35, '1', 'uploads/ple/materiales/mat_35_386073925c83.pdf', 'PDF', NULL, '2026-11-17 07:14:15', 1),
(10, 14, 35, '2', 'uploads/ple/materiales/mat_35_cba720e82031.pdf', 'PDF', NULL, '2026-11-17 07:14:15', 1),
(11, 14, 36, '(PDF A WORD) PROYECTO FINAL FRANCISCO HERNANDEZ JOEL', 'uploads/ple/materiales/mat_36_95f539380af9.docx', 'DOCX', NULL, '2026-11-17 13:30:42', 1),
(12, 14, 36, '1', 'uploads/ple/materiales/mat_36_4a4d7ba0983b.pdf', 'PDF', NULL, '2026-11-17 13:30:42', 1),
(13, 14, 36, '2', 'uploads/ple/materiales/mat_36_dab497ad2353.pdf', 'PDF', NULL, '2026-11-17 13:30:42', 1),
(14, 14, 36, '22180206 FRANCISCO HERNANDEZ JOEL ISC 802 E', 'uploads/ple/materiales/mat_36_d51e705f7657.docx', 'DOCX', NULL, '2026-11-17 13:30:42', 1),
(15, 5, 6, '2', 'uploads/ple/materiales/mat_6_0fe99128be5d.pdf', 'PDF', NULL, '2026-11-17 13:54:44', 1),
(16, 1, 32, '2', 'uploads/ple/materiales/mat_32_a3ad4305caaa.pdf', 'PDF', NULL, '2026-11-17 13:55:31', 1),
(17, 1, 40, '1', 'uploads/ple/materiales/mat_40_9bb47253925b.pdf', 'PDF', NULL, '2026-11-17 14:01:47', 0),
(18, 1, 1, 'Plantilla alumnos', 'uploads/ple/materiales/mat_1_0224ab87c2b5.xlsx', 'XLSX', NULL, '2026-11-26 12:53:35', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `niveles`
--

CREATE TABLE `niveles` (
  `id_nivel` int UNSIGNED NOT NULL,
  `nombre_level` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `niveles`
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
-- Estructura de tabla para la tabla `periodos_escolares`
--

CREATE TABLE `periodos_escolares` (
  `id_periodo` int UNSIGNED NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date NOT NULL,
  `estado` enum('Activo','Cerrado') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `periodos_escolares`
--

INSERT INTO `periodos_escolares` (`id_periodo`, `nombre`, `fecha_inicio`, `fecha_fin`, `estado`) VALUES
(8, 'OCTUBRE - DICIEMBRE 2026', '2026-08-27', '2026-12-24', 'Activo');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `registros`
--

CREATE TABLE `registros` (
  `registro_id` int UNSIGNED NOT NULL,
  `calificacion_id` int UNSIGNED NOT NULL,
  `nota_anterior` decimal(5,2) NOT NULL,
  `nota_nueva` decimal(5,2) NOT NULL,
  `comentario_anterior` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `comentario_nuevo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `fecha_modificacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `registros`
--

INSERT INTO `registros` (`registro_id`, `calificacion_id`, `nota_anterior`, `nota_nueva`, `comentario_anterior`, `comentario_nuevo`, `fecha_modificacion`) VALUES
(1, 2, 100.00, 90.00, 'good job', 'good job', '2026-11-05 07:59:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int UNSIGNED NOT NULL,
  `nombre` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre`) VALUES
(3, 'Alumno'),
(1, 'Coordinador'),
(2, 'Docente'),
(4, 'Jefatura');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones_asistencia`
--

CREATE TABLE `sesiones_asistencia` (
  `id_sesion` int UNSIGNED NOT NULL,
  `id_asignacion_docente` int UNSIGNED NOT NULL,
  `fecha_hora_inicio` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `fecha_hora_fin` datetime DEFAULT NULL,
  `estado` enum('Iniciada','Finalizada') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Iniciada'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Volcado de datos para la tabla `sesiones_asistencia`
--

INSERT INTO `sesiones_asistencia` (`id_sesion`, `id_asignacion_docente`, `fecha_hora_inicio`, `fecha_hora_fin`, `estado`) VALUES
(1, 23, '2026-11-25 06:55:02', '2026-11-25 06:56:14', 'Finalizada'),
(2, 24, '2026-11-25 06:56:16', '2026-11-25 06:56:21', 'Finalizada'),
(3, 24, '2026-11-25 06:56:22', '2026-11-25 06:56:26', 'Finalizada'),
(4, 24, '2026-11-25 06:56:27', '2026-11-25 06:56:31', 'Finalizada'),
(5, 23, '2026-11-26 01:06:24', '2026-11-26 12:29:18', 'Finalizada'),
(6, 23, '2026-11-26 12:29:55', '2026-11-26 12:30:28', 'Finalizada'),
(7, 23, '2026-11-26 12:31:20', NULL, 'Iniciada');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `temas`
--

CREATE TABLE `temas` (
  `tema_id` int UNSIGNED NOT NULL,
  `id_asignacion_docente` int UNSIGNED NOT NULL,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `orden` int NOT NULL DEFAULT '1',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `temas`
--

INSERT INTO `temas` (`tema_id`, `id_asignacion_docente`, `titulo`, `descripcion`, `orden`, `fecha_creacion`, `activo`) VALUES
(1, 23, 'Unidad 1: Saludos y presentaciones', 'Aprender a saludar, despedirse y deletrear información básica como nombres y correos electrónicos.', 1, '2026-11-04 12:11:05', 1),
(2, 23, 'Unidad 1: Saludos y presentaciones', 'Aprender a saludar, despedirse y deletrear información básica como nombres y correos electrónicos.', 1, '2026-11-04 12:11:13', 0),
(3, 23, 'Unidad 2: Información personal', NULL, 1, '2026-11-04 22:11:03', 1),
(4, 24, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-04 23:18:47', 1),
(5, 24, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-04 23:19:13', 1),
(6, 25, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-04 23:54:39', 0),
(7, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-04 23:54:39', 0),
(8, 25, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-04 23:59:42', 0),
(9, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-04 23:59:42', 0),
(10, 25, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-05 00:04:29', 0),
(11, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-05 00:04:29', 0),
(12, 25, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-05 01:33:46', 0),
(13, 23, 'Lenguaje de definicion de datos', 'Utiliza procedimientos de instalación de SGBD para diversas plataformas.', 2, '2026-11-05 12:41:39', 0),
(14, 23, 'Lenguaje de definicion de datos', 'Utiliza procedimientos de instalacion de SGBD para diversas plataformas.', 2, '2026-11-05 12:44:10', 1),
(15, 25, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-05 12:49:00', 1),
(16, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-05 12:49:00', 0),
(17, 25, 'Unidad 1: First Connections (Primeras Conexiones)', 'Esta unidad sienta las bases de la comunicación en inglés. Los estudiantes aprenden a romper el hielo, presentarse, deletrear información crucial y dar sus datos de contacto en entornos sociales o académicos básicos.', 1, '2026-11-17 05:11:46', 0),
(18, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-17 05:11:46', 0),
(19, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-17 05:22:20', 0),
(20, 25, 'Unidad 2: My Everyday Life (Mi Vida Diaria)', 'Se enfoca en la rutina, el tiempo y las actividades recurrentes. Los estudiantes adquieren la capacidad de describir lo que hacen habitualmente, expresar con qué frecuencia realizan sus pasatiempos y organizar su tiempo.', 2, '2026-11-17 06:42:55', 1),
(21, 24, 'unidad 3', 'tema normal', 3, '2026-11-17 13:36:57', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `numero_identificador` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_rol` int UNSIGNED NOT NULL,
  `nombre` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_paterno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido_materno` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `correo_institucional` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena_visible` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Activo','Inactivo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activo',
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`numero_identificador`, `id_rol`, `nombre`, `apellido_paterno`, `apellido_materno`, `telefono`, `correo_institucional`, `contrasena_hash`, `contrasena_visible`, `estado`, `fecha_registro`) VALUES
('22180026', 3, 'Héctor Iván', 'Cabrera', 'García', '972 659 5767', 'alumno22180026@itsjc.edu.mx', '$2y$10$iaOfaZWgI17I9SAPIl3JqOzyOayDRit2vNAoUyDq2bnJxwSYlJIcm', NULL, 'Activo', '2026-11-17 12:51:30'),
('22180075', 3, 'Alicia', 'Aguilar', 'Santiago', '972 742 6524', 'alumno22180075@itsjc.edu.mx', '$2y$10$3j2GeX85Rzz8FhEItUvOIO0NO05O9a4R608GbhEWqnMv75w7kCV4G', NULL, 'Activo', '2026-11-05 00:44:26'),
('24180040', 3, 'Eddie Ronald', 'Isidro', 'Ruiz', '973 182 4756', 'amantedelolis@itsjc.edu.mx', '$2y$10$59ld1N1exW5ykqfbpkIXC.1Z3IcJTifAghL5xOpuJgdyVe2jzY40K', NULL, 'Activo', '2026-11-26 12:16:09'),
('DEV-COORD-001', 1, 'Coordinador', 'Desarrollo', 'Local', NULL, 'coordinador.dev@itsjc.edu.mx', '$2y$10$jJgmpmfkM0mBoA.E0WYK0.ukltjHlYYlP3z/9tLUgvLs.vfR4kufC', NULL, 'Activo', '2026-10-13 19:04:21'),
('DOC13', 2, 'amado', 'mateo', 'lopez', '987 654 2312', 'amadolopez@itsjc.edu.mx', '$2y$10$GOpaEO3M6k0g/IxUTl6KHe0AHmY8c0C5uxsmzrtAoCyCPSPZqbX1y', NULL, 'Activo', '2026-11-26 12:47:56'),
('MA2032ITSJC', 2, 'MATIAS JULIAN', 'ROBLES', 'LOPEZ', '973 378 3893', 'mati09@itsjc.edu.mx', '$2y$10$Q4rm29ZTlS7P3xTfpTA/3OheaPshj.SNraVxgAPZH261Ie7XPcYxe', NULL, 'Activo', '2026-10-30 17:33:17'),
('MAT212LO', 2, 'MATIAS', 'LOPEZ', 'MENDOZA', '972 109 2922', 'mate69@itsjc.edu.mx', '$2y$10$QGhVj9/61HAsK8PGvBimFuAXxDhjQyWJpFvIzy.0wDX.02FPGdGBu', NULL, 'Activo', '2026-11-03 20:15:19');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `actividades`
--
ALTER TABLE `actividades`
  ADD PRIMARY KEY (`actividad_id`),
  ADD KEY `idx_actividades_tema_activo` (`tema_id`,`activo`);

--
-- Indices de la tabla `alumnos`
--
ALTER TABLE `alumnos`
  ADD PRIMARY KEY (`matricula`),
  ADD UNIQUE KEY `telefono` (`matricula`),
  ADD KEY `fk_alumnos_carrera` (`id_carrera`),
  ADD KEY `fk_alumnos_grupo_academico` (`id_grupo_academico`);

--
-- Indices de la tabla `alumnos_grupos_respaldo_historico`
--
ALTER TABLE `alumnos_grupos_respaldo_historico`
  ADD PRIMARY KEY (`id_respaldo`);

--
-- Indices de la tabla `asignaciones_alumno`
--
ALTER TABLE `asignaciones_alumno`
  ADD PRIMARY KEY (`id_asignacion_alumno`),
  ADD UNIQUE KEY `uq_alumno_periodo_asignacion_activa` (`matricula`,`id_periodo`,`asignacion_activa`),
  ADD KEY `fk_asig_alumno_periodo` (`id_periodo`),
  ADD KEY `idx_asig_alumno_activa` (`matricula`,`fecha_fin`),
  ADD KEY `idx_asig_alumno_grupo_periodo` (`id_grupo`,`id_periodo`);

--
-- Indices de la tabla `asignaciones_docente`
--
ALTER TABLE `asignaciones_docente`
  ADD PRIMARY KEY (`id_asignacion_docente`),
  ADD UNIQUE KEY `uq_grupo_periodo_docente_activo` (`id_grupo`,`id_periodo`,`asignacion_activa`),
  ADD KEY `fk_asig_docente_periodo` (`id_periodo`),
  ADD KEY `idx_asig_docente_usuario` (`numero_docente`),
  ADD KEY `idx_asig_docente_grupo_periodo` (`id_grupo`,`id_periodo`,`estado`);

--
-- Indices de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD PRIMARY KEY (`id_asistencia`),
  ADD UNIQUE KEY `uq_asistencia_sesion_alumno` (`id_sesion`,`matricula`),
  ADD KEY `idx_asistencia_estado` (`estado_asistencia`),
  ADD KEY `idx_asistencia_matricula` (`matricula`),
  ADD KEY `idx_asistencia_fecha_escaneo` (`fecha_hora_escaneo`),
  ADD KEY `fk_asistencia_usuario` (`numero_docente_registro`);

--
-- Indices de la tabla `calificaciones`
--
ALTER TABLE `calificaciones`
  ADD PRIMARY KEY (`calificacion_id`),
  ADD UNIQUE KEY `uq_calificacion_entrega_activa` (`entrega_id`,`activo`),
  ADD KEY `fk_calificaciones_alumno` (`matricula`);

--
-- Indices de la tabla `carreras`
--
ALTER TABLE `carreras`
  ADD PRIMARY KEY (`id_carrera`),
  ADD UNIQUE KEY `nombre` (`nombre`),
  ADD UNIQUE KEY `codigo_terminacion` (`codigo_terminacion`);

--
-- Indices de la tabla `entregas`
--
ALTER TABLE `entregas`
  ADD PRIMARY KEY (`entrega_id`),
  ADD KEY `idx_entregas_actividad_alumno` (`actividad_id`,`matricula`,`activo`),
  ADD KEY `fk_entregas_alumno` (`matricula`);

--
-- Indices de la tabla `extensiones_tarea`
--
ALTER TABLE `extensiones_tarea`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_extension_tarea_alumno` (`id_tarea`,`matricula_alumno`),
  ADD KEY `idx_extension_matricula` (`matricula_alumno`);

--
-- Indices de la tabla `grupos`
--
ALTER TABLE `grupos`
  ADD PRIMARY KEY (`id_grupo`),
  ADD UNIQUE KEY `uq_grupo_nivel_nombre` (`id_nivel`,`nombre_grupo`);

--
-- Indices de la tabla `grupos_academicos`
--
ALTER TABLE `grupos_academicos`
  ADD PRIMARY KEY (`id_grupo_academico`),
  ADD UNIQUE KEY `uq_ga_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_ga_carrera_sem_sede` (`id_carrera`,`semestre`,`sede`),
  ADD KEY `idx_ga_carrera_estado` (`id_carrera`,`estado`);

--
-- Indices de la tabla `material`
--
ALTER TABLE `material`
  ADD PRIMARY KEY (`material_id`),
  ADD KEY `idx_material_tema_activo` (`tema_id`,`activo`),
  ADD KEY `idx_material_actividad` (`actividad_id`);

--
-- Indices de la tabla `niveles`
--
ALTER TABLE `niveles`
  ADD PRIMARY KEY (`id_nivel`),
  ADD UNIQUE KEY `codigo_nivel` (`nombre_level`);

--
-- Indices de la tabla `periodos_escolares`
--
ALTER TABLE `periodos_escolares`
  ADD PRIMARY KEY (`id_periodo`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `registros`
--
ALTER TABLE `registros`
  ADD PRIMARY KEY (`registro_id`),
  ADD KEY `idx_registros_calificacion_fecha` (`calificacion_id`,`fecha_modificacion`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `sesiones_asistencia`
--
ALTER TABLE `sesiones_asistencia`
  ADD PRIMARY KEY (`id_sesion`),
  ADD KEY `idx_sesion_asignacion_fecha` (`id_asignacion_docente`,`fecha_hora_inicio`);

--
-- Indices de la tabla `temas`
--
ALTER TABLE `temas`
  ADD PRIMARY KEY (`tema_id`),
  ADD KEY `idx_temas_asignacion_orden` (`id_asignacion_docente`,`orden`,`activo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`numero_identificador`),
  ADD UNIQUE KEY `correo_institucional` (`correo_institucional`),
  ADD KEY `fk_usuarios_rol` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `actividades`
--
ALTER TABLE `actividades`
  MODIFY `actividad_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `alumnos_grupos_respaldo_historico`
--
ALTER TABLE `alumnos_grupos_respaldo_historico`
  MODIFY `id_respaldo` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT de la tabla `asignaciones_alumno`
--
ALTER TABLE `asignaciones_alumno`
  MODIFY `id_asignacion_alumno` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT de la tabla `asignaciones_docente`
--
ALTER TABLE `asignaciones_docente`
  MODIFY `id_asignacion_docente` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT de la tabla `asistencias`
--
ALTER TABLE `asistencias`
  MODIFY `id_asistencia` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT de la tabla `calificaciones`
--
ALTER TABLE `calificaciones`
  MODIFY `calificacion_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `carreras`
--
ALTER TABLE `carreras`
  MODIFY `id_carrera` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `entregas`
--
ALTER TABLE `entregas`
  MODIFY `entrega_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `extensiones_tarea`
--
ALTER TABLE `extensiones_tarea`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `grupos`
--
ALTER TABLE `grupos`
  MODIFY `id_grupo` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT de la tabla `grupos_academicos`
--
ALTER TABLE `grupos_academicos`
  MODIFY `id_grupo_academico` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `material`
--
ALTER TABLE `material`
  MODIFY `material_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `niveles`
--
ALTER TABLE `niveles`
  MODIFY `id_nivel` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `periodos_escolares`
--
ALTER TABLE `periodos_escolares`
  MODIFY `id_periodo` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `registros`
--
ALTER TABLE `registros`
  MODIFY `registro_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `sesiones_asistencia`
--
ALTER TABLE `sesiones_asistencia`
  MODIFY `id_sesion` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `temas`
--
ALTER TABLE `temas`
  MODIFY `tema_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `actividades`
--
ALTER TABLE `actividades`
  ADD CONSTRAINT `fk_actividades_tema` FOREIGN KEY (`tema_id`) REFERENCES `temas` (`tema_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `alumnos`
--
ALTER TABLE `alumnos`
  ADD CONSTRAINT `fk_alumnos_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_alumnos_grupo_academico` FOREIGN KEY (`id_grupo_academico`) REFERENCES `grupos_academicos` (`id_grupo_academico`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `asignaciones_alumno`
--
ALTER TABLE `asignaciones_alumno`
  ADD CONSTRAINT `fk_asig_alumno_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos` (`id_grupo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_alumno_matricula` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_alumno_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `asignaciones_docente`
--
ALTER TABLE `asignaciones_docente`
  ADD CONSTRAINT `fk_asig_docente_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `grupos` (`id_grupo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_docente_periodo` FOREIGN KEY (`id_periodo`) REFERENCES `periodos_escolares` (`id_periodo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asig_docente_usuario` FOREIGN KEY (`numero_docente`) REFERENCES `usuarios` (`numero_identificador`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `asistencias`
--
ALTER TABLE `asistencias`
  ADD CONSTRAINT `fk_asistencia_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asistencia_sesion` FOREIGN KEY (`id_sesion`) REFERENCES `sesiones_asistencia` (`id_sesion`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asistencia_usuario` FOREIGN KEY (`numero_docente_registro`) REFERENCES `usuarios` (`numero_identificador`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `calificaciones`
--
ALTER TABLE `calificaciones`
  ADD CONSTRAINT `fk_calificaciones_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_calificaciones_entrega` FOREIGN KEY (`entrega_id`) REFERENCES `entregas` (`entrega_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `entregas`
--
ALTER TABLE `entregas`
  ADD CONSTRAINT `fk_entregas_actividad` FOREIGN KEY (`actividad_id`) REFERENCES `actividades` (`actividad_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_entregas_alumno` FOREIGN KEY (`matricula`) REFERENCES `alumnos` (`matricula`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `grupos`
--
ALTER TABLE `grupos`
  ADD CONSTRAINT `fk_grupos_nivel` FOREIGN KEY (`id_nivel`) REFERENCES `niveles` (`id_nivel`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `grupos_academicos`
--
ALTER TABLE `grupos_academicos`
  ADD CONSTRAINT `fk_ga_carrera` FOREIGN KEY (`id_carrera`) REFERENCES `carreras` (`id_carrera`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `material`
--
ALTER TABLE `material`
  ADD CONSTRAINT `fk_material_actividad` FOREIGN KEY (`actividad_id`) REFERENCES `actividades` (`actividad_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_material_tema` FOREIGN KEY (`tema_id`) REFERENCES `temas` (`tema_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `registros`
--
ALTER TABLE `registros`
  ADD CONSTRAINT `fk_registros_calificacion` FOREIGN KEY (`calificacion_id`) REFERENCES `calificaciones` (`calificacion_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `sesiones_asistencia`
--
ALTER TABLE `sesiones_asistencia`
  ADD CONSTRAINT `fk_sesion_asignacion_docente` FOREIGN KEY (`id_asignacion_docente`) REFERENCES `asignaciones_docente` (`id_asignacion_docente`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `temas`
--
ALTER TABLE `temas`
  ADD CONSTRAINT `fk_temas_asignacion_docente` FOREIGN KEY (`id_asignacion_docente`) REFERENCES `asignaciones_docente` (`id_asignacion_docente`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
