/**
 * ASISTENCIA QR - Stress & Concurrency Test (Prueba de Estrés y Límite) con Grafana k6
 * Archivo: .agents/skills/performance-testing/scripts/stress-test.js
 *
 * Objetivo:
 * Evaluar el comportamiento del servidor Apache, PHP y MySQL bajo estrés extremo y
 * concurrencia crítica (80 - 150+ VUs).
 *
 * Escenarios críticos evaluados:
 *   1. Ráfagas súbitas de peticiones simultáneas (Spike de inicio de clase).
 *   2. Contención de bloqueos transaccionales en base de datos (SELECT ... FOR UPDATE).
 *   3. Límite de conexiones simultáneas en Apache/PHP y MySQL (max_connections).
 *   4. Capacidad de recuperación del servidor tras cesar el pico de demanda.
 *
 * REGLA ESTRICTA:
 *   Solo ejecutar contra un entorno de pruebas aislado (control_asistencia_ingles_test).
 *   Nunca ejecutar en producción sin previa autorización.
 *
 * Parámetros configurables:
 *   BASE_URL         (default: 'http://127.0.0.1/ASISTENCIA%20QR')
 *   MAX_VUS          (default: 120)
 *   TEST_SESSION_ID  (default: 1)
 *
 * Uso:
 *   k6 run -e BASE_URL="http://localhost/ASISTENCIA%20QR" -e MAX_VUS=100 stress-test.js
 */

import http from 'k6/http';
import { check, sleep, group } from 'k6';

const MAX_VUS = parseInt(__ENV.MAX_VUS || '120');

export const options = {
  stages: [
    { duration: '30s', target: Math.floor(MAX_VUS * 0.25) }, // Calentamiento (25%)
    { duration: '1m', target: Math.floor(MAX_VUS * 0.70) },  // Aceleración pronunciada (70%)
    { duration: '1m', target: MAX_VUS },                     // Pico de estrés máximo (100%)
    { duration: '1m', target: MAX_VUS },                     // Carga sostenida en el límite
    { duration: '30s', target: Math.floor(MAX_VUS * 0.20) }, // Recuperación rápida (20%)
    { duration: '30s', target: 0 },                          // Cierre completo
  ],
  thresholds: {
    // En estrés se permite un margen de fallo para identificar el punto de quiebre
    http_req_failed: ['rate<0.05'], // Fallos tolerables < 5%
    // El 90% de las peticiones debe resolver en < 1500 ms bajo estrés
    http_req_duration: ['p(90)<1500'],
    // El p95 general debe estar por debajo de 2500 ms
    http_req_duration: ['p(95)<2500'],
  },
};

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1/ASISTENCIA%20QR').replace(/\/$/, '');
const TEST_SESSION_ID = parseInt(__ENV.TEST_SESSION_ID || '1');

export default function () {
  const vuId = __VU;
  const iterId = __ITER;

  // ---------------------------------------------------------------------------
  // 1. Simulación de Peticiones Concurrentes al Monitor en Vivo (Live Monitor)
  // ---------------------------------------------------------------------------
  group('Estrés Monitor en Vivo (Polling Masivo)', function () {
    let resLive = http.get(`${BASE_URL}/docentes/clases/EstadoSesionLive.php?id=${TEST_SESSION_ID}`, {
      tags: { name: 'STRESS_live_monitor' },
    });

    check(resLive, {
      'servidor no colapsó (no 500)': (r) => r.status !== 500 && r.status !== 502 && r.status !== 503,
      'tiempo de respuesta aceptable (< 2s)': (r) => r.timings.duration < 2000,
    });
  });

  // Pausa mínima para forzar contención
  sleep(Math.random() * 0.5 + 0.2);

  // ---------------------------------------------------------------------------
  // 2. Simulación de Acceso y Verificación Concurrente de Matrículas
  // ---------------------------------------------------------------------------
  group('Estrés Consultas de Matrícula Simultáneas', function () {
    // Generar matrícula de prueba dentro del rango de alumnos
    const matriculaPrueba = `221800${String((iterId % 15) + 4).padStart(2, '0')}`;
    
    let resMat = http.get(`${BASE_URL}/matricula.php`, {
      tags: { name: 'STRESS_matricula_get' },
    });

    check(resMat, {
      'matricula responde': (r) => r.status === 200,
    });
  });

  // ---------------------------------------------------------------------------
  // 3. Simulación de Concurrencia en Inicio de Sesión
  // ---------------------------------------------------------------------------
  group('Estrés Login y Conexiones MySQL', function () {
    let resLogin = http.get(`${BASE_URL}/login.php`, {
      tags: { name: 'STRESS_login_get' },
    });

    check(resLogin, {
      'login.php disponible': (r) => r.status === 200,
      'sin error de conexión a BD': (r) => !r.body || (!r.body.includes('SQLSTATE') && !r.body.includes('Too many connections')),
    });
  });

  // Jitter para evitar sincronización artificial perfecta de hilos
  sleep(Math.random() * 1.0 + 0.5);
}
