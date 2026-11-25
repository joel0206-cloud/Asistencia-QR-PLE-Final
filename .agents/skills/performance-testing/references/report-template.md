# Plantilla Oficial de Informe de Rendimiento

Guarda los informes generados en `docs/performance/AAAA-MM-DD-[tipo-prueba]-[modulo].md`.

---

```markdown
# Informe de Rendimiento: [Título del Escenario]

- **Fecha de Ejecución:** AAAA-MM-DD HH:MM
- **Herramienta:** Grafana k6 / Playwright / MySQL EXPLAIN
- **Entorno Evaluado:** Localhost (XAMPP Apache 2.4, PHP 8.2, MySQL 8.4)
- **Base de Datos:** control_asistencia_ingles_test (Aislada)
- **Responsable:** Performance Testing Engineer (Antigravity QA)

---

## 1. Resumen Ejecutivo

- **Estado General:** [APROBADO / EN RIESGO / CRÍTICO]
- **Cumplimiento de Umbrales:** [X / Y métricas dentro de lo esperado]
- **Conclusión Rápida:** [1 a 2 párrafos resumiendo el comportamiento bajo carga]

---

## 2. Configuración y Parámetros del Ensayo

| Parámetro | Valor |
|---|---|
| Tipo de Prueba | Smoke / Load / Stress / Spike / Soak |
| Usuarios Virtuales (VUs) | X concurrentes |
| Duración Total | X minutos / segundos |
| Endpoints Auditados | [Lista de URLs o archivos evaluados] |
| Tasa de Peticiones Máxima | X RPS |

---

## 3. Resultados Cuantitativos

| Métrica | Valor Observado | Umbral Esperado | Estado |
|---|---|---|---|
| **Peticiones Totales** | X | N/A | OK |
| **Throughput (RPS)** | X req/s | > X req/s | OK / Alerta |
| **Tasa de Errores HTTP** | X.XX % | < 1.0 % | OK / Falló |
| **Latencia Mínima** | X ms | N/A | OK |
| **Latencia Mediana (p50)** | X ms | < 250 ms | OK / Alerta |
| **Latencia p90** | X ms | < 500 ms | OK / Alerta |
| **Latencia p95** | X ms | < 800 ms | OK / Alerta |
| **Latencia p99** | X ms | < 1500 ms | OK / Alerta |
| **Latencia Máxima** | X ms | < 3000 ms | OK / Alerta |

---

## 4. Cuellos de Botella y Hallazgos Detectados

### A. Capa de Aplicación (PHP)
- [Detallar tiempos de ejecución, bucles costosos o consumo de memoria]

### B. Capa de Base de Datos (MySQL)
- [Detallar consultas con type: ALL, contención de FOR UPDATE o tiempos altos de bloqueo]

### C. Capa de Frontend (Navegador)
- [Detallar tamaño de payload, errores JS o tiempos DOMContentLoaded]

---

## 5. Recomendaciones y Acciones de Mitigación

1. **[Optimización PHP]**: [Descripción de la sugerencia]
2. **[Optimización SQL]**: [Índices o reescritura de consultas propuestas]
3. **[Frontend]**: [Ajustes en CSS/JS o estrategia de polling]
4. **[Infraestructura]**: [Ajustes recomendados para my.ini o httpd.conf si aplica]

---

## 6. Historial de Comparación (Línea Base vs Actual)

| Fecha de Prueba | VUs | p95 Latencia | Tasa de Error | Notas |
|---|---|---|---|---|
| AAAA-MM-DD | X | X ms | X % | [Línea base inicial] |
| Actual | X | X ms | X % | [Resultado actual] |
```
