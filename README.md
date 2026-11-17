# ASISTENCIA QR — Sistema de Control de Asistencia Escolar

Sistema web desarrollado en PHP nativo y MySQL para la gestión académica, administración de niveles, grupos, docentes y control de asistencias mediante código QR para el programa de inglés.

El proyecto está diseñado para ejecutarse localmente en entorno **Windows**, compartiendo el código y la documentación mediante GitHub sin depender de servidores remotos.

---

## 1. Requisitos del Sistema

* **PHP:** Versión 8.2 o superior.
  * Extensiones requeridas: `pdo`, `pdo_mysql`, `mbstring`, `zlib`, `session`, `json`, `filter`.
* **Base de Datos:** MySQL 8.0+ o MariaDB 10.6+.
* **Servidor Web:** Servidor integrado de PHP (desarrollo local) o Apache (mediante XAMPP / Laragon).

---

## 2. Instalación y Configuración en Windows

### Paso 1: Entorno de ejecución
Puedes utilizar **XAMPP**, **Laragon** o una instalación de PHP y MySQL nativa en Windows:
1. Asegúrate de tener activos los servicios de **Apache** y **MySQL** en tu panel de control (XAMPP o Laragon).
2. Verifica en tu archivo `php.ini` que las extensiones `pdo_mysql`, `mbstring` y `zlib` se encuentren habilitadas (sin punto y coma `;` al inicio de la línea).

### Paso 2: Preparar una base de datos de desarrollo
1. Abre phpMyAdmin (`http://localhost/phpmyadmin/`) o tu cliente MySQL preferido (HeidiSQL, MySQL Workbench, consola PowerShell/CMD):
   ```sql
   CREATE DATABASE control_asistencia_ingles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. El repositorio no contiene `database/schema.sql`. El archivo disponible es
   `database/control_asistencia_ingles.sql` y también hay scripts en
   `database/migrations/`.
3. Antes de importar cualquiera de esos archivos, revísalo y obtén autorización
   para el entorno correspondiente. Esta documentación no declara que exista un
   esquema limpio ni autoriza importar datos en una base de producción.

### Paso 3: Iniciar la aplicación
* **Opción A (XAMPP / Laragon):**
  * Ubica la carpeta del proyecto en `htdocs/ASISTENCIA QR` (en XAMPP) o en `www/ASISTENCIA QR` (en Laragon).
  * Accede desde tu navegador a `http://localhost/ASISTENCIA%20QR/`.
* **Opción B (Servidor integrado de PHP):**
  * Desde PowerShell o CMD, navega a la raíz del proyecto y ejecuta:
    ```powershell
    php -S localhost:8000
    ```
  * Accede desde tu navegador a `http://localhost:8000/`.

### Paso 4: Inicializar la cuenta de Coordinador
Accede a:
```
http://localhost:8000/config/inicializar_coordinador.php
```
*(o `http://localhost/ASISTENCIA%20QR/config/inicializar_coordinador.php` según el servidor utilizado).*

Úsalo únicamente después de disponer de una base de desarrollo autorizada y
con el esquema requerido. No se documenta aquí una cuenta ni una contraseña de
desarrollo.

---

## 3. Transferencia y Respaldo de Datos entre Computadoras

Cada equipo mantiene su propia base de datos MySQL local independiente. Para mover catálogos o información entre equipos de forma segura:

1. **Exportar únicamente datos específicos desde la PC de origen (PowerShell / CMD):**
   ```powershell
   mysqldump -u root -p control_asistencia_ingles niveles grupos > respaldo_catalogos.sql
   ```
2. **Transferir el archivo mediante un medio seguro privado** (memoria USB, red local o almacenamiento privado cifrado). **NUNCA subas archivos .sql con datos reales o personales a GitHub.**
3. **Importar en la PC de destino:**
   ```powershell
   mysql -u root -p control_asistencia_ingles < respaldo_catalogos.sql
   ```

---

## 4. Reglas de Desarrollo y Memoria Compartida

* **Directrices para Agentes (Codex / Gemini):**
  * `AGENTS.md` contiene reglas operativas para los entornos que lo soporten.
  * `GEMINI.md` es un punto de entrada conciso; no se asume carga automática
    de sus referencias.
  * Consulta siempre `docs/ai-context/PROJECT.md` y `docs/ai-context/ROADMAP.md` antes de planificar tareas.
  * Consulta `docs/ai-context/CURRENT_STATE.md`, si existe, y confirma el
    estado presente con `git status` antes de modificar archivos.
* **Seguridad de Datos:**
  * No subir archivos `.env` reales con contraseñas.
  * No subir el archivo candado `config/.coord_instalado.lock`.
  * Respeta las reglas de notificaciones flash estandarizadas y el patrón PRG.
* **Numeración de tablas (Coordinador, Docente y futuros portales de Alumnos y Jefatura):**
  * La columna de posición visible se titula `#` y enumera consecutivamente los resultados de la búsqueda y los filtros actuales. En la primera página comienza en `#1`; en las siguientes, en `desplazamiento + 1`.
  * Los identificadores reales de MySQL permanecen en consultas, enlaces y operaciones. Si deben mostrarse, usan una columna con su nombre de negocio, como `Matrícula` o `Código`; nunca se sustituyen por el número visual.
  * Esta convención no autoriza la creación de los portales futuros.
* **Acciones en tablas para todos los roles, incluidos futuros paneles de Estudiantes y Jefatura:**
  * Las etiquetas de datos y estado de las tablas, fuera de `Acciones`, usan fondo transparente y borde del color de su texto; los estados activos son verdes y los inactivos o cerrados son rojos.
  * Los controles de `Acciones` usan un fondo suave, borde e icono del color de la acción en temas claro y oscuro. Editar o reasignar usa azul; ver alumnos, rosa; activar, verde; desactivar o dar de baja, rojo. Al pasar el cursor el fondo conserva el color con mayor intensidad.
  * Reutilizar las clases y estilos compartidos de `assets/css/compartido/modo_oscuro.css` y mantener nombres y etiquetas accesibles de cada acción. Esta regla no autoriza crear los paneles futuros.

---

## 5. Estado y Verificaciones Pendientes de Comprobación

* **Conexión desacoplada:** Actualmente `config/conexion.php` mantiene los valores por defecto locales (`root` sin contraseña). Queda pendiente evaluar de forma segura la integración transparente con `.env` sin romper las instalaciones existentes.
* **Módulos en construcción:** El árbol de trabajo contiene módulos de
  `coordinador/periodos/` y `coordinador/asignaciones/` que deben validarse e
  integrarse según el Roadmap. El Portal Docente inicia en
  `docentes/panel_docente.php`; sus opciones Mis grupos, Pasar asistencia,
  Historial, Reportes y Perfil aún no tienen implementación funcional. Se
  reserva `docentes/clases/Index.php` como entrada futura; no existe ni debe
  restaurarse `docentes/clases.php`.
