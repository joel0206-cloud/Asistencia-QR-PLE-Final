# Bitácora: Actualización Masiva de Alumnos y Armonización Visual

**Fecha:** 2026-11-29  
**Módulo:** Coordinador > Directorio de Alumnos (`coordinador/alumnos/`)

## 1. Contexto y Objetivos
- Se solicitó implementar un flujo para **actualizar alumnos masivamente** mediante archivos CSV o Excel (`.xlsx`), asegurando:
  1. **Inmutabilidad absoluta de la matrícula:** La columna `MATRÍCULA` solo funciona como identificador / llave `WHERE` en la base de datos.
  2. **Cero inserciones:** Si una matrícula no existe en la base de datos, la fila es catalogada como error/rechazada (no se crean alumnos nuevos).
  3. **Identidad visual idéntica a `ImportarAlumnos.php`:** Replicar la estructura de encabezado, breadcrumb, tarjeta principal (`.ia-card`), zona drag & drop (`.ia-dropzone`), chips de formato, tabla guía de especificaciones con descarga de plantillas oficiales y padrón vigente.
  4. **Expansión de ancho en escritorio:** Ampliar los contenedores de importación y actualización masiva (`.ia-importar-container`) para abarcar prácticamente todo el panel (`max-width: min(1680px, 98%)`), eliminando la restricción estrecha anterior (`1100px`).
  5. **Diseño móvil responsivo y pulido:** Preservar intacta la experiencia en smartphones y tablets (`<= 767px`), añadiendo scroll horizontal fluido en tablas (`.ia-table`, `.ia-preview-table`), apilamiento vertical de acciones y compatibilidad completa con temas claro y oscuro.

## 2. Archivos Creados y Modificados
- `coordinador/alumnos/ActualizarMasivoAlumnos.php` (Nuevo): Vista y controlador con proceso seguro en dos etapas (Análisis de cambios ➔ Confirmación transaccional con balance de modificaciones).
- `coordinador/alumnos/CrudActualizacionMasiva.php` (Nuevo): Lógica de lectura, cotejo contra datos actuales de BD, rechazo de matrículas inexistentes y ejecución de `UPDATE` por lotes transaccionales con PDO.
- `assets/js/coordinador/actualizar_masivo_alumnos.js` (Nuevo): Control de envío único, confirmación accesible y soporte para BFCache.
- `assets/css/coordinador/importar_alumnos.css`: Ajuste de ancho de contenedor (`max-width: min(1680px, 98%)`) y estilos para badges de matrícula bloqueada y códigos de error en modos claro y oscuro.
- `assets/css/compartido/mobile.css`: Reglas responsivas para `.ia-importar-container` en pantallas móviles (`<= 767px`).
- `assets/js/coordinador/importar_alumnos.js`: Vinculación unificada del botón de envío.
- `coordinador/alumnos/Index.php`: Incorporación del botón secundario de acción "Actualización Masiva" en la barra de herramientas del directorio.

## 3. Pruebas Realizadas
- `php -l` en todos los archivos PHP creados y modificados (0 errores de sintaxis).
- `node -c` en archivos JavaScript (0 errores).
- Verificación transaccional en base de datos (`scratch/test_actualizacion_masiva.php`):
  - Detección de cambios campo por campo (teléfono, grupo, carrera).
  - Rechazo de matrículas no encontradas sin realizar ningún `INSERT`.
  - Inmutabilidad estricta de la columna `matricula`.
