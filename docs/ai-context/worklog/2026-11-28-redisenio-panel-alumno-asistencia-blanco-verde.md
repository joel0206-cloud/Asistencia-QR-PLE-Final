# Rediseño del Panel del Alumno y Pase de Asistencia QR (Fondo Blanco y Verde Institucional)

**Fecha:** 28 de noviembre de 2026  
**Alcance:** Portal Estudiantil (`estudiante/mi_informacion.php`, `estudiante/asistencia/index.php`, `estudiante/menu.php`, `assets/css/estudiante/panel_estudiante.css`, `assets/css/estudiante/asistencia.css`).

## 1. Contexto y Requerimiento
El usuario solicitó:
1. Modificar el diseño del panel de alumno (`mi_informacion.php`) para que visualice su información completa en un panel/dashboard estructurado, sustituyendo la vista modal/caja antigua de 520px.
2. Adaptar la pantalla de pase de asistencia QR (`asistencia/index.php`) con fondo blanco y detalles en verde institucional, siguiendo la misma línea gráfica institucional del panel docente.

## 2. Cambios Implementados

### 2.1 Hoja de Estilos Centralizada del Estudiante (`assets/css/estudiante/panel_estudiante.css`)
- Se implementaron variables de diseño con identidad institucional ITSJC:
  - **Modo Claro:** `--student-bg-body: #f8fafc`, `--student-bg-card: #ffffff`, `--student-primary: #087a3d`, `--student-accent: #10b981`, `--student-border: #e2e8f0`, `--student-text-main: #0f172a`, `--student-text-heading: #0d2818`.
  - **Modo Oscuro:** `--student-bg-body: #0b1120`, `--student-bg-card: #131d31`, `--student-primary: #10b981`, `--student-accent: #34d399`, `--student-text-main: #f1f5f9`.
- Se diseñó el banner de cabecera institucional (`student-hero-banner`) con imagen translúcida de fachada ITSJC, escudo institucional, iniciales de avatar del alumno, nombre completo, matrícula y fecha formateada en español.
- Se crearon tarjetas de información divididas por sección: datos personales, académicos, grupo de inglés activo y métricas de asistencia.

### 2.2 Menú Estudiantil con Selector de Tema (`estudiante/menu.php`)
- Se integró el botón interactivo `#btnToggleThemeStudent` con iconos de sol/luna (`☀️` / `🌙`).
- Soporte para persistencia en `localStorage` con la clave `asistencia_qr_tema_r3_u{matricula}` y script inline en el `<head>` de las vistas para evitar parpadeos de carga (FOUC).

### 2.3 Dashboard de Alumno (`estudiante/mi_informacion.php`)
- Reestructurado a layout completo con `.student-portal-wrapper`:
  - Banner hero institucional con saludo e identificación del estudiante.
  - Alerta dinámica en tiempo real si el docente tiene una sesión de pase de lista abierta con botón de acceso directo.
  - Accesos rápidos (Pase de Asistencia QR y Mi Credencial QR).
  - Resumen visual de métricas de asistencia efectiva.
  - Tarjetas de información institucional y de carrera.
  - Tarjeta detallada del curso de inglés asignado con docente, horario y aula.

### 2.4 Pantalla de Pase de Asistencia QR (`estudiante/asistencia/index.php` y `asistencia.css`)
- Desacoplado del contenedor de login antiguo (`.login-container`).
- Fondo blanco (`#ffffff`), bordes sutiles (`#e2e8f0` / `#bce8cb`) y acentos verdes (`#087a3d`) en Modo Claro.
- Botones de activación de cámara con diseño verde institucional y sombras sutiles.
- Zona de carga de archivo QR rediseñada con borde punteado verde esmeralda.
- Tablas de historial con cabeceras en gris claro, tipografía nítida y badges redondeados de alto contraste (`Asistencia`, `Retardo`, `Falta`, `Permiso`).
- Mantiene compatibilidad total con tema oscuro y reglas responsivas en `assets/css/compartido/mobile.css`.

## 3. Verificación
- Análisis de sintaxis PHP sin errores (`php -l`).
- Comprobación de selectores CSS y compatibilidad cruzada de temas.
