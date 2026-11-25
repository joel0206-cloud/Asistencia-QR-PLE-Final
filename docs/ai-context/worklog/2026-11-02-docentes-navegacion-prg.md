# Intervención: navegación y PRG de Gestión de Docentes

- Fecha: 2026-11-02
- Alcance: `coordinador/docentes/` y el recurso JavaScript de su vista.
- Autorización: corrección solicitada para conservar la pestaña activa y evitar reenvíos al recargar formularios.

## Cambios realizados

1. Las pestañas Directorio, Alta individual, Importación CSV y Asignaciones
   usan los fragmentos `#listado`, `#individual`, `#masivo` y
   `#asignaciones` como estado canónico.
2. El parámetro heredado `tab=asignaciones` sigue siendo compatible para
   enlaces existentes, pero se elimina al normalizar la URL para que no
   prevalezca sobre la pestaña seleccionada por el usuario.
3. La navegación entre pestañas registra entradas de historial y atiende los
   eventos de hash, atrás y adelante.
4. Los errores de alta individual aplican PRG: se conservan una sola vez en
   sesión los errores y los campos no sensibles. La contraseña no se guarda ni
   se vuelve a mostrar.
5. La guía de importación se alineó con la plantilla CSV vacía y sus
   encabezados legibles; los ejemplos permanecen solo como referencia visual.

## Preservación y seguridad

- No se modificaron esquema, datos, usuarios ni credenciales de MySQL.
- Se conservaron autenticación, autorización, CSRF, notificaciones flash y
  las exportaciones existentes.
- No se añadieron dependencias.

## Comprobaciones ejecutadas

- `node --check assets/js/coordinador/alta_docentes.js`: aprobado.
- `php -l` en `AltaDocentes.php`, `FormularioImportacion.php`,
  `ArchivosDocentes.php` e `ImportacionDocentes.php`: aprobado.
- Prueba PHP de reconocimiento de las cabeceras CSV nueva y heredada, además
  de rechazo de una fila de datos como cabecera: aprobada.
- `git diff --check`: sin errores.

## Verificación pendiente

Se requiere validación manual autenticada en navegador: recargar cada
pestaña, navegar atrás/adelante, acceder desde enlaces heredados de
Asignaciones y enviar un alta individual inválida para confirmar el PRG y la
restauración de campos no sensibles.
