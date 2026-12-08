# ASISTENCIA QR + Plataforma de Lenguas Extranjeras (PLE)

Sistema web integral para el control de asistencia mediante códigos QR y la gestión académica de la **Plataforma de Lenguas Extranjeras (PLE)** de la Coordinación de Lenguas Extranjeras (CLE) del **Instituto Tecnológico Superior de Jesús Carranza (ITSJC)**.

---

## Propósito del sistema

Centralizar en una sola plataforma web la administración escolar del CLE, el pase de lista en aula mediante escaneo de códigos QR y el seguimiento académico continuo de los estudiantes en su curso de inglés (materiales didácticos, actividades, entregas, calificaciones, actas e historial por periodo).

---

## Portales y roles (RBAC)

El acceso está controlado por sesiones endurecidas y control de acceso basado en roles (`roles`):

- **Coordinador (`coordinador/` — Rol 1):**
  - Gestión de alumnos (alta manual, edición, importación masiva CSV, fotografía de perfil optimizada a WebP y generación de credencial/código QR).
  - Administración de docentes, carreras, grupos académicos, niveles (`A1-1` a `B1-5`), grupos escolares y periodos CLE (`Activo`, `Pausado`, `Cerrado`).
  - Asignación de docentes y alumnos a grupos por periodo escolar.
  - Consulta de asistencias globales y emisión/exportación de **Actas de Calificaciones** a Excel (`.xlsx`) y PDF.
- **Docente (`docentes/` y `ple_frontend/docente/` — Rol 2):**
  - Pase de lista en tiempo real mediante escáner QR con cámara (y respaldo manual por matrícula).
  - Gestión del aula PLE por grupo: temas, materiales didácticos, actividades/tareas con ponderaciones, entregas tardías y prórrogas individuales por alumno.
  - Evaluación de entregas con bitácora de auditoría de calificaciones (`registros`), actas por grupo e historial de cursos de periodos cerrados.
- **Estudiante (`estudiante/` y `ple_frontend/alumno/` — Rol 3):**
  - Activación de cuenta institucional, visualización de ficha personal y código QR.
  - Consulta de historial de asistencias, materiales de clase y entrega de actividades en la PLE.
- **Acceso público de matrícula (`matricula.php`):**
  - Consulta rápida del código QR estudiantil mediante matrícula, aislada de los portales autenticados.

---

## Arquitectura y stack tecnológico

- **Backend:** PHP 8.0+ (recomendado **PHP 8.2+**) con PDO y consultas preparadas (`ATTR_EMULATE_PREPARES => false`), tokens CSRF, patrón Post/Redirect/Get (PRG) y validación estricta de sesiones por rol.
- **Base de datos:** MySQL 8.0+ / MariaDB 10.6+ con codificación `utf8mb4` (`utf8mb4_unicode_ci`) y zona horaria sincronizada a `America/Mexico_City` (`-06:00`).
- **Frontend:** HTML5 semántico, CSS3 modular con soporte para **Modo Claro / Modo Oscuro** y diseño responsivo móvil/tablet, más JavaScript Vanilla.
- **Dependencias (`composer.json`):** `phpoffice/phpspreadsheet` (`^5.11`) para la generación nativa de reportes y actas en Excel (`.xlsx`).
- **Almacenamiento unificado (`uploads/`):** Todas las cargas de archivos del sistema se concentran bajo un único punto de escritura configurado en `config/rutas_uploads.php` (`uploads/alumnos/`, `uploads/materiales/`, `uploads/entregas/`) y protegido contra listado y ejecución de scripts mediante `uploads/.htaccess`.

---

## Estructura general del proyecto

```text
Asistencia-QR/
├── assets/                 # Recursos estáticos (CSS, JS, fuentes e imágenes institucionales)
├── config/                 # Conexión PDO, rutas de carga, inicialización y utilidades base
├── coordinador/            # Portal del Coordinador (catálogos, asignaciones, asistencias y actas)
├── database/               # Script único oficial de instalación limpia (instalacion_limpia_asistencia_ple.sql)
├── docs/                   # Documentación técnica, navegación e instalación/despliegue
├── docentes/               # Portal del Docente (escáner QR, sesiones de asistencia y menú)
├── estudiante/             # Portal del Estudiante (información personal, QR y asistencias)
├── includes/               # Helpers compartidos (seguridad, CSRF, notificaciones flash, menú RBAC)
├── ple_backend/            # Controladores y lógica de negocio del módulo PLE
├── ple_frontend/           # Vistas y estilos propios del aula virtual PLE (Docente y Alumno)
├── uploads/                # Punto único de almacenamiento de archivos subidos (protegido con .htaccess)
├── composer.json           # Dependencias PHP administradas con Composer
├── index.php               # Pantalla principal de acceso
├── login.php               # Inicio de sesión unificado por rol
├── matricula.php           # Consulta pública de QR por matrícula
├── activar_cuenta.php      # Activación inicial de cuenta para estudiantes
└── menu.php                # Navegación lateral universal RBAC (Coordinador / Docente)
```

---

## Documentación de entrega

- **[Guía de Instalación y Despliegue](docs/GUIA_INSTALACION_DESPLIEGUE.md):** Requisitos del servidor, instalación de Composer, configuración de `config/conexion.php`, importación del script único `database/instalacion_limpia_asistencia_ple.sql`, permisos de `uploads/` y creación del coordinador inicial.
- **[Estándar de Navegación del Sistema](docs/NAVEGACION_ESTANDAR.md):** Reglas de arquitectura e integración del menú universal RBAC y navegación por portal.
