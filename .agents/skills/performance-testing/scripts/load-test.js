/**
 * ASISTENCIA QR - Load Test (Prueba de Carga Nominal) con Grafana k6
 * Archivo: .agents/skills/performance-testing/scripts/load-test.js
 *
 * Objetivo:
 * Simular la carga concurrente habitual esperada durante la jornada académica (20-50 VUs),
 * evaluando estabilidad, latencia y tiempos de respuesta en consultas de grupos, alumnos,
 * monitoreo en vivo y navegación general.
 *
 * Parámetros configurables vía variables de entorno:
 *   BASE_URL         (default: 'http://127.0.0.1/ASISTENCIA%20QR')
 *   TARGET_VUS       (default: 30)
 *   TEST_SESSION_ID  (default: 1)
 *   DOCENTE_EMAIL    (default: 'mate69@itsjc.edu.mx')
 *   DOCENTE_PASS     (default: '')
 *
 * Uso:
 *   k6 run -e BASE_URL="http://localhost/ASISTENCIA%20QR" -e TARGET_VUS=30 load-test.js
 */

import http from 'k6/http';
import { check, sleep, group } from 'k6';

const TARGET_VUS = parseInt(__ENV.TARGET_VUS || '30');

export const options = {
  stages: [
    { duration: '1m', target: Math.floor(TARGET_VUS * 0.5) }, // Ramp-up inicial (50%)
    { duration: '2m', target: TARGET_VUS },                   // Carga objetivo (100%)
    { duration: '2m', target: TARGET_VUS },                   // Carga sostenida
    { duration: '1m', target: 0 },                            // Ramp-down controlado
  ],
  thresholds: {
    // Tasa de error menor al 2%
    http_req_failed: ['rate<0.02'],
    // El 90% de las peticiones en menos de 500 ms
    http_req_duration: ['p(90)<500'],
    // El 95% de las peticiones en menos de 800 ms
    'http_req_duration{status:200}': ['p(95)<800'],
    // Monitoreo en vivo debe ser ultra liviano (p95 < 350 ms)
    'http_req_duration{name:GET_live_monitor}': ['p(95)<350'],
  },
};

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1/ASISTENCIA%20QR').replace(/\/$/, '');
const TEST_SESSION_ID = parseInt(__ENV.TEST_SESSION_ID || '1');
const DOCENTE_EMAIL = __ENV.DOCENTE_EMAIL || 'mate69@itsjc.edu.mx';
const DOCENTE_PASS = __ENV.DOCENTE_PASS || '';

export default function () {
  // ---------------------------------------------------------------------------
  // Escenario 1: Consultas Frecuentes y Paginación (Públicas y Estudiantes)
  // ---------------------------------------------------------------------------
  group('Carga Navegación y Consultas', function () {
    // 1.1 Consulta en pantalla de matrícula
    let resMatricula = http.get(`${BASE_URL}/matricula.php`, {
      tags: { name: 'GET_matricula.php' },
    });
    check(resMatricula, {
      'matricula status 200': (r) => r.status === 200,
    });

    sleep(Math.random() * 2 + 1);

    // 1.2 Carga de pantalla de login
    let resLogin = http.get(`${BASE_URL}/login.php`, {
      tags: { name: 'GET_login.php' },
    });
    check(resLogin, {
      'login status 200': (r) => r.status === 200,
    });
  });

  sleep(1);

  // ---------------------------------------------------------------------------
  // Escenario 2: Polling de Monitoreo en Vivo (Simulación de pantallas docentes)
  // ---------------------------------------------------------------------------
  group('Monitoreo en Tiempo Real (Live Polling)', function () {
    // Si hay una sesión activa de prueba, consultar el endpoint JSON live
    let resLive = http.get(`${BASE_URL}/docentes/clases/EstadoSesionLive.php?id=${TEST_SESSION_ID}`, {
      tags: { name: 'GET_live_monitor' },
    });

    // Puede responder 200 con JSON o 302/404 si no hay cookie de sesión activa
    check(resLive, {
      'live monitor responde rápidamente': (r) => r.timings.duration < 400,
    });

    // Simular intervalo de polling real del navegador (2.5 a 4 segundos)
    sleep(Math.random() * 1.5 + 2.5);
  });

  // ---------------------------------------------------------------------------
  // Escenario 3: Consulta de Historial y Detalle de Grupos
  // ---------------------------------------------------------------------------
  if (DOCENTE_PASS !== '') {
    group('Docente Consultas y Vistas', function () {
      let resLoginForm = http.get(`${BASE_URL}/login.php`);
      let matchCsrf = resLoginForm.body ? resLoginForm.body.match(/name="csrf_token"\s+value="([^"]+)"/) : null;
      let csrfToken = matchCsrf ? matchCsrf[1] : '';

      if (csrfToken !== '') {
        let loginPayload = {
          csrf_token: csrfToken,
          correo: DOCENTE_EMAIL,
          contrasena: DOCENTE_PASS,
        };
        let resLogin = http.post(`${BASE_URL}/login.php`, loginPayload, { redirects: 2 });
        
        if (resLogin.status === 200 || resLogin.status === 302) {
          // Consultar panel docente
          http.get(`${BASE_URL}/docentes/panel_docente.php`, {
            tags: { name: 'GET_docentes_panel' },
          });
          sleep(1);

          // Consultar mis grupos
          http.get(`${BASE_URL}/docentes/grupos/Index.php`, {
            tags: { name: 'GET_docentes_grupos' },
          });
          sleep(1);

          // Consultar historial
          http.get(`${BASE_URL}/docentes/historial/Index.php`, {
            tags: { name: 'GET_docentes_historial' },
          });
        }
      }
    });
  }

  sleep(Math.random() * 2 + 1);
}
