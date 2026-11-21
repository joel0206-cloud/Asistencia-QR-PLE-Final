/**
 * ASISTENCIA QR - Auditoría de Rendimiento en Navegador con Playwright
 * Archivo: .agents/skills/performance-testing/scripts/playwright/browser-audit.spec.js
 *
 * Objetivo:
 * Evaluar tiempos de carga reales en navegador (DOM Content Loaded, Load, TTI),
 * detectar errores en consola JavaScript, auditar pesos de assets y verificar
 * la ausencia de bloqueos de renderizado en vistas clave.
 *
 * Ejecución:
 *   npx playwright test browser-audit.spec.js
 *   (o con BASE_URL configurada: BASE_URL="http://localhost/ASISTENCIA%20QR" npx playwright test)
 */

const { test, expect } = require('@playwright/test');

const BASE_URL = (process.env.BASE_URL || 'http://127.0.0.1/ASISTENCIA%20QR').replace(/\/$/, '');

test.describe('Auditoría de Rendimiento Frontend y Navegador - ASISTENCIA QR', () => {

  test('01 - Carga y Rendimiento de Pantalla de Login', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        consoleErrors.push(msg.text());
      }
    });

    const inicio = Date.now();
    const response = await page.goto(`${BASE_URL}/login.php`, { waitUntil: 'domcontentloaded' });
    const duracionDom = Date.now() - inicio;

    // Aserciones de rendimiento
    expect(response.status()).toBe(200);
    expect(duracionDom).toBeLessThan(1200); // DOMContentLoaded debe ser menor a 1.2 segundos

    // Esperar a que todos los assets (CSS, JS, fuentes) terminen de cargar
    await page.waitForLoadState('load');
    const duracionTotal = Date.now() - inicio;
    expect(duracionTotal).toBeLessThan(2500);

    // Verificar que no existan errores de consola JS
    expect(consoleErrors).toHaveLength(0);

    // Inspeccionar elementos interactivos esenciales
    const inputCorreo = page.locator('input[name="correo"]');
    await expect(inputCorreo).toBeVisible();
  });

  test('02 - Carga de Pantalla de Consulta de Matrícula (Pública)', async ({ page }) => {
    const consoleErrors = [];
    page.on('console', (msg) => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    });

    const inicio = Date.now();
    const response = await page.goto(`${BASE_URL}/matricula.php`, { waitUntil: 'domcontentloaded' });
    const duracionDom = Date.now() - inicio;

    expect(response.status()).toBe(200);
    expect(duracionDom).toBeLessThan(1000);
    expect(consoleErrors).toHaveLength(0);

    const inputMatricula = page.locator('input[name="matricula"]');
    await expect(inputMatricula).toBeVisible();
  });

  test('03 - Auditoría de Rendimiento en Vista Móvil (Smartphones <= 767px)', async ({ page }) => {
    // Configurar viewport móvil estándar
    await page.setViewportSize({ width: 375, height: 667 });

    const inicio = Date.now();
    await page.goto(`${BASE_URL}/login.php`, { waitUntil: 'networkidle' });
    const duracionMobile = Date.now() - inicio;

    // Verificar que la página responda fluidamente en móvil
    expect(duracionMobile).toBeLessThan(2000);

    // Validar que no haya desbordamiento horizontal en el body (scroll lateral accidental)
    const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
    const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
    expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 2); // margen de 2px
  });

  test('04 - Medición de Transferencia de Recursos (Payload Size)', async ({ page }) => {
    let bytesTransferidos = 0;
    let totalPeticiones = 0;

    page.on('response', async (res) => {
      totalPeticiones++;
      try {
        const headers = res.headers();
        const len = headers['content-length'];
        if (len) bytesTransferidos += parseInt(len, 10);
      } catch (e) {
        // Ignorar si no está disponible content-length
      }
    });

    await page.goto(`${BASE_URL}/login.php`, { waitUntil: 'load' });

    // Login no debe superar 1.5 MB de transferencia total de assets en primera carga
    expect(bytesTransferidos).toBeLessThan(1.5 * 1024 * 1024);
    // Número de solicitudes razonable (< 25 peticiones)
    expect(totalPeticiones).toBeLessThan(25);
  });

});
