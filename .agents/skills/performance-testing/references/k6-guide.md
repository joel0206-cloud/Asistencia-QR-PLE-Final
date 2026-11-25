# Guía de Instalación y Uso de Grafana k6

Grafana k6 es una herramienta moderna de código abierto para pruebas de carga, estrés y rendimiento desarrollada en Go y programable mediante JavaScript (ES6).

---

## 1. Métodos de Instalación en Windows

### Opción A: Mediante Winget (Recomendada en Windows 10/11)
Abre PowerShell o Terminal con permisos de administrador:
```powershell
winget install k6 --source winget
```

### Opción B: Mediante Chocolatey
```powershell
choco install k6
```

### Opción C: Descarga Directa del Binario (.zip / .msi)
1. Descarga el instalador o binario zip desde: https://github.com/grafana/k6/releases
2. Extrae `k6.exe` y colócalo en una carpeta accesible en tu variable de entorno `PATH` (p. ej., `C:\Program Files\k6\` o `C:\tools\k6\`).

### Verificación de Instalación
```powershell
k6 version
```
Debe responder con una versión similar a: `k6 v0.50.0 (...)`.

---

## 2. Parámetros y Opciones Clave de Ejecución

k6 permite inyectar variables de entorno mediante el modificador `-e`:

```powershell
# Ejecución básica de Smoke Test
k6 run -e BASE_URL="http://localhost/ASISTENCIA%20QR" .agents/skills/performance-testing/scripts/smoke-test.js

# Ejecución con número personalizado de usuarios virtuales y duración
k6 run -e BASE_URL="http://localhost/ASISTENCIA%20QR" -e VUS=10 -e DURATION="45s" .agents/skills/performance-testing/scripts/smoke-test.js

# Ejecución con salida a archivo JSON o CSV para análisis posterior
k6 run --out json=docs/performance/smoke_metrics.json .agents/skills/performance-testing/scripts/smoke-test.js
```

---

## 3. Glosario de Métricas y Percentiles

| Métrica | Descripción técnica | Umbral recomendado en ASISTENCIA QR |
|---|---|---|
| **`http_req_duration`** | Tiempo total transcurrido desde el envío hasta recibir el último byte. | Mediana < 300 ms, p95 < 800 ms |
| **`http_req_failed`** | Porcentaje de respuestas fallidas (códigos != 2xx/3xx). | < 1% en carga nominal; < 5% en estrés |
| **`http_req_waiting` (TTFB)** | Time to First Byte: tiempo que tarda PHP en procesar y emitir el primer byte. | < 250 ms |
| **`vus`** | Cantidad de usuarios virtuales concurrentes activos en ese segundo. | Nominal: 20-50; Estrés: 100-150 |
| **`iterations`** | Número total de ciclos de prueba completados por los VUs. | Informativo |

### ¿Por qué percentiles (p50, p90, p95, p99) en lugar de promedio?
El promedio oculta valores atípicos graves (*outliers*). En sistemas web:
- **p50 (Mediana):** Lo que experimenta el usuario típico.
- **p90 / p95:** El tiempo que experimenta el 90% o 95% de los usuarios. Revela lentitud en momentos de carga.
- **p99:** El 1% de peticiones más lentas. Revela contención en bases de datos o bloqueos transaccionales `FOR UPDATE`.
