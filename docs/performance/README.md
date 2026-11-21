# Informes de Rendimiento y Calidad - ASISTENCIA QR

Este directorio almacena los reportes estandarizados de pruebas de rendimiento, auditorías de carga, estrés, concurrencia y perfiles de base de datos ejecutados sobre el proyecto.

---

## 1. Convención de Nomenclatura de Archivos

Los informes se archivan con la fecha ISO y el tipo de prueba:

`AAAA-MM-DD-[smoke|load|stress|spike|browser]-[modulo].md`

Ejemplos:
- `2026-11-17-smoke-test-linea-base.md`
- `2026-11-17-load-test-monitoreo-vivo.md`
- `2026-11-17-stress-test-concurrencia-qr.md`

---

## 2. Reglas de Preservación de Historial

- Los informes históricos **no deben eliminarse ni sobrescribirse**. Cada ejecución representa una fotografía del rendimiento en un momento temporal determinado.
- Para comparar el impacto de una optimización, consultar la sección 6 (*Historial de Comparación*) del informe más reciente contrastándolo con la línea base anterior.
- Los informes **no deben contener contraseñas reales ni datos sensibles** de usuarios o estudiantes.
