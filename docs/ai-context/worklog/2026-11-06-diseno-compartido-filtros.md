# Diseño compartido de barras de filtros

Fecha: 2026-11-06. Autorización: aplicar en los paneles el diseño de la captura
del directorio de Alumnos. No incluye la migración pendiente de Gestión de Docentes.

Se preservaron los cambios locales existentes. Se consultaron la memoria del
proyecto, el roadmap, CURRENT_STATE, ADR-002 y las skills exportaciones-reportes
y php-mysql-review.

## Implementación

- Nuevo assets/css/compartido/filtros.css: contenedor compacto, campos alineados,
  selectores con flecha, botones Limpiar y exportaciones con estilo común,
  colores de tema y foco accesible. Sin desplazamientos animados en los botones.
- assets/css/compartido/mobile.css: reglas compartidas para tablet y móvil,
  ajuste de filas y controles táctiles de al menos 44 px.
- Integración de filter-toolbar en 11 barras: Alumnos, Grupos, Niveles, Carreras,
  Periodos, Asignaciones, Directorio de Docentes, Asignaciones dentro de Docentes,
  buscador del modal de inscripción, Mis grupos y Detalle de grupo del Docente.
- Limpiar permanece visible desde la primera carga; se unificaron texto e icono.
  Se agregó la etiqueta Exportar a los grupos que ya tenían descargas reales.
- Se conservaron nombres, identificadores, parámetros, destinos, filtros,
  consultas y exportadores. Carreras conserva su acción Nueva Carrera; Docente
  conserva Buscar/Aplicar filtros. No se agregaron exportaciones inexistentes.

## Archivos

Creado: assets/css/compartido/filtros.css.

Modificados: assets/css/compartido/mobile.css; coordinador/alumnos/Index.php;
coordinador/grupos/Index.php; coordinador/niveles/Index.php;
coordinador/carreras/Index.php; coordinador/periodos/Index.php;
coordinador/asignaciones/Index.php;
coordinador/asignaciones/ModalInscripcionAlumnos.php;
coordinador/docentes/AltaDocentes.php;
coordinador/docentes/DirectorioDocentes.php;
coordinador/docentes/SeccionAsignaciones.php; docentes/Cabecera.php;
docentes/grupos/Index.php; docentes/grupos/DetalleGrupo.php.

El CSS se enlaza con obtenerVersionRecurso, después de los estilos del módulo
y antes de mobile.css, desde ocho cabeceras. Se actualizaron PROJECT.md y ROADMAP.md.

## Comprobaciones y límites

- php -l aprobado en los 13 PHP de esta intervención.
- Análisis sintáctico con tinycss2 de filtros.css y mobile.css: sin errores.
- git diff --check aprobado.
- Comprobada estáticamente la integración de las 11 barras y las ocho cabeceras.
- El canal nativo y el host de navegador siguen indisponibles. Pendiente revisión
  visual en escritorio, tablet y móvil, con ambos temas y foco de teclado real.
- No se modificó JavaScript, MySQL, dependencias, procesos ni formatos de descarga.
  No se ejecutaron escrituras ni se declaró una prueba funcional de exportaciones.
- Sin commit ni despliegue. La memoria está ignorada por Git; incluir el nuevo
  CSS y los archivos docentes ya sin seguimiento en una futura entrega.
