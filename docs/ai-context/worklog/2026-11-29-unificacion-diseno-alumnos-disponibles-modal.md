# Unificación Visual de Alumnos Disponibles en Modal de Asignación de Alumnos

**Fecha:** 29 de noviembre de 2026  
**Alcance:** Modal de Gestión de Alumnos del Grupo (`coordinador/asignaciones/ModalInscripcionAlumnos.php`, `assets/js/coordinador/asignaciones-inscripcion-manual.js`, `assets/css/coordinador/asignaciones-modal-alumnos.css`).

## 1. Contexto y Requerimiento
El usuario solicitó que en el modal de **Gestión de Alumnos del Grupo**, la sección inferior para seleccionar alumnos a inscribir (subpestaña "Inscripción Manual") adopte el mismo formato de tarjetas / pastillas que la sección superior donde se muestran los alumnos ya inscritos, preservando intactas todas las funcionalidades y acciones de selección múltiple, búsqueda reactiva, contador y procesamiento AJAX.

## 2. Cambios Implementados

### 2.1 Estructura del Modal (`coordinador/asignaciones/ModalInscripcionAlumnos.php`)
- Se sustituyó la tabla tradicional `<table>` por un contenedor de tarjetas fluido: `#tbodyAlumnosDisponibles.alumnos-list-scroll.alumnos-disponibles-scroll`.
- Se integró una barra superior para selección masiva accesible con el checkbox `chkTodosDisponibles` y etiqueta descriptiva (*"Seleccionar todos los alumnos disponibles"*).

### 2.2 Lógica y Renderizado Dinámico (`assets/js/coordinador/asignaciones-inscripcion-manual.js`)
- `renderizarFilas()` ahora genera tarjetas `.alumno-item-card.alumno-item-card--disponible` con la misma distribución de metadatos:
  - Checkbox interactivo a la izquierda.
  - Pastilla de matrícula.
  - Pastilla destacada de nombre con color de acento.
  - Pastilla de correo institucional.
  - Pastilla de grupo académico de procedencia.
  - Pastilla de teléfono.
  - Badge de estado `Disponible` a la derecha.
- Se preservó y optimizó la delegación de eventos:
  - Clic en cualquier área de la tarjeta o uso de teclado (`Espacio`/`Enter`) alterna la selección del alumno.
  - Las tarjetas seleccionadas reciben la clase `.selected` con realce visual y sombra de foco.
  - Se mantiene la sincronización en tiempo real con el contador `contadorSeleccionadosManual` y el botón `btnInscribirManual`.

### 2.3 Estilos y Adaptabilidad (`assets/css/coordinador/asignaciones-modal-alumnos.css`)
- Estilos para `.alumnos-disponibles-scroll`, `.alumno-item-card--disponible`, `.manual-select-all-bar`, `.chk-todos-label`.
- Estados `:hover` y `.selected` adaptados a Tema Claro y Tema Oscuro.
- Diseño responsivo adaptado para pantallas móviles.

## 3. Evolución del Diseño de Tablas y Filtro por Carrera Institucional
- Siguiendo la retroalimentación del usuario, se restauró el diseño en tabla tabular para ambas secciones (Inscritos y Disponibles) eliminando desbordamientos, puntos suspensivos (`...`) en estados y recortes de nombres de alumnos.
- Se agregó la columna institucional **CARRERA** con badges de siglas (`ISC`, `IGE`, `LMVZ`, `IGF`, `IAGR`) tanto en la tabla de alumnos inscritos como en la de disponibles.
- Se añadió el selector desplegable de carreras en la barra de herramientas manual con soporte responsivo y sincronización reactiva al escribir siglas o nombres en el buscador.

## 4. Estandarización Global de Limpieza de Filtros en Todo el Sistema
- **Lógica universal de vaciado (`assets/js/compartido/busqueda_automatica.js`):**
  - Al borrar o limpiar el texto del buscador (vía retroceso `Backspace`, selección y borrado, o clic en el icono nativo `X` de `input[type="search"]`), el sistema ahora ejecuta inmediatamente `limpiarTodosLosFiltrosYActualizar()`.
  - Esta función restablece automáticamente todos los selectores de filtro (`select`) a su opción por defecto (`selectedIndex = 0` / "Todos"), vacía los inputs, suprime de la URL todos los parámetros de filtrado y paginación (`busqueda`, `carrera`, `grupo`, `estado`, `periodo`, `nivel`, `docente`, `pagina`), y realiza una petición asíncrona inmediata que recarga el catálogo completo en la página 1.
  - Se corrigió la sintaxis de bloque huérfano en `busqueda_automatica.js` asegurando que todos los módulos (`alumnos`, `asignaciones`, `carreras`, `alta_docentes`, `grupos`, `niveles`, `periodos` y portal `docentes`) hereden de forma homogénea este comportamiento reactivo instantáneo.
- **Módulo de Asignación Manual (`assets/js/coordinador/asignaciones-inscripcion-manual.js`):**
  - Vaciado instantáneo: si el término del buscador queda vacío, se reinicia el filtro `selectCarrera` a `"Todas las carreras"`, se fija la página en 1 y se renderiza el catálogo total sin esperar retraso de debounce.
- **Módulo de Asistencia Docente (`assets/js/docente/clases.js`):**
  - Se integró el evento nativo `'search'` al buscador manual de alumnos en pases de lista para restaurar de inmediato todas las filas al pulsar la 'X'.

## 5. Verificación
- Análisis de sintaxis PHP sin errores (`php -l`).
- Validación estricta de JavaScript sin advertencias ni errores con Node.js (`node -c`).
