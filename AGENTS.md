# Reglas generales del proyecto ASISTENCIA QR

## 1. Skills obligatorias según la tarea

Antes de desarrollar, modificar, revisar o auditar código, identifica
las skills pertinentes y consulta sus archivos SKILL.md cuando corresponda.

Para tareas de PHP y MySQL, consulta:
.agents/skills/php-mysql-review/SKILL.md

Para tareas con riesgo de pérdida de datos, consulta:
.agents/skills/accidental-data-loss-prevention/SKILL.md

Para módulos con listados, tablas, búsquedas, filtros, consultas o
reportes exportables, consulta obligatoriamente:
.agents/skills/exportaciones-reportes/SKILL.md

Para tareas que creen, modifiquen o auditen menús, sidebars, breadcrumbs,
pestañas, cabeceras, enlaces de navegación o vistas de portales, consulta
obligatoriamente:
.agents/skills/navegacion-nav-sistema/SKILL.md

Para tareas de auditoría de rendimiento, pruebas de carga, estrés,
concurrencia, análisis de tiempos de respuesta o perfiles de base de datos,
consulta obligatoriamente:
.agents/skills/performance-testing/SKILL.md

No afirmes que una skill fue aplicada si no consultaste realmente
sus instrucciones.

Si una skill necesaria no existe o no se puede consultar, informa
la limitación y no inventes su contenido.

## 2. Búsquedas, filtros y exportaciones

Cuando un módulo administre información tabular, evalúa las necesidades
de búsqueda y filtrado según sus datos reales.

Cuando sea funcionalmente pertinente, implementa exportaciones válidas a:

- Excel (.xlsx).
- PDF (.pdf).
- CSV (.csv).

Las exportaciones deben respetar los filtros y las búsquedas aplicados,
los permisos del usuario y las medidas de seguridad del servidor.

No añadas botones de exportación que no tengan una implementación real.

## 3. Seguridad y base de datos

Respeta la autenticación, autorización, protección CSRF, validación
de entradas y consultas preparadas con PDO.

No inventes tablas, columnas ni relaciones.

No modifiques el esquema ni elimines o alteres datos existentes sin
la autorización correspondiente.

Inspecciona los archivos y cambios existentes antes de modificarlos.

## 4. Arquitectura del proyecto

Respeta la estructura de carpetas, las convenciones y la separación
de PHP, CSS y JavaScript ya establecidas en ASISTENCIA QR.

No crees archivos redundantes, no sobrescribas trabajo existente
sin inspeccionarlo y no introduzcas dependencias nuevas sin evaluar
su necesidad y compatibilidad.

## 5. Pruebas e informes

Ejecuta las comprobaciones pertinentes y comunica resultados reales.

Distingue entre pruebas ejecutadas, pruebas fallidas y pruebas pendientes.

No afirmes que una funcionalidad está verificada si solo se ha revisado
el código y todavía requiere pruebas en el navegador o en MySQL.

## 6. Alcance de cada tarea

Trabaja únicamente en el módulo o alcance solicitado.

No avances a otros módulos hasta que el usuario revise y autorice
la siguiente fase.

Al terminar, informa de los archivos creados o modificados,
las funcionalidades implementadas, las pruebas realizadas y
los problemas pendientes.

## 7. Estandarización de Notificaciones y Mensajes Flash

Para todos los módulos actuales y futuros de la aplicación, rigen las siguientes reglas obligatorias de notificación mediante `includes/notificaciones.php`:

1. **CREAR un registro:**
   - Color: **Verde**.
   - Clase: `toast-success`.
   - Función: `notificarCreacionExitosa($tipo, $nombre)`.
   - Mensaje estándar: `"Se ha creado correctamente [tipo y nombre]."`

2. **HABILITAR o ACTIVAR un registro:**
   - Color: **Verde**.
   - Clase: `toast-success`.
   - Función: `notificarActivacionExitosa($tipo, $nombre)`.
   - Mensaje estándar: `"Se ha activado correctamente [tipo y nombre]."`

3. **ACTUALIZAR o EDITAR un registro:**
   - Color: **Amarillo**.
   - Clase: `toast-warning`.
   - Función: `notificarActualizacionExitosa($tipo, $nombre)`.
   - Mensaje estándar: `"Se ha actualizado correctamente [tipo y nombre]."`

4. **DESHABILITAR o DESACTIVAR un registro:**
   - Color: **Rojo**.
   - Clase: `toast-danger`.
   - Función: `notificarDesactivacionExitosa($tipo, $nombre)`.
   - Mensaje estándar: `"Se ha desactivado correctamente [tipo y nombre]."`

5. **ELIMINAR un registro:**
   - Color: **Rojo**.
   - Clase: `toast-danger`.
   - Función: `notificarEliminacionExitosa($tipo, $nombre)`.
   - Mensaje estándar: `"Se ha eliminado correctamente [tipo y nombre]."`

6. **OPERACIONES FALLIDAS O ERRORES:**
   - Color: **Rojo**.
   - Clase: `toast-danger`.
   - Función: `notificarError($mensaje)`.
   - Mensaje: Explicativo y comprensible, sin exponer consultas SQL, nombres internos de tablas o columnas, ni trazas de excepciones del servidor.

**Requisitos adicionales:**
- La activación (Verde) y la desactivación (Rojo) son operaciones distintas con funciones y colores independientes. No reutilizar una misma función que produzca el mismo color para ambas.
- Todas las peticiones POST de escritura deben utilizar el patrón POST/Redirect/GET (PRG) mediante `redirigirPRG($url)`.
- Las notificaciones flash deben consumirse una sola vez para que no se repitan al recargar la página.
- Toda vista debe incluir `renderizarContenedorNotificaciones()` para mostrar las alertas flotantes accesibles.

## 8. Memoria técnica compartida y contexto del proyecto

Antes de planificar, auditar o modificar el proyecto, consulta:
- `docs/ai-context/PROJECT.md` para entender la arquitectura y el estado verificado de los módulos.
- `docs/ai-context/ROADMAP.md` para verificar las prioridades y tareas autorizadas.
- `docs/ai-context/decisions/` cuando una tarea dependa de una decisión técnica previa.
- `docs/ai-context/worklog/` para revisar únicamente las intervenciones pertinentes sin borrar historial.

Las tareas descritas como pendientes en el roadmap no están autorizadas por el solo hecho de aparecer allí.

## 9. Procedimiento previo y evidencia de estado

Antes de modificar código, documentación o recursos funcionales:

1. Lee el contexto pertinente y consulta `docs/ai-context/CURRENT_STATE.md` si
   existe. Esta fotografía no reemplaza la comprobación actual de Git ni del
   código.
2. Ejecuta `git status --short` y revisa los cambios staged, unstaged y sin
   seguimiento que coincidan con el alcance. Presérvalos e intégralos de forma
   localizada; no los descartes ni los atribuyas al trabajo actual.
3. Distingue en informes y documentos entre hechos comprobados en el código,
   decisiones documentadas, estado observado de Git, decisiones comunicadas
   por conversación y propuestas futuras.
4. Respeta la autorización por fases. Una interfaz, enlace, tarjeta o ruta
   visible no prueba que el módulo, sus consultas ni sus controles de acceso
   estén implementados.
5. Cuando se implemente una operación con datos, revisa además CSRF, PDO,
   PRG, notificaciones flash y autorización por recurso, no solo la
   autenticación del rol.

## 10. Integración obligatoria para nuevos módulos y vistas (Coordinador y Docente)

Cada vez que se cree, desarrolle o integre un nuevo módulo, panel o vista en el sistema (tanto para el rol Coordinador como Docente):

1. **Adaptabilidad móvil obligatoria (`assets/css/compartido/mobile.css`):**
   - El archivo compartido `assets/css/compartido/mobile.css` centraliza el diseño responsivo para smartphones (`<= 767px`) y tablets (`768px - 1023px`) tanto para **Coordinador** como para **Docente**, respetando las variables CSS de identidad de cada rol (Rosa en Coordinador, Verde en Docente) y el Tema Claro/Oscuro.
   - Integrar obligatoriamente la clase del contenedor principal del nuevo módulo o vista (por ejemplo, `.nuevo_modulo-container`) en las reglas responsivas de `assets/css/compartido/mobile.css`.
   - Si incluye tablas de datos, integrar su clase (por ejemplo, `.nuevo_modulo-table`) en las reglas de tabla responsiva (`min-width: 580px`, paddings móviles, alineación de celdas de acciones) dentro de `assets/css/compartido/mobile.css` para asegurar scroll horizontal fluido sin desbordar el viewport.
   - Enlazar siempre `assets/css/compartido/mobile.css` en el `<head>` de toda vista de Coordinador y Docente utilizando `obtenerVersionRecurso()`.

2. **Validaciones en tiempo real (`validaciones.js` y `validaciones.css`):**
   - En cualquier módulo o vista (Coordinador o Docente) que contenga formularios de alta, edición, captura o búsqueda/filtrado, debe incluirse e inicializarse obligatoriamente el sistema unificado de validaciones compartidas:
     - `assets/css/compartido/validaciones.css` en el `<head>`.
     - `assets/js/compartido/validaciones.js` al final del `<body>`.
   - Implementar las reglas de validación en tiempo real (eventos `input`, `blur`, `change`) para prevenir envíos inválidos antes de procesar la petición en el servidor.

3. **Navegación NAV reutilizable del portal (`navegacion-nav-sistema`):**
   - Toda nueva vista de Coordinador, Docente o Alumno debe integrar el componente de navegación oficial de su portal (`/menu.php` en Coordinador, `docentes/Cabecera.php` -> `/menu.php` en Docente, o `estudiante/menu.php` en Alumno), definiendo su estado activo y `aria-current="page"` conforme a la sección 12 de este archivo.

4. **Estandarización de botones y diseño interactivo (Tema Claro y Oscuro):**
   - Todo botón primario de acción (`.btn-primary-action`, `.ad-btn-primary`, `.teacher-primary-button`, `.modal-footer .btn-primary-action`) debe tener un radio de curvatura de `12px`, gradiente correspondiente al rol (Rosa en Coordinador/Jefaturas, Verde en Docente, Azul en Alumno) y elevación con sombra suave, expandiéndose al hover.
   - Todo botón secundario, de retorno o cancelar (`.btn-secondary`, `.coordinator-btn-back`, `.teacher-back-link`, `.btn-back-link`, `.btn-cancelar`, etc.) debe tener un radio de curvatura de `12px`, fondo translúcido con glassmorphism, borde con acento de rol (`1.5px`) e iluminación neon glow al hover con sutil desplazamiento en `X` (`translateX(-2px)`).
   - Estas reglas están centralizadas en `assets/css/compartido/modo_oscuro.css` y los archivos de panel base, asegurando que cualquier módulo futuro o creado recientemente herede automáticamente la apariencia visual sin necesidad de estilos duplicados.

## 11. Regla global para alertas y tarjetas de datos efímeros / credenciales en vistas con pestañas o navegación

Toda tarjeta, banner, alerta o contenedor HTML insertado en el DOM que muestre información transitoria o sensible (como credenciales de acceso provisionales generadas tras un alta manual, resúmenes de importación masiva CSV o balances de procesamiento):

1. **Limpieza inmediata al cambiar de pestaña interna:**
   - En vistas que utilicen navegación por pestañas (`tabs`, `role="tabpanel"` o switchers de sección sin recarga completa), la función controladora de cambio de pestaña (por ejemplo, `activarOpcionDocente`) debe remover completamente del DOM (`elemento.remove()`) cualquier alerta de resultado o credencial de la pestaña anterior.
   - De esta manera, si el usuario navega a otra pestaña y luego regresa a la pestaña original, la información del registro anterior no debe reaparecer ni permanecer en pantalla.

2. **Mecanismo de descarte manual accesible:**
   - Toda alerta o tarjeta de datos efímeros debe incluir en su cabecera un botón visible y accesible de cierre con el atributo `data-dismiss-alert` y `aria-label="Cerrar mensaje"` para que el usuario pueda descartar la tarjeta inmediatamente una vez revisados o copiados los datos.

3. **Protección ante navegación en el historial (BFCache):**
   - En el JavaScript del módulo, se debe escuchar el evento `window.addEventListener('pageshow', (e) => { if (e.persisted) { ... } })` para purgar del DOM cualquier tarjeta de credenciales o resultados sensibles recuperados de la memoria caché del navegador (back/forward cache).

4. **Consumo único en sesión (Server-Side):**
   - Las variables en `$_SESSION` asociadas a estos datos sensibles (por ejemplo, `$_SESSION['docentes_alta_exitosa']` o `$_SESSION['docentes_resultado_importacion']`) deben eliminarse (`unset`) inmediatamente en el script PHP tras ser leídas en el patrón PRG, garantizando que una recarga ordinaria (`F5`) no vuelva a presentarlas.

## 12. Navegación NAV estándar del sistema

Para mantener una arquitectura de navegación uniforme, accesible y mantenible en todo el proyecto, rigen las siguientes reglas permanentes (detalladas en `.agents/skills/navegacion-nav-sistema/SKILL.md`):

1. **Alcance exclusivo en portales autenticados (Menú Universal RBAC):**
   - La navegación NAV estándar y reutilizable aplica **SOLO** a los portales/paneles de **Coordinador**, **Docente** y **Alumno** con aislamiento estricto por rol:
     - **Coordinador (Rol 1 — `coordinador/`):** `/menu.php` (`includes/menus/menu_config.php`, `includes/menus/menu_helpers.php`, `assets/css/compartido/menu.css`, `assets/js/compartido/menu.js`) con `<nav class="sidebar-nav" aria-label="Navegación principal">` y `<nav class="breadcrumb-nav" aria-label="Ruta de navegación">` en vistas secundarias.
     - **Docente (Rol 2 — `docentes/`):** `/menu.php` (incluido vía `docentes/Cabecera.php`) con `<nav class="sidebar-nav" aria-label="Navegación principal">` y `<nav class="breadcrumb-nav teacher-breadcrumb" aria-label="Ruta de navegación">`.
     - **Alumno (Rol 3 — `estudiante/`):** `estudiante/menu.php` (`<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">`).
     - *(Nota: Los antiguos archivos locales `coordinador/menu.php` y `docentes/menu.php` fueron eliminados y consolidados en `/menu.php`).*

2. **Exclusión obligatoria en pantallas de acceso, consulta y activación:**
   - **NO debe haber NAV de portal** en las pantallas de acceso o consulta pública: `index.php`, `login.php` y `matricula.php` (búsqueda/consulta de matrícula).
   - `activar_cuenta.php` forma parte del flujo de acceso/activación de cuenta: **no debe tener NAV de portal** salvo indicación expresa futura del usuario.
   - En `login.php`, `matricula.php` y `activar_cuenta.php` únicamente se conserva su botón contextual `Volver` original; `index.php` no lleva barra superior.

3. **Prohibición de navegaciones alternativas o duplicadas:**
   - Está prohibido escribir menús manuales (`<div class="top-nav-bar">`, `<aside class="sidebar">` o listas de enlaces sueltas) dentro de cada vista individual de un portal.
   - Toda vista de Coordinador, Docente o Alumno debe reutilizar el componente compartido de su portal mediante `require_once` / `require`. Cualquier ajuste o nuevo enlace del portal debe hacerse únicamente en su archivo compartido.

4. **Criterios técnicos y de accesibilidad:**
   - Usar siempre etiqueta semántica `<nav>` con atributo `aria-label` descriptivo.
   - Mantener el estado activo visual (`.active`) y el atributo `aria-current="page"` en la opción correspondiente a la pantalla actual.
   - Conservar el cálculo de rutas relativas válidas y el diseño visual de cada portal sin alterar la lógica de negocio.



