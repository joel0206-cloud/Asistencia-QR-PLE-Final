---
name: exportaciones-reportes
description: Estandariza la búsqueda, los filtros, los listados, los reportes y la exportación segura de datos a Excel XLSX, PDF y CSV en los módulos del sistema ASISTENCIA QR. Utilizar al desarrollar o modificar módulos que presenten tablas, registros, consultas o reportes exportables.
---

# Skill: Exportaciones y Reportes — ASISTENCIA QR

## 1. Objetivo

Establecer un estándar reutilizable para la consulta, búsqueda, filtrado,
presentación y exportación de información en los módulos del sistema
ASISTENCIA QR.

Esta skill debe consultarse cuando se desarrolle, modifique o mantenga un
módulo que presente listados, tablas, consultas o reportes exportables.

Los formatos que deben evaluarse son:

- Excel: `.xlsx`
- PDF: `.pdf`
- CSV: `.csv`

Los tres formatos deben implementarse cuando sean pertinentes para la
funcionalidad del módulo. No deben añadirse artificialmente a pantallas
que no presenten información susceptible de exportación.

## 2. Inspección previa obligatoria

Antes de realizar modificaciones:

1. Inspeccionar la estructura existente del proyecto.
2. Revisar las instrucciones generales y las skills relacionadas.
3. Identificar los archivos PHP, CSS y JavaScript implicados.
4. Revisar la conexión a MySQL y las consultas existentes.
5. Identificar las tablas, columnas, relaciones y restricciones reales.
6. Comprobar si el proyecto ya dispone de bibliotecas para generar Excel
   y PDF.
7. Revisar los cambios pendientes y preservar el trabajo existente.
8. Determinar qué archivos necesitan modificarse y justificar su función.

No inventar tablas, columnas, relaciones, funciones, rutas ni dependencias.

No sobrescribir archivos ni eliminar componentes existentes sin
inspeccionarlos previamente.

## 3. Búsqueda y filtros

Cuando la funcionalidad del módulo lo requiera, implementar herramientas
de búsqueda y filtrado adecuadas a los datos disponibles.

### 3.1. Búsqueda

Permitir buscar por campos relevantes del módulo, por ejemplo:

- Código o identificador.
- Nombre.
- Descripción.
- Otros campos pertinentes.

La búsqueda debe utilizar datos reales de la base de datos.

Validar las entradas recibidas y utilizar consultas preparadas de PDO
cuando se consulte MySQL.

No concatenar directamente valores proporcionados por el usuario
en las consultas SQL.

### 3.2. Filtros por estado

Cuando la tabla administrada tenga un campo de estado compatible,
considerar las siguientes opciones:

- Todos.
- Activos.
- Inactivos.

Los nombres y valores de los estados deben corresponder al esquema real
de la base de datos.

No asumir que todas las tablas utilizan los mismos estados.

### 3.3. Filtros específicos

Agregar filtros adicionales cuando sean útiles para el módulo, por
ejemplo:

- Nivel.
- Grupo.
- Periodo.
- Docente.
- Fecha.
- Rango de fechas.
- Tipo de registro.

Implementar únicamente los filtros respaldados por los datos y los
requisitos funcionales reales.

### 3.4. Consistencia de los resultados

La tabla y los exportadores deben utilizar criterios de consulta
coherentes.

Cuando el usuario aplique una búsqueda o filtro, los resultados
exportados deben corresponder a esos criterios.

Evitar que la interfaz muestre un conjunto de registros mientras la
exportación descarga otro sin indicarlo claramente.

## 4. Exportación a Excel, PDF y CSV

En los módulos con listados o reportes exportables, evaluar e implementar
los tres formatos según corresponda.

### 4.1. Excel (.xlsx)

Generar archivos Excel válidos en formato XLSX.

Requisitos:

- Utilizar una biblioteca compatible con PHP 8.2.
- Revisar primero las dependencias existentes.
- No simular un archivo Excel cambiando la extensión de un CSV.
- Incluir encabezados comprensibles.
- Mantener correctamente los caracteres especiales.
- Aplicar formatos adecuados a fechas, estados y valores numéricos.
- Evitar la ejecución de fórmulas procedentes de datos no confiables.
- Exportar únicamente las columnas autorizadas.

Si se necesita instalar una biblioteca, comprobar primero su
compatibilidad y justificar la necesidad antes de modificar las
dependencias del proyecto.

### 4.2. PDF (.pdf)

Generar documentos PDF válidos mediante una biblioteca apropiada.

Requisitos:

- Revisar las bibliotecas instaladas antes de agregar dependencias.
- Incluir un título descriptivo del reporte.
- Mostrar encabezados claros.
- Mantener una distribución legible de filas y columnas.
- Gestionar tablas extensas y saltos de página.
- Conservar los caracteres especiales y acentos.
- Mostrar fechas y estados con un formato comprensible.
- Incluir la fecha de generación cuando corresponda.
- Indicar los filtros aplicados cuando resulte útil.
- No exponer datos que el usuario no esté autorizado a consultar.

La presentación debe ser apropiada para imprimir y consultar el reporte.

### 4.3. CSV (.csv)

Generar archivos CSV válidos.

Requisitos:

- Incluir encabezados.
- Utilizar una codificación adecuada, preferentemente UTF-8.
- Escapar correctamente comas, comillas y saltos de línea.
- Mantener los caracteres especiales y acentos.
- Aplicar un tratamiento apropiado a los valores nulos.
- Prevenir la inyección de fórmulas en aplicaciones de hojas de cálculo.
- Exportar únicamente las columnas autorizadas.

Cuando sea necesario mejorar la compatibilidad con Excel, evaluar la
inclusión de una marca BOM UTF-8 y comprobar sus efectos sobre los
consumidores del archivo.

No alterar los datos originales de la base de datos para preparar
una exportación.

## 5. Comportamiento de los botones de exportación

Utilizar etiquetas explícitas y consistentes:

- Exportar Excel.
- Exportar PDF.
- Exportar CSV.

Los botones deben seguir el diseño visual existente del sistema.

Cada botón debe ejecutar una exportación real en el formato anunciado.

No mostrar botones que no tengan una implementación funcional.

La descarga debe utilizar un nombre de archivo descriptivo, por ejemplo:

- `niveles_2026-10-16.xlsx`
- `reporte_asistencias_2026-10-16.pdf`
- `docentes_2026-10-16.csv`

Los nombres anteriores son ejemplos; deben adaptarse al módulo y a
la fecha real de generación.

Enviar los encabezados HTTP apropiados para el tipo de archivo descargado.

Evitar que mensajes de depuración, advertencias PHP o contenido HTML
se mezclen con los bytes del archivo exportado.

## 6. Exportación de resultados filtrados y completos

Las exportaciones deben respetar la búsqueda, los filtros y los permisos
del usuario.

Cuando sea pertinente, proporcionar dos opciones claramente
diferenciadas:

1. Exportar resultados filtrados.
2. Exportar todos los registros autorizados.

No confundir "todos los registros" con acceso ilimitado a la información.

La exportación completa también debe respetar la autorización del usuario,
el alcance de sus permisos y las restricciones del módulo.

### Reglas

- Si se filtra por Activos, exportar únicamente los registros activos.
- Si se filtra por Inactivos, exportar únicamente los registros inactivos.
- Si se filtra por un periodo, respetar el periodo seleccionado.
- Si se busca un código o nombre, respetar el criterio de búsqueda.
- Si se combinan varios filtros, aplicar todos los filtros seleccionados.
- Si no existen resultados, informar adecuadamente y evitar generar
  un reporte que represente falsamente información inexistente.

Los filtros recibidos desde el navegador deben validarse nuevamente
en el servidor.

No confiar exclusivamente en los filtros aplicados mediante JavaScript.

## 7. Arquitectura y reutilización

Respetar la arquitectura y las convenciones existentes del proyecto
ASISTENCIA QR.

### PHP

- Mantener compatibilidad con PHP 8.2.
- Utilizar PDO para el acceso a MySQL.
- Separar responsabilidades cuando la arquitectura del módulo lo permita.
- Reutilizar consultas y funciones existentes cuando sea apropiado.
- Evitar duplicar la lógica de filtrado entre la tabla y los exportadores.
- No crear archivos vacíos.
- No introducir puntos de entrada redundantes sin justificación.
- No crear subcarpetas dentro de los módulos cuando las reglas del
  proyecto exijan que sus archivos PHP estén directamente en la
  carpeta del módulo.

### CSS y JavaScript

Mantener separados los recursos visuales y de interacción de acuerdo
con la organización existente.

En ASISTENCIA QR, respetar las rutas de assets definidas por el proyecto.

No incorporar CSS o JavaScript innecesario dentro de los archivos PHP
si el proyecto ya utiliza archivos externos para esas responsabilidades.

El JavaScript puede mejorar la experiencia del usuario, pero nunca
debe sustituir las validaciones y controles del servidor.

### Consultas compartidas

Siempre que sea viable, reutilizar una misma lógica de consulta para
obtener los registros mostrados y los exportados.

La consulta debe seleccionar explícitamente las columnas necesarias
en lugar de utilizar `SELECT *` cuando ello permita controlar mejor
la información expuesta.

Para conjuntos de datos extensos, evaluar paginación, procesamiento
por bloques y consumo de memoria.

No cargar indiscriminadamente cantidades ilimitadas de registros
en memoria.

## 8. Seguridad y autorización

Toda exportación debe protegerse como cualquier otra operación
del sistema.

### Autenticación y autorización

- Verificar que exista una sesión válida.
- Comprobar el rol y los permisos del usuario.
- Reutilizar el mecanismo de autenticación existente.
- No confiar en que ocultar un botón impide el acceso al exportador.
- Validar la autorización en el servidor en cada solicitud de descarga.

### Validación de entradas

- Validar identificadores.
- Validar estados y filtros permitidos.
- Validar fechas y rangos.
- Utilizar consultas preparadas.
- No interpolar entradas no confiables en SQL.
- No permitir que parámetros arbitrarios determinen columnas SQL,
  tablas o expresiones de ordenación.

### Protección de datos

No exportar información sensible o innecesaria, incluyendo:

- Contraseñas.
- Hashes de contraseñas.
- Tokens de sesión.
- Tokens CSRF.
- Credenciales.
- Información privada no autorizada.
- Columnas internas que no formen parte del reporte permitido.

### CSRF

Aplicar protección CSRF a las operaciones de modificación de datos
y a las solicitudes de exportación que, por el diseño de la aplicación,
lo requieran.

No asumir que toda descarga GET necesita el mismo mecanismo que una
operación POST. Evaluar el flujo real y mantener la protección adecuada
sin debilitar los controles existentes.

### Inyección de fórmulas

Tratar como no confiables los datos exportados a CSV y hojas de cálculo.

Evaluar y neutralizar los valores que puedan interpretarse como fórmulas
por aplicaciones compatibles con hojas de cálculo, especialmente los
que comiencen con caracteres como:

- `=`
- `+`
- `-`
- `@`

Aplicar la protección de acuerdo con el formato y sin alterar
innecesariamente los valores originales almacenados en MySQL.

## 9. Integridad de los datos

Las funciones de búsqueda, filtrado y exportación son operaciones
de consulta y no deben modificar los registros originales.

Por defecto:

- No insertar registros durante una exportación.
- No actualizar registros durante una exportación.
- No eliminar registros durante una exportación.
- No cambiar estados automáticamente.
- No modificar el esquema de MySQL para facilitar una descarga.

Si el módulo también permite altas, ediciones o cambios de estado,
esas operaciones deben seguir sus propias validaciones y reglas de
integridad referencial.

No utilizar datos ficticios para aparentar que una exportación funciona.

## 10. Diseño y experiencia de usuario

Mantener una interfaz coherente con el diseño existente de ASISTENCIA QR.

Cuando corresponda, presentar:

- Barra de búsqueda.
- Filtros disponibles.
- Indicador de filtros activos.
- Opción para limpiar los filtros.
- Cantidad de registros encontrados.
- Botones de exportación.
- Mensajes de error y éxito.
- Indicadores de carga cuando sean necesarios.

Los mensajes deben ser claros y no mostrar detalles internos,
consultas SQL, rutas privadas o credenciales.

Si una exportación falla, informar al usuario sin revelar información
sensible.

Los controles deben ser accesibles mediante teclado y utilizar etiquetas
comprensibles.

No introducir cambios visuales amplios que no sean necesarios para
implementar la funcionalidad solicitada.

## 11. Aplicación permanente de esta skill

Antes de desarrollar o modificar un módulo con listados, tablas,
consultas o reportes, revisar esta skill y aplicar sus reglas
cuando sean pertinentes.

Inspeccionar las instrucciones globales y las instrucciones del
proyecto que existan antes de modificarlas.

Si el mecanismo de instrucciones de Antigravity permite establecer
reglas generales compatibles con el proyecto, proponer o incorporar
una referencia breve a esta skill sin sobrescribir instrucciones
existentes ni crear reglas duplicadas.

La regla general debe indicar que:

- Los módulos con datos tabulares o reportes deben evaluar la búsqueda
  y los filtros pertinentes.
- Deben evaluar las exportaciones a Excel, PDF y CSV.
- Las exportaciones deben respetar filtros, permisos y seguridad.
- Debe consultarse la skill `exportaciones-reportes` antes de realizar
  estos cambios.

No afirmar que la activación automática está configurada sin haber
comprobado el mecanismo real de Antigravity.

Si no existe activación automática compatible o no se ha podido verificar,
indicarlo expresamente.

En ese caso, invocar la skill de forma explícita en los prompts de
desarrollo, por ejemplo:

"Consulta y aplica la skill `exportaciones-reportes` junto con las
instrucciones generales del proyecto antes de modificar este módulo."

La existencia de esta skill no sustituye las instrucciones generales
ni las skills de seguridad, revisión PHP o prevención de pérdida de datos.

## 12. Compatibilidad con otras skills

Cuando estén disponibles y sean pertinentes, combinar esta skill con:

- `php-mysql-review`: revisión de PHP, PDO, validaciones y seguridad.
- `accidental-data-loss-prevention`: prevención de pérdida de datos
  y preservación de cambios existentes.
- Otras skills del proyecto que sean aplicables a la tarea.

No duplicar sus responsabilidades ni modificar sus archivos sin
necesidad.

Si dos instrucciones entran en conflicto, preservar primero la seguridad,
la integridad de los datos y las reglas específicas del proyecto.

## 13. Pruebas y verificación

Después de implementar una funcionalidad de exportación:

1. Ejecutar `php -l` sobre los archivos PHP modificados.
2. Comprobar que los filtros funcionen con datos reales.
3. Verificar que las exportaciones respeten los filtros seleccionados.
4. Verificar que los formatos XLSX, PDF y CSV generados sean válidos.
5. Comprobar los caracteres especiales y los encabezados.
6. Probar el comportamiento cuando no hay resultados.
7. Comprobar que un usuario sin permisos no pueda descargar los datos.
8. Revisar los errores y las advertencias PHP.
9. Confirmar que las exportaciones no modifican los datos de MySQL.
10. Verificar las rutas y los nombres de archivo descargados.

Cuando sea posible, probar también valores con comas, comillas, saltos
de línea, acentos y caracteres que puedan provocar inyección de fórmulas.

No afirmar que una prueba pasó si no se ejecutó realmente.

Distinguir claramente entre:

- Pruebas ejecutadas y aprobadas.
- Pruebas ejecutadas y fallidas.
- Pruebas pendientes.
- Pruebas que requieren validación manual en el navegador.

## 14. Informe final de implementación

Al finalizar una tarea que utilice esta skill, informar:

- Archivos creados.
- Archivos modificados.
- Funciones implementadas.
- Formatos de exportación disponibles.
- Filtros soportados.
- Bibliotecas utilizadas.
- Dependencias nuevas, si las hubiera.
- Pruebas ejecutadas y resultados reales.
- Problemas pendientes.
- Verificaciones que requieran intervención manual.

No avanzar a otros módulos si el usuario ha solicitado implementar
y revisar únicamente un módulo.

## 15. Principio general

La prioridad es entregar exportaciones funcionales, seguras y coherentes
con la información real de la base de datos.

No sacrificar la integridad referencial, los permisos de acceso,
la seguridad ni la arquitectura existente para simplificar una descarga.

Implementar únicamente las funciones pertinentes al módulo, reutilizar
los componentes existentes y verificar los resultados antes de dar
por terminada la tarea.