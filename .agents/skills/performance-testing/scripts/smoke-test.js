/**
 * ASISTENCIA QR - Smoke Test (Prueba de Humo) con Grafana k6
 * Archivo: .agents/skills/performance-testing/scripts/smoke-test.js
 *
 * Objetivo:
 * Validar la disponibilidad, códigos de estado HTTP y tiempos de respuesta básicos
 * en los endpoints principales del sistema bajo mínima concurrencia (1-2 VUs).
 *
 * Parámetros configurables vía variables de entorno:
 *   BASE_URL         (default: 'http://127.0.0.1:80/ASISTENCIA%20QR' o 'http://127.0.0.1:80')
 *   VUS              (default: 1)
 *   DURATION         (default: '30s')
 *   DOCENTE_EMAIL    (default: 'mate69@itsjc.edu.mx')
 *   DOCENTE_PASS     (default: '')
 *
 * Uso:
 *   k6 run -e BASE_URL="http://localhost/ASISTENCIA%20QR" smoke-test.js
 */

import http from 'k6/http';
import { check, sleep, group } from 'k6';

export const options = {
  vus: parseInt(__ENV.VUS || '1'),
  duration: __ENV.DURATION || '30s',
  thresholds: {
    // Menos del 1% de peticiones fallidas
    http_req_failed: ['rate<0.01'],
    // El 95% de las peticiones debe completarse en menos de 400 ms
    http_req_duration: ['p(95)<400'],
    // El 99% en menos de 800 ms
    'http_req_duration{status:200}': ['p(99)<800'],
  },
};

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1/ASISTENCIA%20QR').replace(/\/$/, '');
const DOCENTE_EMAIL = __ENV.DOCENTE_EMAIL || 'mate69@itsjc.edu.mx';
const DOCENTE_PASS = __ENV.DOCENTE_PASS || '';

export default function () {
  // ---------------------------------------------------------------------------
  // 1. Endpoints Públicos de Acceso
  // ---------------------------------------------------------------------------
  group('01 - Vistas Públicas', function () {
    // 1.1 Página de Inicio / Redirección
    let resIndex = http.get(`${BASE_URL}/index.php`, {
      redirects: 2,
      tags: { name: 'GET_index.php' },
    });
    check(resIndex, {
      'index.php responde 200': (r) => r.status === 200,
      'index.php tiempo < 300ms': (r) => r.timings.duration < 300,
    });

    sleep(0.5);

    // 1.2 Formulario de Login
    let resLogin = http.get(`${BASE_URL}/login.php`, {
      tags: { name: 'GET_login.php' },
    });
    check(resLogin, {
      'login.php responde 200': (r) => r.status === 200,
      'login.php contiene formulario': (r) => r.body && r.body.includes('csrf_token'),
      'login.php tiempo < 300ms': (r) => r.timings.duration < 300,
    });

    sleep(0.5);

    // 1.3 Consulta Pública de Matrícula (Activación)
    let resMatricula = http.get(`${BASE_URL}/matricula.php`, {
      tags: { name: 'GET_matricula.php' },
    });
    check(resMatricula, {
      'matricula.php responde 200': (r) => r.status === 200,
      'matricula.php tiempo < 300ms': (r) => r.timings.duration < 300,
    });
  });

  sleep(1);

  // ---------------------------------------------------------------------------
  // 2. Autenticación y Navegación Docente (Si se proveen credenciales)
  // ---------------------------------------------------------------------------
  if (DOCENTE_PASS !== '') {
    group('02 - Flujo Autenticado Docente', function () {
      // 2.1 Obtener formulario de login y extraer token CSRF
      let resLoginForm = http.get(`${BASE_URL}/login.php`, {
        tags: { name: 'GET_login_csrf' },
      });
      let matchCsrf = resLoginForm.body ? resLoginForm.body.match(/name="csrf_token"\s+value="([^"]+)"/) : null;
      let csrfToken = matchCsrf ? matchCsrf[1] : '';

      if (csrfToken !== '') {
        // 2.2 Enviar autenticación POST
        let loginPayload = {
          csrf_token: csrfToken,
          correo: DOCENTE_EMAIL,
          contrasena: DOCENTE_PASS,
        };

        let resPostLogin = http.post(`${BASE_URL}/login.php`, loginPayload, {
          redirects: 2,
          tags: { name: 'POST_login.php' },
        });

        check(resPostLogin, {
          'login POST exitoso (302/200)': (r) => r.status === 200 || r.status === 302,
          'login redirección < 500ms': (r) => r.timings.duration < 500,
        });

        sleep(1);

        // 2.3 Panel del Docente
        let resPanel = http.get(`${BASE_URL}/docentes/panel_docente.php`, {
          tags: { name: 'GET_docentes_panel' },
        });
        check(resPanel, {
          'panel_docente responde 200': (r) => r.status === 200,
          'panel_docente tiempo < 400ms': (r) => r.timings.duration < 400,
        });

        sleep(0.5);

        // 2.4 Módulo de Clases
        let resClases = http.get(`${BASE_URL}/docentes/clases/Index.php`, {
          tags: { name: 'GET_docentes_clases' },
        });
        check(resClases, {
          'clases/Index.php responde 200': (r) => r.status === 200,
          'clases/Index.php tiempo < 400ms': (r) => r.timings.duration < 400,
        });

        sleep(0.5);

        // 2.5 Módulo de Historial
        let resHistorial = http.get(`${BASE_URL}/docentes/historial/Index.php`, {
          tags: { name: 'GET_docentes_historial' },
        });
        check(resHistorial, {
          'historial/Index.php responde 200': (r) => r.status === 200,
          'historial/Index.php tiempo < 400ms': (r) => r.timings.duration < 400,
        });
      }
    });
  }

  // Pausa entre iteraciones
  sleep(1);
}
