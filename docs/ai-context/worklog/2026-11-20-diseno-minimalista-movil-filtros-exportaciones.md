# Bitácora: Diseño Minimalista Móvil para Filtros, Exportaciones y Métricas

**Fecha:** 2026-11-20  
**Rol / Autor:** Antigravity / Gemini  
**Módulos intervenidos:** `assets/css/compartido/mobile.css`

---

## 1. Objetivo

Eliminar la saturación vertical en pantallas de smartphones (`<= 767px`) y aplicar un diseño minimalista, moderno y compacto de forma global a todos los módulos del sistema (Coordinador y Docente).

---

## 2. Acciones Realizadas en `assets/css/compartido/mobile.css`

1. **Barra de Exportaciones en 1 Fila Horizontal (3 Columnas):**
   - En lugar de 3 botones verticales masivos apilados de ancho 100%, se agrupan en una sola fila `flex-direction: row` con `flex: 1 1 calc(33.333% - 0.35rem)`.
   - Botones `.btn-export` con altura refinada a 36px, radio de 8px, tipografía `0.78rem` e iconos sutiles de 14px.
   - Ahorro inmediato de más de 120px de altura en la pantalla del celular.

2. **Filtros Secundarios en Cuadrícula 2x2:**
   - Se reemplazó el `flex: 1 1 100%` que forzaba los selectores en una sola columna vertical por `flex: 1 1 calc(50% - 0.25rem)`.
   - Los selects (carrera, grupo, inscripción, estado) se organizan en pares simétricos de 2 columnas, con altura optimizada de 38px y tipografía nítida (`0.8rem`).
   - Ahorro de más de 120px adicionales en scroll vertical.

3. **Buscador y Botón Limpiar Estilizados:**
   - El buscador principal conserva ancho completo (100%) con padding optimizado y altura de 40px.
   - El botón `.btn-limpiar` adopta una altura compacta de 34px y diseño sutil centrado.

4. **Tarjetas de Estadísticas / KPIs Compactas:**
   - `.tarjeta-metrica` redujo su altura mínima de 92px a 68px, con iconos de 32px y padding de 0.55rem, dejando espacio visual para el contenido tabular.

---

## 3. Cobertura Global

Dado que `assets/css/compartido/mobile.css` es cargado por todas las vistas de Coordinador y Docente, este diseño minimalista aplica automáticamente a:
- Alumnos (`coordinador/alumnos/Index.php`)
- Docentes (`coordinador/docentes/AltaDocentes.php`)
- Asignaciones (`coordinador/asignaciones/Index.php`)
- Grupos (`coordinador/grupos/Index.php`)
- Carreras (`coordinador/carreras/Index.php`)
- Periodos (`coordinador/periodos/Index.php`)
- Niveles (`coordinador/niveles/Index.php`)
- Historial (`coordinador/historial/Index.php`)
- Portal Docente (Clases, Historial, Reportes y Grupos)

---

## 4. Evidencia de Pruebas

- Balance de llaves CSS en `mobile.css`: 246 abiertas / 246 cerradas (`Balance: True`).
- Suite Funcional Integral PHP (`test_post_eliminacion_integral.php`): 377 aserciones aprobadas (0 errores).
- Suites JS DOM de Coordinador y Docente: Aprobadas sin regresiones.
