---
name: php-mysql-review
description: Revisa, mantiene y refactoriza proyectos PHP y MySQL con PDO, prestando especial atención a la seguridad, las dependencias y la conservación de funcionalidades.
---

# Skill: Revisión y mantenimiento de PHP y MySQL

## Objetivo

Trabajar de forma segura y organizada en el proyecto ASISTENCIA QR,
que utiliza PHP, HTML integrado en PHP, CSS, JavaScript, MySQL y PDO.

## Antes de modificar archivos

1. Inspeccionar el código existente.
2. Identificar las dependencias y referencias.
3. Revisar los cambios pendientes antes de sobrescribir archivos.
4. Identificar los riesgos de la modificación.
5. Presentar un plan cuando el cambio afecte varios archivos o módulos.

## Reglas de PHP

- Mantener la compatibilidad con la versión de PHP utilizada por el proyecto.
- Evitar funciones duplicadas.
- Utilizar require_once cuando corresponda.
- Evitar inclusiones circulares.
- Mantener separadas las responsabilidades del código.
- Conservar el HTML dentro de PHP cuando así esté organizado el módulo.
- No crear archivos HTML independientes sin autorización.

## Reglas de base de datos

- Utilizar PDO y consultas preparadas para los datos proporcionados por usuarios.
- Inspeccionar las tablas, columnas y relaciones reales antes de escribir consultas.
- No inventar nombres de tablas o columnas.
- No modificar el esquema de la base de datos sin autorización.
- No eliminar ni alterar registros históricos como parte de una refactorización.

## Seguridad

- Conservar las comprobaciones de sesión y permisos.
- Mantener la protección CSRF en operaciones que modifican datos.
- Validar los datos en el servidor.
- Escapar la salida HTML cuando corresponda.
- Mantener el uso seguro de password_hash y password_verify.
- No exponer credenciales ni información sensible.

## Organización del proyecto

- Respetar la estructura existente del proyecto.
- En los módulos que lo requieran, mantener los archivos PHP directamente dentro de la carpeta del módulo.
- No crear subcarpetas adicionales sin autorización.
- Mantener CSS y JavaScript en sus carpetas de assets.
- Actualizar y comprobar las rutas cuando se muevan archivos.
- No eliminar archivos hasta comprobar que su contenido se migró y que no existen referencias activas.
- Reutilizar obligatoriamente los componentes de navegación (`<nav>`) propios de cada portal (`coordinador/menu.php`, `docentes/menu.php` + `docentes/Cabecera.php`, `estudiante/menu.php`) sin duplicar menús en cada vista, y no añadir NAV de portal en las pantallas de acceso/activación (`index.php`, `login.php`, `matricula.php`, `activar_cuenta.php`).

## Verificación

Después de modificar código:

1. Ejecutar las comprobaciones de sintaxis PHP disponibles.
2. Revisar las inclusiones y rutas.
3. Buscar funciones duplicadas y referencias rotas.
4. Ejecutar las pruebas disponibles.
5. Informar de las pruebas que se ejecutaron y sus resultados reales.
6. Indicar cualquier prueba pendiente.

## Restricciones

- No reescribir módulos completos si basta con una modificación localizada.
- No eliminar funcionalidades existentes para simplificar el código.
- No sobrescribir cambios pendientes sin revisarlos.
- No afirmar que una prueba fue exitosa si no se ejecutó.
- Solicitar autorización antes de realizar cambios destructivos o modificar el esquema de la base de datos.
