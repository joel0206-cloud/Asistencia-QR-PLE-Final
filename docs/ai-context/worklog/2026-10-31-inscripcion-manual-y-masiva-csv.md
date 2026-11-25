# Bitácora de Intervención: Inscripción Manual y Carga Masiva CSV en Asignaciones Académicas

**Fecha:** 2026-10-31  
**Alcance:** Módulo de Asignaciones Académicas (`coordinador/asignaciones/`) y sección integrada de asignaciones en Gestión Docente (`coordinador/docentes/SeccionAsignaciones.php`, `AltaDocentes.php`).  
**Arquitectura:** Modularización de componentes PHP, CSS y JavaScript autorizada en Sección 16.1.

---

## 1. Verificación Previa y Diagnóstico

1. **Revisión del esquema de base de datos MySQL:**
   - Tabla `alumnos`: Matrícula (`matricula`), nombre, apellidos, grupo de procedencia (`grupo_academico`), teléfono, estado.
   - Correo institucional virtual generado como `[matricula]@itsjc.edu.mx`.
   - Restricción de unicidad activa comprobada: `UNIQUE KEY uq_alumno_asignacion_activa (matricula, asignacion_activa)`.
   - Cero pérdida de datos: no se alteraron tablas, columnas ni índices.

2. **Reutilización de motor transaccional:**
   - Se preservó y reutilizó `inscribirAlumnos()` de `CrudAsignaciones.php` para ambas modalidades de inscripción, garantizando transacciones ACID con `beginTransaction()` y `commit()` / `rollBack()`.

---

## 2. Archivos Creados (Arquitectura Modular)

### PHP (`coordinador/asignaciones/`)
1. **`PlantillaInscripcionCsv.php`**:
   - Generación dinámica de plantilla CSV con cabecera de 3 líneas (`GRUPO`, `DOCENTE`, `CONTACTO DOCENTE`), 1 línea en blanco y 4 columnas (`MATRICULA`, `NOMBRE COMPLETO`, `GRUPO DE PROCEDENCIA`, `TELEFONO DEL ALUMNO`).
   - Sin campos no autorizados (sin nivel, sin periodo, sin correo institucional, sin filas de ejemplo).
   - Codificación UTF-8 con marca BOM (`\xEF\xBB\xBF`) y protección contra inyección CSV.
2. **`ValidacionesInscripcion.php`**:
   - Servicios compartidos de validación: existencia del alumno, estado activo y comprobación de asignación activa (`fecha_fin IS NULL`).
3. **`InscripcionCsv.php`**:
   - Lectura de archivos CSV (hasta 2 MB), comprobación de delimitadores (coma/punto y coma), validación de encabezados institucionales.
   - Clasificación por filas con badges: `VÁLIDO`, `DUPLICADO`, `ASIGNACIÓN ACTIVA`, `NO ENCONTRADO`, `INACTIVO`, `DATOS DIFERENTES`, `ERROR`.
   - Detección de discrepancias en nombre o teléfono con aviso informativo no bloqueante.
4. **`InscripcionManual.php`**:
   - Búsqueda reactiva por matrícula, nombre completo o correo virtual institucional (`[matricula]@itsjc.edu.mx`).
   - Exclusión automática de alumnos que ya poseen una asignación activa (`fecha_fin IS NULL`).
5. **`ModalInscripcionAlumnos.php`**:
   - Componente de interfaz de usuario reutilizable para el modal `#modalAlumnos`, compartido por la vista independiente de Asignaciones y la vista integrada en Gestión Docente.

### JavaScript (`assets/js/coordinador/`)
1. **`asignaciones-modal-alumnos.js`**: Ciclo de vida del modal, carga vía AJAX de información del grupo y alumnos inscritos, acciones de baja y transferencia, y navegación de sub-pestañas.
2. **`asignaciones-inscripcion-manual.js`**: Búsqueda en vivo con debounce (300 ms), casilla para seleccionar todos los visibles, contador reactivo de selección e inscripción directa vía AJAX.
3. **`asignaciones-inscripcion-csv.js`**: Descarga dinámica de plantilla, arrastrar y soltar / selector de archivo, vista previa con chips estadísticos y tabla clasificada, y confirmación de importación en lote.

### CSS (`assets/css/coordinador/`)
1. **`asignaciones-modal-alumnos.css`**: Estilos de sub-pestañas (`nav-subtabs`), buscador, badges de clasificación, zona de arrastrar y soltar (`csv-dropzone`), barra de progreso y tabla de vista previa.

---

## 3. Archivos Modificados

1. **`coordinador/asignaciones/Index.php`**:
   - Inclusión de los nuevos módulos PHP.
   - Endpoint de descarga de plantilla CSV (`?descargar_plantilla_csv=1&id_asignacion=X`).
   - Enlace a la hoja de estilos `asignaciones-modal-alumnos.css`.
   - Reemplazo del modal estático por `require 'ModalInscripcionAlumnos.php'`.
   - Inclusión de los nuevos archivos JavaScript.
2. **`coordinador/asignaciones/Procesar.php`**:
   - Controladores para `validar_csv_alumnos`, `inscribir_alumnos_manual` e `inscribir_alumnos_csv` devolviendo JSON estructurado para peticiones AJAX.
3. **`coordinador/docentes/SeccionAsignaciones.php`**:
   - Reemplazo del modal incrustado por el componente reutilizable `ModalInscripcionAlumnos.php`.
4. **`coordinador/docentes/AltaDocentes.php`**:
   - Enlace a `asignaciones-modal-alumnos.css` y carga de los 3 nuevos scripts JS para soporte integral del modal en la pestaña Asignaciones Académicas.
5. **`assets/js/coordinador/asignaciones.js`**:
   - Retiro de listeners duplicados sobre `.btn-alumnos-grupo`, delegando la gestión al módulo especializado.

---

## 4. Pruebas Realizadas

- **Sintaxis PHP y JavaScript:**
  - `php -l` ejecutado en todos los archivos PHP modificados y nuevos (0 errores de sintaxis).
  - `node -c` ejecutado en todos los archivos JS (0 errores de sintaxis).
- **Prueba Unitaria e Integración (`test_modular_inscripciones.php`):**
  - Plantilla CSV: Generación verificada con BOM UTF-8, 3 filas de encabezado institucional, 1 línea vacía y 4 columnas (`MATRICULA`, `NOMBRE COMPLETO`, `GRUPO DE PROCEDENCIA`, `TELEFONO DEL ALUMNO`).
  - Buscador Manual: Verificado con búsqueda vacía, por matrícula existente y por correo institucional virtual.
  - Validador CSV: Verificada clasificación de filas válidas, duplicados en archivo y alumnos inexistentes en padrón.

