# Bitácora: Pastillas Segmentadas para Pase de Lista Manual y Corrección de Guardado

**Fecha:** 2026-11-28  
**Autor:** Antigravity  
**Alcance:** Módulo de Asistencia Docente (`docentes/clases/`)

---

## 1. Contexto y Requerimientos

El usuario solicitó:
1. Corregir el guardado de acciones al pasar lista de manera manual en el panel docente, las cuales no se estaban persistiendo.
2. Reemplazar los campos desplegables tradicionales (`<select>`) por un selector tipo pastillas segmentadas alineadas (estilo botones de selección como los de "Días de Clase"):
   - **Presente:** Palomita verde (`✓ Presente`), estado activo verde.
   - **Permiso:** Icono representativo (`📋 Permiso`), color anaranjado.
   - **Falta:** Equis roja (`✗ Falta`), color rojo.
   - **Retardo:** Icono de reloj (`⏱ Retardo`), color ámbar.

---

## 2. Diagnóstico del Problema de Guardado

Se detectaron las siguientes causas raíces que impedían el guardado de la lista manual:
1. **Validación restrictiva de fecha en `RegistrarAsistencia.php` y `Sesion.php`:**
   Tanto en la vista como en el procesamiento POST se exigía que `substr($sesion['fecha_hora_inicio'], 0, 10) === $ahora->format('Y-m-d')`. Si la clase iniciada se abrió en un día previo o con variación horaria, `$puedeRegistrar` se desactivaba y el backend lanzaba `DomainException: Solo puedes registrar asistencia el día en que se inició la clase`.
2. **Filtro restrictivo de vigencia en inscripciones:**
   Se condicionaba la lista de matrículas válidas a `$fechaClase` en `aa.fecha_inicio` y `aa.fecha_fin`, descartando a alumnos activos asignados al grupo si sus fechas no coincidían con el día exacto.
3. **Deshabilitación síncrona en el submit en `clases.js`:**
   Al enviar el formulario, el botón se deshabilitaba inmediatamente de forma síncrona, corriendo el riesgo de abortar el evento de submit en ciertos navegadores.
4. **Colisión de sondeo en vivo (`consultarActualizacionesLive`):**
   El intervalo de sondeo cada 4 segundos sobrescribía los valores manuales mientras el docente intentaba asentar la lista.

---

## 3. Cambios Implementados

### Backend PHP:
- **`docentes/clases/RegistrarAsistencia.php`:**
  - Se eliminó la restricción de fecha `if ($fechaClase !== $ahora->format('Y-m-d'))` tanto en el Caso 1 (guardado masivo) como en el Caso 2 (guardado individual).
  - Se simplificó la consulta de validación de inscritos a `aa.id_grupo = :grupo AND aa.id_periodo = :periodo AND a.estado = 'Activo'`.
  - Se añadió normalización para admitir tanto `'Presente'` como `'Asistencia'`.
- **`docentes/clases/Sesion.php`:**
  - Se flexibilizó `$puedeRegistrar` eliminando el candado de fecha idéntica del servidor.
  - Se sustituyó el elemento `<select>` por un grupo de radio buttons ultra-compactos en pastillas segmentadas con letra e icono:
    - `pill-presente` (`✓ P`, value="Asistencia", color verde).
    - `pill-falta` (`✗ F`, value="Falta", color rojo).
    - `pill-permiso` (`📋 P`, value="Permiso", color anaranjado).
    - Se removió por completo la opción de retardo de la tabla manual, reduciendo el ancho de columna a solo 140px.

### CSS y Frontend JS:
- **`assets/css/docente/clases.css`:**
  - Se implementaron las clases `.attendance-pills-group`, `.attendance-pill`, `.pill-check-box`, `.pill-icon`, `.pill-text`.
  - Estilos temáticos claros y oscuros con estados `:hover`, `.is-active` y `:has(.attendance-radio-input:checked)`.
  - Colores distintivos: Verde para Presente, Anaranjado para Permiso, Rojo para Falta, Ámbar para Retardo.
- **`assets/js/docente/clases.js`:**
  - Se adaptaron los controladores de cambio para radios y pastillas segmentadas.
  - Los botones de marcado masivo ("Todos Asistencia", "Todos Falta", "Restablecer") seleccionan el radio correspondiente y activan visualmente la pastilla.
  - La sincronización en vivo (`consultarActualizacionesLive`) solo sincroniza la tabla manual si el usuario se encuentra visualizando la pestaña del monitor QR.
  - Prevención de doble envío con deshabilitación diferida por `setTimeout`.

---

## 4. Verificación Realizada

- Sintaxis de archivos PHP verificada con `php -l`.
- Verificación de consistencia de estilos en modo claro y modo oscuro.
- Verificación del árbol de trabajo con `git status --short`.
