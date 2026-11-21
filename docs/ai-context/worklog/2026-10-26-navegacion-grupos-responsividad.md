# Intervención: navegación de Grupos y adaptación móvil

- Fecha: 2026-10-26
- Agente: Codex
- Objetivo: restaurar la navegación efectiva hacia Gestión de Grupos y
  corregir desbordamientos y reorganización de controles en pantallas pequeñas,
  sin modificar datos, esquema, permisos ni exportadores.
- Estado: cambios estáticos implementados y validados; pruebas autenticadas en
  navegador y con MySQL pendientes.

## Diagnóstico comprobado

El menú centralizado (`coordinador/menu.php`) ya define una ruta válida hacia
`grupos/Index.php`; el punto de entrada existe y carga el menú compartido. El
manejador global del menú, sin embargo, cancelaba el clic de cualquier elemento
marcado como activo. Por ello, una navegación que llegara a considerarse activa
no podía usar su URL nativa.

## Cambios realizados

- `assets/js/coordinador/global/panel_coordinador.js`: conserva las URLs reales
  de los enlaces, limita `preventDefault()` a opciones sin destino y cierra el
  drawer móvil cuando se inicia una navegación válida.
- `assets/css/coordinador/global/panel_coordinador.css`: el encabezado compartido
  ahora se reorganiza en móvil, permite títulos y fechas multilínea y mantiene
  accesible el avatar y el botón del menú.
- `assets/css/coordinador/grupos.css` y `niveles.css`: se eliminan mínimos que
  impedían encoger filtros, se reorganizan acciones/exportaciones y se ajustan
  modales para el alto disponible.
- `assets/css/coordinador/alta_docentes.css`: la búsqueda, filtros y pestañas
  se ajustan sin desbordar la vista móvil.
- `assets/css/coordinador/asignaciones.css` y `periodos.css`: filtros, acciones,
  modales y tablas se adaptan al viewport; las tablas anchas conservan su
  desplazamiento horizontal dentro de su propio contenedor.

## Comprobaciones ejecutadas

- `php -l` en los ocho puntos de entrada solicitados: sin errores.
- `node --check` en los scripts global y de Grupos: sin errores.
- Comprobación estática de la ruta `grupos/Index.php`, su inclusión del menú y
  las rutas de hojas de estilo de los módulos: correcta.
- `git diff --check` limitado a los siete recursos modificados: sin errores.

La comprobación global `git diff --check` todavía informa dos espacios finales
preexistentes en `coordinador/docentes/DirectorioDocentes.php`; no se
modificaron en esta intervención. No hay Playwright disponible en la caché y no
se instalaron dependencias.

## Pendiente de validación manual

Con sesión de coordinador y una base de datos de prueba recuperable, probar la
navegación del menú y el drawer en 320, 360, 375, 390, 430, 768, 1024 y 1366 px.
Validar también que filtros y exportaciones existentes sigan respetando los
criterios activos y que las operaciones CRUD funcionen sin modificar datos de
producción.

## Seguridad e integridad

No se ejecutaron consultas MySQL, migraciones ni escrituras. No se modificaron
el esquema, los datos, la autenticación, la autorización, CSRF ni las rutas de
exportación.
