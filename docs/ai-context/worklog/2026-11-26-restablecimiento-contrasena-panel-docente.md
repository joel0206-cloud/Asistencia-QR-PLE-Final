# Bitácora de Trabajo: Restablecimiento de Contraseña en el Portal Docente

- **Fecha:** 26 de noviembre de 2026
- **Rol:** Docente
- **Módulos:** Seguridad, Perfil y Configuración de Cuenta

---

## 1. Contexto y Objetivos
1. Atender la solicitud de implementar el restablecimiento y cambio seguro de contraseña directamente dentro del panel del docente.
2. Proporcionar al docente una interfaz intuitiva, accesible y alineada con la identidad visual verde esmeralda del rol Docente.
3. Garantizar los estándares de seguridad obligatorios del proyecto:
   - Validación de sesión activa y rol 2 mediante `includes/auth_docente.php`.
   - Protección contra ataques CSRF con tokens únicos validados mediante `hash_equals`.
   - Verificación estricta de la contraseña actual mediante `password_verify` contra la tabla `usuarios` (`id_rol = 2` y `estado = 'Activo'`).
   - Requisito de longitud mínima de 8 caracteres (máximo 72 por límite de bcrypt) y que la nueva clave sea distinta a la actual.
   - Hashing seguro con `PASSWORD_DEFAULT`.
   - Actualización optimista en base de datos previniendo condiciones de carrera con `CAST(contrasena_hash AS BINARY) = CAST(:anterior AS BINARY)`.
   - Regeneración de ID de sesión (`session_regenerate_id(true)`) y token CSRF tras el cambio exitoso.
   - Notificación flash conforme a `includes/notificaciones.php` (`notificarActualizacionExitosa` y `notificarError`) y patrón PRG (`redirigirPRG`).
4. Integrar la navegación accesible:
   - Activación de `'enlace_cambiar_contrasena' => 'docentes/CambiarContrasena.php'` en `includes/menus/menu_config.php` dentro del modal `#modalAjustesGenerales`.
   - Incorporación de tarjeta de "Seguridad y Contraseña" en `docentes/perfil/Index.php` con acceso directo a `../CambiarContrasena.php`.
   - Estandarización de botones conforme a la regla 10.4 de `AGENTS.md`.
   - Corrección y alineación del botón "Cancelar" (`.teacher-change-password-cancel`) asegurando `display: inline-flex !important`, altura consistente de 42px, padding simétrico y acentos neón esmeralda en modo oscuro y claro.

---

## 2. Archivos Creados y Modificados

### Archivos Creados:
- `docentes/CambiarContrasena.php`: Controlador y vista de cambio de contraseña con `Cabecera.php`, `Pie.php`, breadcrumbs y alertas accesibles.
- `assets/css/docente/cambiar_contrasena.css`: Hoja de estilos con diseño centrado en tarjeta, variables del tema claro y oscuro, y adaptabilidad móvil.
- `assets/js/docente/cambiar_contrasena.js`: Script de interacción para alternar visibilidad de contraseña (mostrar/ocultar) con atributos ARIA y validación en tiempo real.

### Archivos Modificados:
- `includes/menus/menu_config.php`: Se habilitó `'enlace_cambiar_contrasena' => 'docentes/CambiarContrasena.php'` para el rol docente en `modal_ajustes`.
- `docentes/perfil/Index.php`: Se integró la tarjeta de seguridad con botón de acceso directo a `../CambiarContrasena.php`.
- `docentes/Pie.php`: Se incorporó soporte nativo para `$jsModuloDocente` replicando la convención de `$cssModuloDocente` de `Cabecera.php`.
- `assets/css/compartido/mobile.css`: Se extendieron las reglas responsivas de tarjeta y contenedor para abarcar `.teacher-change-password-container`.

---

## 3. Pruebas Realizadas
- Verificación de sintaxis PHP (`php -l`) en todos los archivos nuevos y modificados: 100% exitosa sin errores de sintaxis.
- Verificación de rutas relativas y aislamiento de roles.
