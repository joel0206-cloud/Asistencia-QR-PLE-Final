# Navegación modular y compatibilidad — fase 1

Fecha: 2026-11-06.
Estado: correcciones aplicadas; revisión visual y aceptación del usuario pendientes.

## Autorización y preservación

El usuario autorizó la fase 1 del plan de navegación de Coordinador y Docente.
La migración de Gestión de Docentes a Index.php requiere autorización posterior.
Alumno y Jefatura siguen como propuestas de desarrollo futuro.

Se consultaron PROJECT.md, ROADMAP.md, CURRENT_STATE.md, las decisiones y la
bitácora pertinentes, además de las skills locales php-mysql-review,
exportaciones-reportes y accidental-data-loss-prevention. Se intentó revisión
visual siguiendo la skill Computer Use.

Al inicio había 49 entradas de archivos versionados con cambios locales, sin
cambios staged, y las carpetas docentes/grupos/ y docentes/perfil/ sin seguimiento.
La eliminación de docentes/procesos/ProcesarAsistencia.php ya existía; esta fase
no eliminó archivos. Se preservaron los cambios de diseño, iconos, contadores,
filtros, mensajes, autenticación y navegación anteriores.

Durante el trabajo se observó una modificación simultánea del bloque Limpiar
en busqueda_automatica.js. Se conservó y se integró una opción explícita para
mantener el identificador del recurso. Ese bloque de limpieza no se atribuye
íntegramente a esta intervención.

La memoria docs/ai-context/ está ignorada por Git, confirmado con git check-ignore.
Se actualiza localmente sin cambiar .gitignore. No hubo commit, despliegue,
migración de esquema ni escritura de registros MySQL.

## Inventario comprobado

| Clasificación | Rutas / archivos | Comportamiento |
|---|---|---|
| Vistas Coordinador | PanelCoordinador.php; docentes/AltaDocentes.php; alumnos/Index.php e ImportarAlumnos.php; asignaciones, carreras, grupos, niveles y periodos/Index.php | Puntos de entrada protegidos; migas en submódulos. Inicio puede no tenerlas. |
| Vistas Docente | panel_docente.php, grupos/Index.php, grupos/DetalleGrupo.php, perfil/Index.php | Guardan rol docente; grupos y alumnos limitados a sus asignaciones. |
| Compatibilidad Docente | MisGrupos.php, DetalleGrupo.php, Perfil.php de la raíz docente | Redirección 301 existente con query string intacto. GET y HEAD comprobados. |
| Compatibilidad Coordinador | grupos/AltaGrupos.php y niveles/AltaNiveles.php | Inclusión de Index.php, conservada. GET renderizado sin redirección. |
| Componentes visuales | menús, Cabecera/Pie docentes, formularios/directorio/modales/SeccionAsignaciones de Gestión de Docentes, ModalInscripcionAlumnos | Inclusiones protegidas; acceso directo a los 11 componentes ensayados responde 404 con rol válido. |
| Procesos | Crear/Editar/Estado de los catálogos, alumnos/Baja.php, asignaciones/Procesar.php y POST de los controladores principales | Guardias antes de la operación. Se probaron POST denegados, sin ejecutar altas ni cambios. Algunos archivos combinan proceso POST con formulario incluido. |
| Consultas y utilidades | Consultas*, Crud*, FuncionesDocentes, ImportacionDocentes, ArchivosDocentes, InscripcionCsv/Manual, ValidacionesInscripcion | Bibliotecas de funciones llamadas por controladores; no confundir su existencia con endpoints funcionales. |
| Descargas | Exportador* y PlantillaInscripcionCsv, despachados por controladores | Se conservaron parámetros y guardias; se ensayó denegación de solicitudes de exportación/API. No se revalidaron formatos descargados. |
| Destino provisional | estudiante/mi_informacion.php | Se conserva; corrección mínima de consulta para permitir su renderizado con alumno activo. |
| Futuro | docentes/clases/ y jefatura/ | Propuestas; no se crearon vistas ni enlaces a archivos inexistentes. |

## Cambios de esta intervención

1. coordinador/menu.php y docentes/menu.php: etiqueta común
   `aria-label="Navegación principal"`, manteniendo listas y estilos.
2. docentes/ConsultasDocente.php: parámetros distintos en las cuatro consultas
   de búsqueda. Antes fallaban con HY093 al reutilizar el mismo parámetro bajo
   PDO nativo. No se modificaron criterios de autorización ni datos.
3. docentes/grupos/DetalleGrupo.php: acción de búsqueda que conserva `id`.
   Archivo nuevo sin seguimiento que ya existía antes de la intervención.
4. assets/js/docente/global/panel_docente.js: renovar el contenedor del listado
   completo para alternar entre tabla y estado vacío; declarar `id` persistente.
5. assets/js/compartido/busqueda_automatica.js: conservar el fragmento de la
   pestaña al buscar/paginar dentro de la misma vista; respetar fragmentos
   explícitos y destinos distintos; restaurar los parámetros de identidad que
   el módulo declare al limpiar.
6. assets/js/coordinador/alta_docentes.js: foco de pestaña mediante tabindex y
   navegación con flechas izquierda/derecha, Inicio y Fin. Se conservó la lógica
   previa de pestañas, migas, menú, historial y limpieza de resultados sensibles.
7. estudiante/mi_informacion.php: `c.nombre AS nombre_carrera`. La referencia
   anterior a c.nombre_carrera falló con 42S22 en la base activa e impedía abrir
   el destino provisional. Es una corrección del destino existente, sin nuevo
   módulo, esquema ni cambio de permisos.
8. Documentación: PROJECT.md, ROADMAP.md y esta bitácora.

Las migas semánticas, la separación entre sección activa/página actual, las
guardias y las rutas modulares ya estaban presentes. Se verificaron y
preservaron; no se presentan como funcionalidades creadas en esta fase.

## Pruebas ejecutadas

| Comprobación | Resultado y alcance |
|---|---|
| PHP | php -l en 34 archivos PHP modificados o sin seguimiento: aprobado. Incluye trabajo preexistente. |
| JavaScript | node --check en 8 archivos JavaScript modificados: aprobado. Incluye trabajo preexistente. |
| Integridad del diff | git diff --check aprobado. Sin espacios sobrantes en los tres PHP sin seguimiento y los tres documentos revisados. Índice Git sin cambios staged. |
| HTTP y rutas locales | 730 aserciones aprobadas, 0 fallidas en la ejecución final. Servidor PHP temporal en loopback, sesiones sintéticas y PDO con transacción READ ONLY + ROLLBACK por petición. El servidor se cerró al finalizar. |
| Vistas y recursos | Renderizado de 11 vistas/accesos Coordinador y 4 Docente; 60 destinos locales únicos resueltos a archivos existentes. Se comprobó existencia/contenido de CSS/JS, no su carga visual en navegador. |
| Acceso | GET HTML de rol incorrecto redirige al panel establecido; POST y JSON son denegados con 403. Sesiones ausentes o con rol inválido redirigen a login. Roles 1, 2 y 3 ensayados en los controladores del alcance. |
| Compatibilidad | Los tres accesos antiguos docentes mantienen id, búsqueda, página y nivel con GET/HEAD. Los delegadores de Grupos/Niveles renderizan sus vistas. |
| Recurso docente | Grupo propio accesible; ajeno, inexistente o id inválido devuelven 404 genérico sin tabla ni datos de detalle. El nombre solo se obtiene tras la restricción de pertenencia. |
| Búsquedas SQL | Las cuatro consultas antes fallidas pasan con PDO nativo y búsqueda no vacía. También se renderizaron resultados vacíos y página fuera de rango, sin escrituras. |
| Pestañas JS | 105 aserciones en Node VM con DOM/historial simulados: cuatro fragmentos, recarga simulada, tab=asignaciones, clics, atrás/adelante, hashchange, menú/miga, teclado y eliminación de tarjetas al cambiar o recuperar BFCache. |
| Búsqueda AJAX | 13 aserciones en Node VM con DOM/fetch simulados: fragmentos, paginación, destino distinto, tabla/estado vacío, foco y Limpiar conservando id. |
| Escape | Cabecera real con miga sintética que contiene etiquetas, comillas y ampersand: salida escapada, sin sesión persistida ni datos reales. |
| Mensajes de servidor | Revisión estática de unset de credenciales/resultados tras su lectura y de retornos PRG. No se hicieron operaciones de escritura ni altas reales. |

La primera ejecución HTTP tuvo un fallo en el destino del alumno; se corrigió
la consulta y se repitió con resultado aprobado. La primera simulación AJAX
detectó la eliminación de id en el cambio simultáneo de Limpiar; se integró la
protección explícita y pasó la repetición. Un ensayo de escape tuvo un error de
permisos al abrir sesión en disco; se repitió con sesión en memoria, sin avisos.

Las aserciones HTTP incluyen comprobaciones repetidas por vista y rol; no son
730 escenarios de navegador independientes. Las sesiones sintéticas prueban
las guardias y el renderizado, no el formulario de autenticación real.

## Base activa y roles futuros

Se consultó únicamente el catálogo de roles y datos necesarios para las
comprobaciones, dentro de transacciones de solo lectura. La base activa tiene
1 Coordinador, 2 Docente, 3 Alumno y 4 Jefatura. El SQL guardado contiene solo
los dos primeros. No se guardan aquí nombres, matrículas, contraseñas ni tokens.

La existencia del rol Jefatura no prueba la existencia de su portal. No se
agregaron rutas ni redirecciones de ese rol. Su alcance por carrera y recurso
debe definirse en una fase autorizada. El portal completo del alumno también
sigue pendiente; solo se mantuvo operativo su destino provisional.

## Pendientes y límite de fase

- Computer Use no pudo conectar al canal nativo y el host de navegador tampoco
  estuvo disponible. Quedan pendientes teclado y foco reales, lector de pantalla,
  móvil, escritorio, temas claro/oscuro y carga de recursos observada en navegador.
- Probar el flujo completo con cuentas de prueba e inicio/cierre de sesión real.
- No se ensayaron escrituras, PRG de altas ni descargas autenticadas CSV/XLSX/PDF
  en esta fase. Tras la migración, hacerlo exclusivamente en base de pruebas
  autorizada y manteniendo CSRF y consumo único de mensajes.
- Los tres archivos existentes bajo docentes/grupos/ y docentes/perfil/ siguen
  sin seguimiento: incluirlos en cualquier entrega posterior. Esta fase no hace
  git add, commit ni despliegue.
- Detenerse para revisión del usuario. La fase 2 no se inició y
  coordinador/docentes/Index.php no fue creado.
