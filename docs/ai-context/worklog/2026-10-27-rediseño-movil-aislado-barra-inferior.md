# Intervención: Rediseño Móvil Aislado (UX/UI tipo App), Reparación Menú y Barra Inferior

- Fecha: 2026-10-27
- Agente: Antigravity
- Objetivo: Diseñar e implementar la experiencia móvil tipo app para el rol de Coordinador inspirada en la maqueta de referencia institucional, aislando estrictamente los cambios respecto a la vista de escritorio (>=1024px), solucionando el fallo del botón hamburguesa en móviles y añadiendo la barra de navegación inferior fija sin afectar la lógica de negocio ni la base de datos.
- Estado: Implementado y verificado estáticamente con sintaxis PHP/JS limpia; validación manual en dispositivo móvil real pendiente.

## 1. Diagnóstico del Menú Móvil en Grupos y Módulos Compartidos

- **Causa Raíz Identificada**: En una intervención anterior se añadió un listener `pointerup` para acelerar la apertura del drawer móvil (`openSidebar()`), activando simultáneamente el overlay `.sidebar-overlay.active` con `z-index: 950`. En pantallas táctiles móviles, el navegador genera un evento sintético retardado `click` aproximadamente 300 ms después del toque en las mismas coordenadas. Al levantarse el dedo, el overlay ya estaba activo debajo del punto de contacto, recibiendo el `click` fantasma e invocando de inmediato `closeSidebar()`. Para el usuario, el botón parecía no responder ("no hacía nada"), cuando en realidad se abría y cerraba en milisegundos.
- **Solución Implementada**:
  - En `assets/js/coordinador/global/panel_coordinador.js`, se añadió una guarda de enfriamiento (`cooldown`) en `closeSidebar()`: cualquier solicitud de cierre ocurrida dentro de los primeros 450 ms posteriores a la apertura es ignorada, neutralizando los clics sintéticos del navegador móvil.
  - Se unificó el listener en `click` con delegación para `[data-action="open-sidebar"]`, permitiendo activar el menú tanto desde el encabezado como desde la nueva barra de navegación inferior.
  - En `assets/css/coordinador/grupos.css`, se añadió `pointer-events: none` al `.modal-backdrop` inactivo para evitar bloqueos de interacción invisibles.
  - En `assets/css/coordinador/global/panel_coordinador.css`, se configuró `touch-action: manipulation; user-select: none;` y `pointer-events: none` en los SVGs internos del botón.

## 2. Rediseño Móvil Aislado (mobile_coordinador.css)

- Se creó la hoja de estilos dedicada `assets/css/coordinador/global/mobile_coordinador.css`.
- **Aislamiento de Escritorio**:
  - Todas las reglas móviles están estrictamente encapsuladas en `@media (max-width: 767px)`.
  - Las reglas para tabletas se limitan a `@media (min-width: 768px) and (max-width: 1023px)`.
  - Para escritorio (`@media (min-width: 1024px)`), la barra de navegación inferior tiene `display: none !important;` y no se sobreescribe ninguna regla de escritorio.
- **Componentes Adaptados según Referencia**:
  - Encabezado móvil institucional compacto, sin desbordamiento horizontal y con soporte multilínea.
  - Tarjetas blancas con esquinas redondeadas (`border-radius: 16px`), sombras suaves y paddings optimizados.
  - Accesos rápidos en cuadrícula de 2 columnas o lista vertical según ancho disponible.
  - Áreas táctiles cómodas de 44–48 px en botones y enlaces.
  - Contenedores de tabla con `overflow-x: auto; -webkit-overflow-scrolling: touch;` para evitar el desbordamiento horizontal de la página.
  - Pestañas con desplazamiento horizontal suave.
  - Modales con altura máxima (`max-height: 90vh; overflow-y: auto`) accesibles en pantallas pequeñas.

## 3. Retiro de la Barra Inferior (Conservando Exclusivamente el Menú Lateral)

- Por indicación expresa del usuario para evitar duplicidad de menús, se retiró la barra de navegación inferior fija de [coordinador/menu.php](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/menu.php).
- Se conserva **exclusivamente el menú lateral desplegable (drawer)**, el cual ahora funciona de manera óptima tanto con el botón hamburguesa del encabezado como en todas las secciones del Coordinador.
- Se restableció el padding inferior estándar en [mobile_coordinador.css](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/global/mobile_coordinador.css) (`padding-bottom: 1.5rem`).

## 4. Corrección del Campo de Búsqueda y Alineación de Ícono en Móviles

- **Problema Reportado**: En módulos como Asignaciones, el contenedor del buscador (`.search-wrapper`) presentaba un enorme espacio vertical en blanco y el ícono de la lupa quedaba flotando desfasado muy por debajo del input de texto.
- **Causa Raíz**: En escritorio, el contenedor utilizaba `flex: 2 1 260px`. Al pasar la vista móvil a `flex-direction: column`, el `flex-basis: 260px` se interpretaba en el eje vertical como una altura base de 260px. Como el input medía 44px de alto pero el ícono SVG estaba en `top: 50%`, el ícono se posicionaba a 130px de altura (en medio del vacío).
- **Solución**:
  - En [mobile_coordinador.css](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/global/mobile_coordinador.css) y [asignaciones.css](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/asignaciones.css), se normalizaron los contenedores `.search-wrapper`, `.search-input-wrapper`, `.search-box` y `.ad-search-box` con `flex: none !important; width: 100% !important; height: auto !important;`.
  - Se fijó la posición absoluta del ícono centrado verticalmente (`top: 50%; transform: translateY(-50%)`) de manera exacta dentro del campo de 44px, con `padding-left: 2.4rem` en el input para evitar cualquier solapamiento.

## 5. Corrección de Encabezado Superior (Top-Header) en Móviles

- **Problema Reportado**: En los paneles y vistas del coordinador, el avatar del usuario (`CD`) caía a un segundo renglón debajo del botón de menú hamburguesa, desalineando el encabezado y ocupando espacio vertical innecesario.
- **Causa Raíz**: Una media query heredada `@media (max-width: 640px)` en [panel_coordinador.css](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/global/panel_coordinador.css) forzaba `flex-wrap: wrap;` en `.top-header`, `flex: 1 1 100%;` en `.header-left` y `width: 100%;` en `.header-right`, provocando que el contenedor de la derecha con el avatar fuera expulsado a una segunda línea.
- **Solución**:
  - En [panel_coordinador.css](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/global/panel_coordinador.css) y [mobile_coordinador.css](file:///C:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/global/mobile_coordinador.css), se estableció `flex-wrap: nowrap !important; height: 62px !important; align-items: center !important;`.
  - `.header-left` mantiene `flex: 1 1 auto; overflow: hidden;` con truncado automático por puntos suspensivos (`text-overflow: ellipsis`) en el título para que quepa en cualquier ancho de pantalla sin desbordar.
  - `.header-right` se configuró con `width: auto !important; flex: 0 0 auto !important;` manteniendo el avatar circular alineado horizontalmente a la derecha en la misma fila del botón de menú y título.

## 6. Archivos Modificados / Creados

- `assets/css/coordinador/global/mobile_coordinador.css` (Creado)
- `assets/js/coordinador/global/panel_coordinador.js` (Modificado)
- `assets/css/coordinador/global/panel_coordinador.css` (Modificado)
- `assets/css/coordinador/grupos.css` (Modificado)
- `coordinador/menu.php` (Modificado)
- `coordinador/PanelCoordinador.php` (Modificado)
- `coordinador/grupos/Index.php` (Modificado)
- `coordinador/niveles/Index.php` (Modificado)
- `coordinador/docentes/AltaDocentes.php` (Modificado)
- `coordinador/alumnos/Index.php` (Modificado)
- `coordinador/alumnos/ImportarAlumnos.php` (Modificado)
- `coordinador/periodos/Index.php` (Modificado)
- `coordinador/asignaciones/Index.php` (Modificado)

## 5. Pruebas Realizadas

- Sintaxis PHP (`php -l`) verificada en todos los archivos PHP modificados: 100% OK.
- Sintaxis JavaScript (`node --check`) verificada en `panel_coordinador.js` y `grupos.js`: 100% OK.
- Carga HTTP 200 de los nuevos recursos verificada con servidor local integrado.

## 6. Pruebas Pendientes

- Validación manual táctil en dispositivos físicos bajo diferentes resoluciones (320px, 360px, 390px, 430px).
- Pruebas funcionales con sesión activa de coordinador en base de datos MySQL real.
