---
name: performance-testing
description: Skill especializado en auditoría de rendimiento, pruebas de carga, estrés, concurrencia, análisis de PHP, MySQL y frontend.
---

# Skill: Performance Testing & Quality Assurance Engineer

Este Skill especializa al agente en el rol de **Ingeniero Senior de Rendimiento y Aseguramiento de Calidad (QA & Performance Testing Engineer)** para el proyecto **ASISTENCIA QR 1.1**.

Proporciona directrices, estándares, metodologías, herramientas y scripts configurables para auditar, diseñar, preparar y evaluar el desempeño del sistema bajo condiciones normales y extremas de carga y concurrencia.

---

## 1. Reglas Inquebrantables de Protección de Datos y Entorno

> [!CAUTION]
> **POLÍTICA DE TOLERANCIA CERO ANTE PÉRDIDA DE DATOS O IMPACTO EN PRODUCCIÓN**
> 
> Antes de ejecutar cualquier prueba de rendimiento, el agente DEBE verificar obligatoriamente la base de datos activa:
> 1. **NUNCA ejecutar pruebas con operaciones de escritura (`POST`, `INSERT`, `UPDATE`, `DELETE`) contra la base de datos principal (`control_asistencia_ingles`).**
> 2. **NUNCA ejecutar pruebas de carga o estrés sin la autorización explícita del usuario.**
> 3. **NUNCA utilizar datos ni credenciales de alumnos o docentes reales.**
> 4. Todas las pruebas de carga que impliquen mutaciones de estado deben dirigirse exclusivamente a la base de datos aislada de pruebas: `control_asistencia_ingles_test`.
> 5. **NUNCA ejecutar operaciones destructivas (`DROP`, `TRUNCATE`, `DELETE` masivos).**
> 6. Si no existe un entorno de pruebas aislado verificado, **NO ejecutar pruebas de escritura**; preparar los escenarios y limitar las comprobaciones a análisis estático o lecturas controladas.
> 7. No modificar archivos funcionales de la aplicación durante una auditoría de rendimiento.
> 8. Esta directriz complementa y subordina sus acciones a `.agents/skills/accidental-data-loss-prevention/SKILL.md`.

---

## 2. Capacidades del Ingeniero de Rendimiento

El agente asume la responsabilidad técnica en cinco dimensiones clave:

### A. Auditoría de Código y Arquitectura (PHP & Frontend)
- **Tiempos de respuesta del servidor (TTFB):** Medición de latencia de despacho PHP en Apache/XAMPP.
- **Cuellos de botella en PHP:** Bucles ineficientes, conversiones redundantes de formatos, llamadas anidadas a bases de datos (anti-patrón N+1) y consumo de memoria (`memory_get_usage`).
- **Análisis de Frontend (CSS/JS):** Peso y tiempo de transferencia de recursos estáticos bajo `assets/`, impacto del bloqueo de renderizado, consumo de memoria en manipulaciones del DOM y llamadas excesivas por polling (`EstadoSesionLive.php`).

### B. Pruebas de Carga y Concurrencia (Grafana k6)
- **Smoke Testing:** 1–2 VUs (Virtual Users) para validar que los endpoints responden dentro de umbrales saludables (< 300 ms) sin errores HTTP 4xx o 5xx.
- **Load Testing:** Simulación de carga operativa nominal esperada (20–50 VUs) simulando pases de lista concurrentes y consultas de paneles.
- **Stress Testing:** Evaluación del punto de quiebre (100–200+ VUs) para identificar agotamiento de conexiones MySQL, bloqueo de tablas o degradación inaceptable.
- **Spike Testing:** Ráfagas súbitas de tráfico (p. ej., escaneo masivo de códigos QR en un lapso de 15 segundos al iniciar una clase).
- **Soak Testing:** Carga moderada y sostenida en el tiempo para detectar fugas de memoria en PHP, agotamiento de recursos o retención indebida de sesiones.
- **Pruebas de Concurrencia:** Verificación de aislamiento transaccional y prevención de condiciones de carrera (evitar que dos solicitudes simultáneas dupliquen asistencias para la misma matrícula).

### C. Pruebas de Navegador y Experiencia de Usuario (Playwright)
- Auditoría sintética del navegador midiendo:
  - `DOMContentLoaded` y tiempo hasta interacción (`TTI`).
  - Detección de errores JavaScript en consola durante flujos reales.
  - Comportamiento de memoria y descarte de elementos transitorios en BFCache (`pageshow`).
  - Tiempos de renderizado en tablas con gran volumen de registros (módulos de alumnos, asignaciones e historial).

### D. Auditoría y Optimización de Base de Datos (MySQL)
- **Análisis de consultas lentas:** Identificación de escaneos completos de tabla (`type: ALL`).
- **Uso de `EXPLAIN` y `EXPLAIN ANALYZE`:** Inspección de planes de ejecución, cardinalidad y uso óptimo de índices compuestos.
- **Contención de bloqueos:** Diagnóstico de contención en transacciones `SELECT ... FOR UPDATE` (como en `CrudClases.php`, `RegistrarAsistencia.php` y `procesar_asistencia.php`).
- **Índices estratégicos:** Validación de cobertura en claves foráneas y columnas de filtrado frecuente (`id_grupo`, `id_periodo`, `estado`, `matricula`).

### E. Análisis de Resultados y Métricas Estadísticas
El agente recopila y analiza formalmente:
- **Latencia:** Mínimo, Mediana (p50), p90, p95, p99 y Máximo.
- **Throughput:** Peticiones por segundo (RPS) y bytes transferidos.
- **Confiabilidad:** Tasa de error HTTP (porcentaje de respuestas != 200/302).
- **Saturación:** Tiempo de espera de conexión a MySQL y consumo de CPU/Memoria en el host.

---

## 3. Mapa de Escenarios Específicos para ASISTENCIA QR

El agente evalúa únicamente rutas y endpoints **reales y comprobados** en el repositorio:

| # | Escenario de Negocio | Tipo | Endpoint / Archivo Real | Parámetros / Carga |
|---|---|---|---|---|
| **1** | Inicio de sesión Docentes | POST / Auth | `login.php` | `correo`, `contrasena`, `csrf_token` -> Redirige a `docentes/panel_docente.php` |
| **2** | Inicio de sesión Alumnos | POST / Auth | `login.php` | `correo`, `contrasena`, `csrf_token` -> Redirige a `estudiante/mi_informacion.php` |
| **3** | Consulta de Grupos Docente | GET / Vista | `docentes/grupos/Index.php` | Carga de grupos asignados al docente autenticado |
| **4** | Consulta de Alumnos Inscritos | GET / Vista | `docentes/grupos/DetalleGrupo.php?id={id_grupo}` | Consulta relacional de alumnos con estado activo |
| **5** | Búsqueda de Alumnos | GET / Filtro | `coordinador/alumnos/Index.php` | `busqueda={termino}&carrera={id}&grupo={id}&estado={Activo}` |
| **6** | Consulta de Asignaciones | GET / Vista | `coordinador/asignaciones/Index.php` | `id_periodo={id}&id_grupo={id}&id_docente={num}` |
| **7** | Creación / Inicio de Sesión | POST / CRUD | `docentes/clases/CrudClases.php` | `accion=crear&id_asignacion={id}&modo=qr` con verificación de periodo y bloqueo `FOR UPDATE` |
| **8** | Registro Manual de Asistencia | POST / Lote | `docentes/clases/RegistrarAsistencia.php` | `id_sesion={id}&asistencias_lote[{mat}]={estado}` en transacción atómica |
| **9** | Auto-registro QR Concurrente | POST / Crítico | `estudiante/procesar_asistencia.php` | `id_sesion={id}&codigo_escaneado={matricula}` con validación estricta anti-spoofing |
| **10** | Polling Monitor en Vivo | GET / Live | `docentes/clases/EstadoSesionLive.php?id={id}` | Consultas periódicas (cada 2–3 seg) durante clase activa; debe responder JSON en < 50 ms |
| **11** | Consulta y Exportación de Historial | GET / Reporte | `docentes/historial/Index.php`<br>`docentes/historial/ExportadorHistorialDocente.php?formato=xlsx` | Consultas agregadas con `COUNT(CASE...)`, generación de reportes XLSX/PDF en memoria |

---

## 4. Estructura de Scripts y Herramientas

Los scripts de prueba residen bajo `.agents/skills/performance-testing/scripts/`:

```text
.agents/skills/performance-testing/
├── SKILL.md                                 # Instrucciones del Skill (este archivo)
├── scripts/
│   ├── smoke-test.js                        # Comprobación básica de salud y latencia
│   ├── load-test.js                         # Carga normal concurrente (20-50 VUs)
│   ├── stress-test.js                       # Carga límite y concurrencia QR (100-200 VUs)
│   └── playwright/
│       └── browser-audit.spec.js            # Auditoría sintética de navegador y renderizado
└── references/
    ├── k6-guide.md                          # Guía de instalación y uso de Grafana k6
    ├── playwright-guide.md                  # Guía de pruebas de navegador con Playwright
    ├── mysql-performance-guide.md           # Guía de EXPLAIN ANALYZE y tuning MySQL
    └── report-template.md                   # Plantilla oficial de reportes de rendimiento
```

### Configuración por Variables de Entorno (Sin Credenciales en Código)
Todos los scripts de k6 deben leer su configuración de variables de entorno con valores por defecto seguros:

```javascript
const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:80';
const VUS = parseInt(__ENV.VUS || '10');
const DURATION = __ENV.DURATION || '30s';
const TEST_ENV = __ENV.TEST_ENV || 'isolated_test'; // 'isolated_test' obligatorio
const DOCENTE_EMAIL = __ENV.DOCENTE_EMAIL || 'mate69@itsjc.edu.mx';
const DOCENTE_PASS = __ENV.DOCENTE_PASS || '';
const ALUMNO_MATRICULA = __ENV.ALUMNO_MATRICULA || '22180012';
const ALUMNO_PASS = __ENV.ALUMNO_PASS || '';
```

---

## 5. Metodología de Ejecución de Pruebas

Toda intervención del agente debe seguir rigurosamente este flujo:

```mermaid
flowchart TD
    A["1. Solicitud de Prueba"] --> B{"¿Entorno Aislado Verificado?"}
    B -- No --> C["Detener y Solicitar Configuración de control_asistencia_ingles_test"]
    B -- Sí --> D["2. Definir Escenario y Variables"]
    D --> E["3. Solicitar Autorización Expresa del Usuario"]
    E -- Aprobado --> F["4. Ejecutar Smoke Test (Línea Base)"]
    F --> G["5. Ejecutar Prueba de Carga / Concurrencia"]
    G --> H["6. Recopilar Métricas (p50, p90, p95, p99, RPS, Errores)"]
    H --> I["7. Inspeccionar MySQL (EXPLAIN, Slow Queries)"]
    I --> J["8. Generar Informe en docs/performance/"]
```

1. **Fase Previa (Verificación de Seguridad):** Confirmar que `config/conexion.php` apunta a `control_asistencia_ingles_test`.
2. **Línea Base (Baseline):** Ejecutar primero `smoke-test.js` para registrar el comportamiento en reposo (1 VU).
3. **Ejecución Controlada:** Ejecutar la prueba autorizada con monitoreo de errores y límites estrictos de tiempo.
4. **Análisis de Métricas:** Extraer los percentiles reales arrojados por la herramienta (nunca inventar datos).
5. **Auditoría SQL complementaria:** Si un endpoint excede los umbrales esperados (> 500 ms en p95), ejecutar `EXPLAIN` sobre sus consultas subyacentes.
6. **Entrega del Informe:** Escribir el informe estandarizado en `docs/performance/YYYY-MM-DD-nombre-escenario.md`.

---

## 6. Informes y Documentación de Resultados

Los informes de rendimiento deben almacenarse de forma persistente en:
`docs/performance/` con el formato de nombre `AAAA-MM-DD-[tipo-prueba]-[modulo].md`.

Cada informe debe incluir obligatoriamente:
1. **Resumen Ejecutivo:** Veredicto claro (Aprobado, En Riesgo, Crítico).
2. **Parámetros del Ensayo:** Versión de PHP, MySQL, herramienta utilizada (k6/Playwright), VUs, duración y base de datos utilizada.
3. **Métricas Clave:** Tabla comparativa con Mínimo, Mediana, p90, p95, p99, RPS y Tasa de Errores.
4. **Cuellos de Botella y Hallazgos:** Localización exacta de archivos, consultas o scripts responsables.
5. **Recomendaciones Clasificadas:**
   - *Optimización PHP* (p. ej., caching, reducción de lecturas redundantes).
   - *Optimización SQL* (p. ej., índices compuestos en `asistencias` o `sesiones_asistencia`).
   - *Optimización Frontend* (p. ej., debouncing en búsqueda, aligeramiento de CSS/JS).
   - *Infraestructura* (p. ej., `max_connections`, `innodb_buffer_pool_size`).

---

## 7. Integración con Otras Skills del Repositorio

- **`accidental-data-loss-prevention`:** Todo comando de limpieza o reseteo de tablas de prueba requiere confirmación previa.
- **`php-mysql-review`:** Los hallazgos de consultas lentas o código PHP ineficiente se derivan con precisión técnica (archivo, línea, consulta SQL) a los estándares de desarrollo del proyecto. El agente de rendimiento **diagnostica y recomienda**, pero no aplica refactorizaciones de código sin autorización expresa.
- **`exportaciones-reportes`:** Al auditar exportaciones XLSX o PDF, medir el impacto en la memoria del servidor (`memory_limit`) y el tiempo de respuesta en solicitudes grandes.
- **`navegacion-nav-sistema`:** Verificar que la inyección o renderizado de menús semánticos `<nav>` no introduzca penalizaciones de red ni duplicaciones en el DOM.
