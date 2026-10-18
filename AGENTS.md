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

