# Intervención: apertura táctil del menú en Grupos

- Fecha: 2026-10-26
- Agente: Codex
- Objetivo: asegurar que el botón del menú lateral responda de forma explícita
  a la interacción táctil en Gestión de Grupos, sin alterar la navegación,
  datos, permisos ni diseño de escritorio.

## Diagnóstico estático

- `coordinador/grupos/Index.php` tiene una sola instancia de
  `#openSidebarBtn`, con el mismo HTML y el mismo orden de scripts que el
  módulo de Niveles.
- `assets/css/coordinador/grupos.css` no contiene reglas que sobrescriban el
  botón, el encabezado, el overlay ni sus capas.
- El CSS global mantiene el botón visible bajo 860 px, abre `.sidebar.open` y
  sitúa sidebar, overlay y encabezado en capas compatibles.
- El controlador global dependía exclusivamente de `click`. Aunque los
  navegadores suelen sintetizarlo tras un toque, ese comportamiento no debe
  ser el único mecanismo que active un drawer móvil.

## Cambio aplicado

En `assets/js/coordinador/global/panel_coordinador.js`:

- se añadió manejo de `pointerup` solo para punteros táctiles;
- se conserva `click` para ratón y teclado;
- se evita procesar el clic sintético inmediatamente posterior al toque;
- la apertura continúa siendo idempotente y los mecanismos existentes de
  cierre (botón, overlay, Escape y navegación) no se modifican.

## Comprobaciones ejecutadas

- `node --check assets/js/coordinador/global/panel_coordinador.js`: correcto.
- `php -l coordinador/grupos/Index.php`: correcto.
- `php -l coordinador/niveles/Index.php`: correcto.
- Conteo estático: una instancia de `#openSidebarBtn` en Grupos y una en
  Niveles.
- `git diff --check` limitado al JavaScript modificado: correcto.

## Pendiente

Falta validar el toque real en teléfono y la apertura/cierre en un navegador
con sesión autenticada. No se ejecutaron consultas ni escrituras MySQL, ni se
instalaron dependencias.
