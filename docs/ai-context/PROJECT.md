# Memoria general de ASISTENCIA QR

Última revisión documental: 2026-11-06.

## Propósito y alcance

ASISTENCIA QR es una aplicación web en PHP orientada a la administración de
usuarios, niveles, grupos y registros relacionados con el control de
asistencia. El nombre del proyecto y el esquema disponible indican que el
control mediante códigos QR forma parte del objetivo del sistema; el flujo QR
completo todavía no está implementado en los archivos inspeccionados.

Esta memoria describe el estado comprobable del repositorio. No sustituye la
inspección del código, de Git ni de MySQL antes de una modificación.

## Criterios de estado

- **Implementado:** existe código funcional para la responsabilidad indicada.
- **Verificado:** existe evidencia de una prueba ejecutada y registrada.
- **Parcial:** existe una parte de la interfaz o lógica, pero falta el flujo completo.
- **Pendiente:** no existe una implementación utilizable en el repositorio.

La inspección estática no equivale a una prueba funcional en navegador.

## Tecnologías comprobadas

- PHP 8.2 y HTML integrado en PHP.
- MySQL mediante PDO y consultas preparadas.
- CSS y JavaScript propios, separados bajo `assets/`.
- Sesiones PHP para autenticación, autorización y notificaciones flash.
- Exportaciones generadas en el servidor en CSV, XLSX y PDF.
- Fuente web externa de Google Fonts en las vistas que la referencian.
- No se encontraron Composer, npm, PHPUnit ni un framework PHP o JavaScript.

La estación inspeccionada utilizaba PHP 8.2.12 y MySQL 8.4.3. Estas versiones
describen el entorno observado, no una matriz formal de compatibilidad.

## Arquitectura observada

La aplicación usa una organización PHP por módulos:

- Los puntos de entrada incluyen autenticación, conexión y componentes del módulo.
- Las consultas de lectura, operaciones CRUD y exportadores se separan cuando el
  módulo está desarrollado con la arquitectura más reciente.
- Las vistas siguen conteniendo HTML y, en algunos casos, JavaScript integrado.
- Los recursos visuales e interactivos se ubican principalmente en `assets/css`
  y `assets/js`.
- MySQL es la fuente de verdad de los datos de negocio.

El árbol de trabajo contiene scripts SQL bajo `database/migrations/`, pero esta
memoria no los considera ejecutados ni sustituye una política de migraciones
versionada y validada. No se encontró una suite automatizada de pruebas
integrada al repositorio.

## Estructura principal

```text
assets/                 CSS, JavaScript e imágenes
config/                 conexión, cierre de sesión e inicialización local
coordinador/            panel y módulos administrativos
  docentes/             gestión e importación de docentes
  grupos/               gestión de grupos
  niveles/              gestión de niveles académicos
  asignaciones/         módulo presente en el árbol de trabajo
  periodos/             módulo presente en el árbol de trabajo
docentes/               panel, grupos, detalle y perfil del rol docente
  menu.php               menú centralizado del portal
  panel_docente.php      punto de entrada actual
  grupos/               Index.php y DetalleGrupo.php (consulta del docente)
  perfil/               Index.php (perfil del docente)
  clases/                ubicación reservada para el futuro módulo
estudiante/             mi_informacion.php, destino provisional del alumno
includes/               autenticación y notificaciones compartidas
database/               volcado SQL y scripts de migración presentes
docs/ai-context/        memoria compartida versionable
```

## Estado verificado de los módulos

| Área | Estado del código | Evidencia y límites |
|---|---|---|
| Inicio de sesión | Implementado | Se inspeccionó autenticación por correo, sesión, estado y rol. Falta prueba de navegador documentada. |
| Autorización | Implementado | Existen protecciones separadas para coordinador y docente. No se ejecutó una matriz completa de permisos. |
| Panel coordinador | Implementado | Contiene métricas y navegación. Varias opciones siguen siendo enlaces sin destino funcional. |
| Docentes | Implementado | Incluye alta, edición, activación/desactivación, importación, búsqueda, filtro y exportaciones. Sus cambios pendientes deben preservarse. |
| Exportaciones de docentes | Verificado parcialmente | XLSX y PDF fueron validados estructural y visualmente el 2026-10-18; la descarga autenticada en navegador quedó pendiente. |
| Niveles | Implementado | Incluye CRUD, estado, búsqueda, filtro y exportaciones. |
| Exportaciones de niveles | Verificado parcialmente | XLSX y PDF fueron validados estructural y visualmente el 2026-10-18; la descarga autenticada en navegador quedó pendiente. |
| Grupos | Implementado | Incluye CRUD, búsqueda, filtros y exportaciones. No se documentó una prueba integral reciente. |
| Panel docente | Implementado en su primera fase | Inicio, Mis grupos, Detalle de grupo y Perfil tienen vistas y consultas restringidas al docente. Faltan pruebas autenticadas en navegador y los flujos de asistencia, historial y reportes. |
| Clases | Pendiente | El módulo se reserva en `docentes/clases/`, con futuro punto de entrada `Index.php`; no existe `docentes/clases.php`. |
| Asignaciones | Implementado en árbol de trabajo | Existen vista, consultas, CRUD, proceso y exportador en `coordinador/asignaciones/`. Esta revisión documental no ejecutó sus flujos. |
| Periodos escolares | Implementado | Incluye CRUD, fechas, búsqueda, filtros, inmutabilidad de cerrados, confirmación de reapertura, exportaciones y homologación ADR-002 con 24 aserciones verificadas. |
| Procesamiento de asistencia | Pendiente | No existe un flujo funcional de asistencia comprobado. El archivo heredado `procesos/ProcesarAsistencia.php` figura eliminado en el estado de Git actual. |
| Sesiones y lectura QR | Pendiente | El esquema tiene tablas relacionadas, pero no se encontró el flujo completo en el código. |
| Reportes generales | Pendiente | La navegación contiene enlaces sin destino funcional. |
| Configuración administrativa | Pendiente | La navegación contiene enlaces sin destino funcional. |

### Correcciones localizadas de la fase 2 — 2026-10-22

- La confirmación de estado de Grupos dejó de interpretar el nombre del grupo
  como HTML y ahora lo inserta como texto en el DOM.
- La edición de Alumnos dejó de actualizar la columna `estado`; la activación y
  desactivación permanecen en su flujo específico.
- La interfaz de importación de Docentes quedó alineada con sus identificadores
  JavaScript y anuncia únicamente los formatos CSV/TXT que procesa realmente.
- El alta individual y la importación de Docentes conservan sus resultados
  sensibles en la sesión solo hasta el primer GET posterior y completan el
  patrón POST/Redirect/Get.
- Estas correcciones superaron revisión estática, `php -l` y comprobación de
  sintaxis JavaScript. La prueba funcional autenticada continúa pendiente por
  falta de MySQL disponible.
- La contradicción entre el volcado SQL, el README y el inicializador permanece
  pendiente de una decisión: debe definirse si el SQL actual es un respaldo con
  datos o si se incorporará un esquema limpio para instalaciones nuevas. No se
  modificaron cuentas, hashes ni datos del volcado.

### Correcciones residuales de la fase 2.2 — 2026-10-22

- La confirmación de activación o desactivación de Docentes construye el nombre
  y el número con nodos de texto; los datos ya no se interpretan como HTML.
- La importación distingue éxito, resultado parcial, archivo sin datos, ausencia
  de filas válidas, registros ya existentes y fallo de persistencia sin mostrar
  éxito cuando no se creó ningún docente.
- Solo se descarta la cabecera CSV/TXT publicada por la plantilla oficial. Los
  identificadores `ID-001` y `DOCENTE01` se conservan como datos.
- El alta individual y la importación comparten la misma regla de validación del
  número de docente. El selector y el arrastre validan extensión y límite de
  5 MB antes de habilitar la importación, sin sustituir las validaciones PHP.
- El resumen central usa las notificaciones flash existentes y el detalle por
  fila permanece en el resultado de sesión de consumo único después del PRG.
- Se ejecutaron comprobaciones sintácticas, pruebas puras y pruebas del
  procesador con SQLite temporal en memoria. La validación autenticada en
  navegador y la compatibilidad funcional con MySQL continúan pendientes; no
  había servicio MySQL ni puerto 3306 disponible durante esta intervención.

### Validación funcional de la fase 2.3 — 2026-10-22

- Se verificó el entorno de ejecución: PHP 8.2.35 en CLI/servidor integrado y
  MySQL 8.4.3 activo en puerto 3306.
- Se inspeccionó la configuración de base de datos (`config/conexion.php`): apunta a
  `control_asistencia_ingles` (base de datos principal con registros reales de usuarios,
  alumnos, niveles, grupos y carreras). No existe base de datos de pruebas configurada.
- En cumplimiento estricto de las reglas de preservación y protección de datos, no se
  realizó ninguna escritura sobre la base de datos principal.
- Se ejecutaron 25 comprobaciones funcionales no destructivas:
  * Control de acceso y redirección (HTTP 302) para usuarios no autenticados o con rol no autorizado (8 aserciones).
  * Rechazo temprano de peticiones POST con CSRF ausente o inválido sin interactuar con BD (2 aserciones).
  * Rechazo inmediato de archivos mayores de 5 MB y orientación/rechazo de formatos no compatibles (.xlsx, .pdf, .exe) sin tocar BD (4 aserciones).
  * Ciclo PRG con consumo único de credenciales provisionales, consumo único de reportes masivos de importación y ciclo de mensajes flash estándar (11 aserciones).
- Con autorización del usuario, se inicializó la base de pruebas `control_asistencia_ingles_test`
  con las tablas InnoDB `roles` y `usuarios`, catálogo base y cuenta de coordinador ficticia.
- Se ejecutaron 29 pruebas de integración por CLI contra MySQL en `control_asistencia_ingles_test` (altas,
  hashes, credenciales provisionales, duplicados, validaciones, importaciones masivas válidas/parciales/inválidas,
  claves foráneas y persistencia parcial), resultando el 100% aprobadas.
- Se eliminaron los 4 registros temporales de prueba `TEST-DOC-*`, preservando al coordinador de pruebas.
- Se verificó y confirmó que la base principal `control_asistencia_ingles` permanece 100% INTACTA.

### Validación funcional HTTP y web (Fase 2.3.1) — 2026-10-22

- Se implementó la conmutación segura en `config/conexion.php` mediante `$db = getenv('DB_NAME') ?: 'control_asistencia_ingles';`. Se comprobó que la conexión predeterminada (sin variable) sigue conectando a `control_asistencia_ingles` y que el servidor habitual en puerto 8000 (PID 21212) permaneció intacto.
- Se ejecutó un servidor secundario en el puerto 8001 configurado exclusivamente con `DB_NAME=control_asistencia_ingles_test`.
- Se ejecutaron 26 aserciones de pruebas funcionales HTTP sobre los 10 casos autorizados:
  * Inicio de sesión de coordinador ficticio con CSRF y redirección 302 hacia `PanelCoordinador.php`.
  * Guardias de autenticación y rol bloqueando accesos no autorizados a `AltaDocentes.php` con 302 y admitiendo sesión válida con 200 OK.
  * Alta individual con patrón PRG (HTTP 303), redirección a `#individual` y persistencia en MySQL.
  * Rechazo de duplicados de número de docente y correo con mensajes descriptivos en la interfaz.
  * Rechazo estricto ante tokens CSRF inválidos.
  * Importación multipart CSV válida, vacía y parcial, confirmando inserción selectiva de filas válidas y omisión de filas inválidas.
  * Patrón PRG verificado en todas las peticiones POST de escritura (códigos 302/303).
  * Consumo único de credenciales provisionales y reportes de importación (destruidos tras el primer GET).
  * Renderizado de notificaciones flash estándar y avisos específicos por fila.
  * Ausencia de errores, advertencias PHP o trazas SQL en el HTML.
- Se eliminaron estrictamente los identificadores creados (`TEST-WEB-001`, `TEST-WEB-010`, `TEST-WEB-011`, `TEST-WEB-020`) previa verificación de la base activa.
- Se verificó que la base de datos principal `control_asistencia_ingles` permaneció 100% INTACTA.
- Se cerró el servidor secundario en puerto 8001.
- Las pruebas en navegador automatizado permanecen pendientes de verificación manual en navegador local debido a restricciones de red del entorno (descarga del driver Playwright 404).


## Esquema MySQL observado

En una consulta de solo lectura se observaron estas tablas:

- `roles`, `usuarios`.
- `niveles`, `grupos`.
- `alumnos`, `carreras`, `periodos_escolares`.
- `asignaciones_alumno`, `asignaciones_docente`.
- `sesiones_asistencia`, `asistencias`.

La existencia de una tabla no significa que su módulo web esté implementado.
La documentación no debe guardar credenciales, hashes, tokens ni datos personales.

## Reglas técnicas vigentes

### Navegación modular — fase 1, 2026-11-06

- Aplicada la primera fase autorizada de navegación de Coordinador y Docente;
  la validación visual en navegador sigue pendiente. Evidencia y archivos en
  [la bitácora de la fase](worklog/2026-11-06-navegacion-modular-fase-1.md).
- Las dos barras laterales usan `nav` con `aria-label="Navegación principal"`.
  Las migas conservan sus clases, `ol`, separadores decorativos y la última
  miga con `aria-current="page"`. En Detalle de grupo, Mis grupos sigue como
  sección resaltada sin declarar que su enlace sea la página actual.
- Las rutas vigentes son `docentes/panel_docente.php`,
  `docentes/grupos/Index.php`, `docentes/grupos/DetalleGrupo.php` y
  `docentes/perfil/Index.php`. Los tres accesos antiguos de la raíz docente
  conservan sus redirecciones 301 y los parámetros. `AltaGrupos.php` y
  `AltaNiveles.php` siguen delegando a su `Index.php`.
- Gestión de Docentes permanece en `coordinador/docentes/AltaDocentes.php`.
  La migración a `Index.php` requiere revisión y autorización posterior.
  Se conservan las cuatro pestañas y la compatibilidad de `tab=asignaciones`.
- Las búsquedas docentes usan parámetros PDO independientes con preparación
  nativa; Limpiar conserva el identificador del grupo. Los listados actualizan
  tanto tablas como estados vacíos, y las búsquedas conservan el fragmento de
  pestaña en la URL.
- Las pruebas HTTP usaron sesiones sintéticas y MySQL en transacciones de solo
  lectura. No sustituyen una prueba de inicio de sesión real ni de interfaz.

### Alumno y Jefatura — observación y propuesta

- El volcado guardado `database/control_asistencia_ingles.sql` contiene los
  roles 1 Coordinador y 2 Docente. No representa por sí solo el catálogo activo.
- Consulta de solo lectura a la base activa el 2026-11-06: 1 Coordinador,
  2 Docente, 3 Alumno y 4 Jefatura. Son identificadores observados; esta fase no
  creó ni modificó roles.
- `estudiante/mi_informacion.php` continúa como destino provisional protegido.
  Se corrigió únicamente su referencia al nombre de carrera para que utilice
  la columna real `carreras.nombre`, conservando el alias esperado por la vista.
  No se desarrolló un nuevo portal del alumno.
- `jefatura/` es una propuesta: no existe el portal ni se agregaron vistas,
  guardias o redirecciones. Antes de implementarlo deben definirse el alcance
  por carrera y los permisos por recurso. La existencia del rol 4 en MySQL no
  equivale a tener un portal implementado.

### Prácticas de mantenimiento

Las barras de filtros actuales comparten `assets/css/compartido/filtros.css`
y la clase `filter-toolbar`, con adaptación en `mobile.css` (2026-11-06).
Integración en 11 barras de Coordinador/Docente; sintaxis comprobada y revisión
visual pendiente. Véase [la bitácora del diseño](worklog/2026-11-06-diseno-compartido-filtros.md).

- Inspeccionar `git status` y los cambios existentes antes de editar.
- No modificar el esquema ni los datos MySQL sin autorización expresa.
- Conservar autenticación, autorización, sesiones, CSRF y consultas preparadas.
- Mantener validación de servidor y escape de salida HTML.
- Mantener el patrón POST/Redirect/GET y las notificaciones flash definidas por
  las instrucciones locales aplicables.
- No añadir dependencias sin evaluar compatibilidad y obtener autorización.
- No mezclar contenido HTML o avisos PHP con descargas binarias.
- Conservar la protección contra inyección de fórmulas en exportaciones.
- Ejecutar pruebas reales y distinguirlas de una revisión estática.
- No marcar un módulo como terminado sin evidencia reproducible.
- Trabajar únicamente dentro del alcance autorizado.

## Protocolo de mantenimiento de esta memoria

1. Leer este archivo y `ROADMAP.md` antes de planificar cambios amplios.
2. Consultar las decisiones relacionadas con el módulo afectado.
3. Revisar las entradas de `worklog/` pertinentes, sin cargar todo el historial
   cuando no sea necesario.
4. Antes de actualizar un documento, volver a leerlo y revisar Git.
5. Registrar cada intervención significativa en un archivo nuevo de `worklog/`.
6. No reescribir ni borrar entradas históricas para ajustar una narrativa.
7. Actualizar estados únicamente con evidencia del código o pruebas ejecutadas.

## Problemas conocidos y dependencias

- No existe una suite automatizada de pruebas.
- No existe documentación versionada de instalación o despliegue.
- No existe un esquema limpio de instalación comprobado: `database/schema.sql`
  no está presente y el contenido de los SQL disponibles debe revisarse antes
  de importarse.
- Hay scripts bajo `database/migrations/`; falta confirmar su aplicación,
  orden y política operativa.
- El Portal Docente incluye la primera fase de consulta de grupos, alumnos y
  perfil. Las pruebas autenticadas en navegador están pendientes; asistencia,
  historial y reportes aún no tienen flujo funcional.
- Los módulos de asignaciones y períodos presentes en el árbol requieren
  validación e integración; su mera presencia no equivale a prueba funcional.
- El flujo de exportación aún requiere una prueba manual desde navegador con una
  sesión autenticada.
- `AGENTS.md` y `.agents/` son instrucciones locales ignoradas por Git; otro clon
  no las recibirá automáticamente.
- `.gemini/` también está ignorado por Git.
- El árbol de trabajo puede contener cambios sin confirmar; nunca deben
  sobrescribirse durante una tarea documental o funcional.

## Información aún no verificada

- Requisitos formales del flujo QR y dispositivos compatibles.
- Procedimiento de despliegue y respaldo.
- Matriz completa de permisos por operación.
- Compatibilidad con versiones distintas del entorno observado.
- Criterios institucionales completos del sistema.
