# Bitácora de Trabajo: Estandarización Universal de Paginación a 5 Registros con Cápsula Numérica Integrada en el Pie de Tabla

**Fecha:** 2026-11-21  
**Autor:** Antigravity Agent  
**Módulos intervenidos:** `includes/paginacion.php`, `assets/css/compartido/mobile.css`, `assets/css/compartido/modo_oscuro.css`, y controladores de tablas en Coordinador y Docente.

---

## 1. Solicitud del Usuario
1. Estandarizar la paginación en todo el sistema con un límite de **5 registros por página** (la paginación solo se activa cuando hay más de 5 registros).
2. Controles de navegación explícitos: **`< Anterior`** y **`Siguiente >`**.
3. Visualización de números de página con elipsis dinámica (`1 ... 6 7 8 ... 18`) exactamente acorde al diseño provisto.
4. **Integración en una sola franja ("juntarlos"):** Unificar la cápsula de paginación dentro de la misma barra de pie de tabla (`.table-footer`) para que no quede como una sección separada verticalmente, distribuyendo:
   - A la izquierda: Contador de registros (`Mostrando 1–5 de 17 alumnos`).
   - En el centro: Cápsula de paginación (`< Anterior 1 2 3 4 Siguiente >`).
   - A la derecha: Texto institucional (`ASISTENCIA QR • Programa de Inglés`).

---

## 2. Componentes Modificados

1. **`includes/paginacion.php`:**
   - Constante `REGISTROS_POR_PAGINA_DEFAULT = 5`.
   - Función algorítmica `obtenerRangoPaginasPaginacion($paginaActual, $totalPaginas, $delta = 1)` que genera el arreglo de números con elipsis inteligente `...`.
   - Función `renderizarPaginacion()` emitiendo la cápsula con `< Anterior`, números de página con clase `.activo` e interactividad `pag-btn` para AJAX, y `Siguiente >`.

2. **Integración en `.table-footer`:**
   - En `coordinador/alumnos/Index.php`, `periodos/Index.php` e `historial/Index.php`, se movió `renderizarPaginacion(...)` dentro del contenedor `.table-footer`.
   - En `assets/css/compartido/mobile.css` se definieron las reglas:
     - `.table-footer`: `display: flex; align-items: center; justify-content: space-between; gap: 1rem;`
     - `.table-footer .paginacion-tabla`: `padding: 0 !important; width: auto !important; margin: 0 auto;`
     - En móvil (`@media (max-width: 767px)`): alineación vertical fluida en columna centrada sin desbordes.
   - En `assets/css/compartido/modo_oscuro.css`: estilo integrado para la cápsula en tema oscuro.

---

## 3. Pruebas Realizadas
- `php -l`: 0 errores de sintaxis en todos los archivos modificados.
- Pruebas unitarias de renderizado aprobadas.
- Verificación de layout unificado: contador, cápsula y texto institucional perfectamente integrados en la misma franja horizontal.
