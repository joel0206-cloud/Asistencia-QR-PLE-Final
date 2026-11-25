# Bitácora de Trabajo: Aplanamiento y Reestructuración de Assets (Eliminación de Subcarpetas 'global/')

**Fecha:** 2026-11-21  
**Autor:** Antigravity Agent  
**Tipo:** Refactorización Estructural de Recursos Estáticos  
**Alcance:** `assets/css/` y `assets/js/` (roles Compartido, Coordinador y Docente)

---

## 1. Motivación y Contexto
Por solicitud del usuario, se eliminó la jerarquía innecesaria de subcarpetas `global/` dentro de:
- `assets/css/compartido/`
- `assets/css/coordinador/`
- `assets/css/docente/`
- `assets/js/coordinador/`
- `assets/js/docente/`

La carpeta `compartido` ya representa de forma semántica los recursos comunes y transversales utilizados por todos los roles (Coordinador, Docente, Alumno y futuras Jefaturas), por lo que alojar `login.css` dentro de una subcarpeta `global/` resultaba redundante. Del mismo modo, los estilos y scripts base de los portales de Coordinador y Docente deben residir directamente en la raíz de su carpeta de rol correspondiente.

---

## 2. Movimientos Físicos de Archivos
Se movieron 6 archivos y se eliminaron las 5 carpetas `global/` vacías:

| Recurso | Ruta Original | Nueva Ruta Aplanada |
| :--- | :--- | :--- |
| **CSS** | `assets/css/compartido/global/login.css` | `assets/css/compartido/login.css` |
| **CSS** | `assets/css/coordinador/global/inicializar_coordinador.css` | `assets/css/coordinador/inicializar_coordinador.css` |
| **CSS** | `assets/css/coordinador/global/panel_coordinador.css` | `assets/css/coordinador/panel_coordinador.css` |
| **CSS** | `assets/css/docente/global/panel_docente.css` | `assets/css/docente/panel_docente.css` |
| **JS** | `assets/js/coordinador/global/panel_coordinador.js` | `assets/js/coordinador/panel_coordinador.js` |
| **JS** | `assets/js/docente/global/panel_docente.js` | `assets/js/docente/panel_docente.js` |

---

## 3. Actualización de Vistas y Referencias (21 Archivos PHP)
Se actualizaron exhaustivamente todos los enlaces HTML (`<link>` y `<script>`) así como las llamadas a `obtenerVersionRecurso()` para reflejar las nuevas rutas:

1. **Vistas de Acceso y Portal Alumno:**
   - `index.php`
   - `login.php`
   - `matricula.php`
   - `activar_cuenta.php`
   - `estudiante/asistencia.php`
   - `estudiante/mi_informacion.php`
2. **Configuración Inicial:**
   - `config/inicializar_coordinador.php`
3. **Portal Coordinador:**
   - `coordinador/PanelCoordinador.php`
   - `coordinador/CambiarContrasena.php`
   - `coordinador/alumnos/Index.php`
   - `coordinador/alumnos/ImportarAlumnos.php`
   - `coordinador/asignaciones/Index.php`
   - `coordinador/carreras/Index.php`
   - `coordinador/docentes/AltaDocentes.php`
   - `coordinador/grupos/Index.php`
   - `coordinador/historial/Index.php`
   - `coordinador/historial/Detalle.php`
   - `coordinador/niveles/Index.php`
   - `coordinador/periodos/Index.php`
4. **Portal Docente:**
   - `docentes/Cabecera.php`
   - `docentes/Pie.php`
5. **Documentación Activa:**
   - `README.md`
   - `docs/NAVEGACION_ESTANDAR.md`
   - `docs/ai-context/plan_arquitectura_e_integracion.md`
   - `docs/ai-context/plan_arquitectura_e_integracion_revision.md`
   - `docs/ai-context/plan_arquitectura_e_integracion_revision_final.md`

---

## 4. Pruebas y Verificación
- **Sintaxis PHP:** `php -l` ejecutado sobre los 21 archivos modificados $\rightarrow$ 0 errores de sintaxis (`No syntax errors detected`).
- **Sintaxis JS:** `node --check` sobre `panel_coordinador.js` y `panel_docente.js` $\rightarrow$ 0 errores de sintaxis.
- **Resolución de Rutas y Versionado (`obtenerVersionRecurso`):** Script automatizado confirmó que todos los paths resuelven limpiamente al archivo físico en disco, devolviendo la versión timestamp correcta sin 404.
- **Auditoría de Referencias Huérfanas:** `git grep "global/"` en todo el código y documentación activa $\rightarrow$ 0 resultados.
