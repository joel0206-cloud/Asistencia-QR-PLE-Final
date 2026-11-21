---
name: accidental-data-loss-prevention
description: |
  STOP AND VERIFY: Antes de ejecutar cualquier comando, consulta o herramienta que pueda provocar pérdida irreversible de datos, debes obtener autorización expresa del usuario.
  En caso de duda, pregunta. Es preferible esperar confirmación que eliminar accidentalmente datos de producción, tablas, registros o activos críticos del proyecto.
---

# Prevención de Pérdida Accidental de Datos

> [!CAUTION]
> **ALTO Y VERIFICA**: Antes de ejecutar cualquier acción que pueda provocar
> la pérdida irreversible de información o código, **DEBES** obtener el consentimiento
> explícito del usuario.

## Aplicación en el Proyecto ASISTENCIA QR

Esta directriz aplica de forma obligatoria en:

1. **Base de Datos MySQL / SQL:**
   - Sentencias `DROP TABLE`, `DROP DATABASE`, `DROP VIEW`.
   - Sentencias `TRUNCATE TABLE`.
   - Sentencias `DELETE` sin cláusula `WHERE` restrictiva o con condiciones triviales (`1=1`).
   - Modificaciones destructivas del esquema existente (`ALTER TABLE ... DROP COLUMN`).

2. **Control de Versiones y Archivos:**
   - `git reset --hard`, `git checkout -- .`, `git clean -fd`.
   - Sobrescribir archivos modificados sin inspeccionar previamente su contenido.
   - Eliminación o reemplazo de archivos que contengan trabajo previo sin confirmar.

## Procedimiento Obligatorio

1. **Detener la ejecución:** No ejecutar la instrucción destructiva de forma automática.
2. **Explicar el impacto:** Indicar claramente al usuario qué datos, tablas o archivos se verían afectados y por qué se propone la acción.
3. **Solicitar confirmación expresa:** Esperar la autorización afirmativa del usuario antes de proceder.
