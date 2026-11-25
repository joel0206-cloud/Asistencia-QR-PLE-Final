# Guía de Pruebas de Rendimiento y Navegador con Playwright

Playwright permite ejecutar pruebas end-to-end con navegadores reales (Chromium, Firefox, WebKit), midiendo tiempos de renderizado, consumo de recursos y errores en la consola del cliente.

---

## 1. Instalación de Dependencias

Dado que el proyecto utiliza Node.js:

```powershell
# Instalar Playwright en el proyecto o ejecutarlo mediante npx
npm install -D @playwright/test
npx playwright install chromium
```

---

## 2. Ejecución de Pruebas de Navegador

```powershell
# Ejecutar auditoría estándar en modo headless (segundo plano)
npx playwright test .agents/skills/performance-testing/scripts/playwright/browser-audit.spec.js

# Ejecutar con navegador visible (modo headed para inspección visual)
npx playwright test .agents/skills/performance-testing/scripts/playwright/browser-audit.spec.js --headed

# Ejecutar con URL base personalizada
$env:BASE_URL="http://localhost/ASISTENCIA%20QR"; npx playwright test .agents/skills/performance-testing/scripts/playwright/browser-audit.spec.js
```

---

## 3. Puntos Críticos Auditados en ASISTENCIA QR

1. **`DOMContentLoaded` vs `Load`:**
   - La estructura HTML y scripts esenciales deben cargarse antes de 1.2 segundos en conexión local o red LAN.
2. **Consumo de Memoria y BFCache:**
   - Validación del evento `pageshow` para asegurar que las tarjetas de credenciales efímeras o datos sensibles no permanezcan en la memoria del historial del navegador.
3. **Control de Errores JavaScript:**
   - Ninguna pantalla debe arrojar excepciones no controladas (`Uncaught TypeError`, fallos de selectores en `querySelector`) en la consola.
4. **Comportamiento en Móviles:**
   - Verificación estricta de ausencia de scroll horizontal desbordado (`scrollWidth > clientWidth`).
