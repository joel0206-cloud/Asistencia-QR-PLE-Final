# Auditoría Arquitectónica y Guía de Compatibilidad para la Futura Unificación de Proyectos PHP

- **Proyecto Base de Referencia:** ASISTENCIA QR
- **Fecha de Auditoría:** 2026-10-27
- **Propósito:** Proporcionar al desarrollador del proyecto complementario e independiente un conocimiento exhaustivo de la arquitectura real de ASISTENCIA QR, sus componentes compartidos, sus convenciones de desarrollo y las reglas obligatorias de diseño para que su desarrollo sea técnicamente compatible y permita una unificación limpia sin depender de repositorios compartidos ni flujos de GitHub.
- **Premisa de Integración:** El segundo proyecto es un sistema independiente (no es el Portal Docente ni un módulo existente). La unificación se aborda desde una perspectiva de integración de código PHP, esquemas de bases de datos, recursos estáticos y control de acceso.

---

## 1. Contexto y Objetivos

ASISTENCIA QR es una aplicación web monolítica desarrollada en **PHP 8.2 nativo** y **MySQL 8.x** para el control de asistencia y administración académica (alumnos, docentes, niveles, grupos, periodos escolares y asignaciones).

El objetivo de esta guía es definir los límites, convenciones y patrones comprobados de ASISTENCIA QR para que un segundo proyecto, con módulos y finalidades de negocio distintas, pueda desarrollarse en paralelo con garantías de compatibilidad técnica.

### Declaración de Estado y Criterios Documentales

En cumplimiento de las normas del proyecto, esta guía clasifica rigurosamente cada elemento bajo tres etiquetas:
- `[VERIFICADO]`: Comprobado fehacientemente en el código fuente, la configuración o los scripts SQL del repositorio.
- `[RECOMENDADO]`: Propuesta técnica para el proyecto complementario orientada a facilitar la futura unificación.
- `[PENDIENTE]`: Aspecto arquitectónico que carece de resolución definitiva en el código actual y requerirá un acuerdo explícito entre ambos desarrolladores antes de la integración.

---

## 2. Auditoría de la Arquitectura Existente en ASISTENCIA QR

### 2.1. Estructura Real de Directorios y Archivos

Inspección directa del árbol de trabajo (`git status --short`, recorridos de sistema de archivos):

```text
/ (raíz del proyecto)
├── index.php                          # [VERIFICADO] Punto de entrada general y formulario de login único.
├── .env.example                       # [VERIFICADO] Plantilla de variables de entorno para conexión DB.
├── .gitignore                         # [VERIFICADO] Exclusiones de credenciales, lockfiles y memoria de IA.
├── README.md                          # [VERIFICADO] Manual de instalación en Windows y requisitos del sistema.
├── AGENTS.md                          # [VERIFICADO] Instrucciones operativas y reglas institucionales.
├── GEMINI.md                          # [VERIFICADO] Punto de entrada de contexto para asistentes.
│
├── config/                            # Configuración del servidor y base de datos
│   ├── conexion.php                   # [VERIFICADO] Inicializador PDO con fallback y variables de entorno.
│   ├── inicializar_coordinador.php    # [VERIFICADO] Script de bootstrap para la cuenta administradora inicial.
│   ├── logout.php                     # [VERIFICADO] Destrucción segura de sesión y redirección.
│   └── .coord_instalado.lock          # [VERIFICADO] Archivo candado de bloqueo de instalación local.
│
├── includes/                          # Componentes compartidos transversales
│   ├── auth.php                       # [VERIFICADO] Núcleo de autenticación, sesión y obtención de usuario.
│   ├── auth_coordinador.php           # [VERIFICADO] Guardia de acceso para Rol 1 (Coordinador).
│   ├── auth_docente.php               # [VERIFICADO] Guardia de acceso para Rol 2 (Docente).
│   └── notificaciones.php             # [VERIFICADO] Sistema de mensajes flash (PRG) y renderizado de Toasts.
│
├── coordinador/                       # Módulos del Rol Coordinador (Administrador)
│   ├── PanelCoordinador.php           # [VERIFICADO] Dashboard principal con métricas.
│   ├── menu.php                       # [VERIFICADO] Navegación común lateral/móvil del coordinador.
│   ├── docentes/                      # [VERIFICADO] CRUD e importación masiva CSV/TXT de docentes.
│   ├── niveles/                       # [VERIFICADO] CRUD y exportaciones de niveles académicos.
│   ├── grupos/                        # [VERIFICADO] CRUD y exportaciones de grupos.
│   ├── alumnos/                       # [VERIFICADO] CRUD e importación masiva de alumnos.
│   ├── periodos/                      # [VERIFICADO] Gestión de ciclos escolares y cierre inmutable.
│   └── asignaciones/                  # [VERIFICADO] Matriz de asignación de alumnos a grupos y periodos.
│
├── docentes/                          # Portal del Rol Docente (En construcción)
│   ├── panel_docente.php              # [VERIFICADO] Dashboard del docente autenticado.
│   ├── menu.php                       # [VERIFICADO] Menú de navegación docente.
│   ├── clases/                        # [VERIFICADO] Directorio reservado (sin archivos funcionales).
│   ├── grupos/                        # [VERIFICADO] Directorio reservado (sin archivos funcionales).
│   └── procesos/                      # [VERIFICADO] Procesamiento de asistencia (ProcesarAsistencia.php).
│
├── database/                          # Esquema de datos y migraciones
│   ├── control_asistencia_ingles.sql  # [VERIFICADO] Volcado SQL con tablas y datos semilla.
│   └── migrations/                    # [VERIFICADO] Scripts SQL incrementales (up/down de asignaciones).
│
├── assets/                            # Recursos estáticos de interfaz
│   ├── css/
│   │   ├── compartido/global/login.css# [VERIFICADO] Estilos del formulario de inicio de sesión.
│   │   ├── coordinador/               # [VERIFICADO] Estilos propios por módulo y global (panel, mobile).
│   │   └── docente/global/            # [VERIFICADO] Estilos propios del portal docente.
│   └── js/
│       ├── compartido/                # [VERIFICADO] Directorio existente (actualmente vacío).
│       ├── coordinador/               # [VERIFICADO] Lógica JS modular (modales, filtros, toasts).
│       └── docente/global/            # [VERIFICADO] Lógica JS básica del portal docente.
│
└── docs/                              # Documentación y memoria técnica
    └── ai-context/                    # [VERIFICADO] Memoria arquitectónica, ADRs y worklogs.
```

### 2.2. Tecnologías y Dependencias Verificadas

- **Lenguaje:** PHP 8.2 o superior (`declare(strict_types=1);` verificado en la totalidad de controladores y modelos).
- **Gestores de Paquetes:** `[VERIFICADO: AUSENTES]` No existe `composer.json`, `composer.lock`, `package.json` ni `node_modules`. No se utilizan frameworks PHP (ni Laravel, ni Symfony, ni CodeIgniter) ni bibliotecas de terceros para frontend (no hay Tailwind, Bootstrap ni jQuery). Todo el código es nativo (Vanilla PHP, Vanilla CSS, Vanilla JavaScript).
- **Servidor y Base de Datos:** Entorno verificado sobre Windows (XAMPP / Laragon / PHP built-in server) con MySQL 8.x / MariaDB 10.6+.
- **Extensiones PHP Requeridas:** `pdo`, `pdo_mysql`, `mbstring`, `session`, `filter`, `json`, `zlib`.

### 2.3. Conexión a Base de Datos (`config/conexion.php`)

- **Instanciación:** Se utiliza PDO con DSN directo:
  ```php
  $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
  ```
- **Opciones de Configuración Verificadas:**
  - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: Fuerza excepciones ante cualquier fallo SQL.
  - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: Retorna arrays asociativos de forma predeterminada.
  - `PDO::ATTR_EMULATE_PREPARES => false`: Desactiva la emulación; obliga a usar sentencias preparadas reales en el motor MySQL, eliminando riesgos de inyección SQL.
- **Variables Globales Disponibles:** Al incluirse, expone tanto `$pdo` como `$conexion` (sinónimo por compatibilidad histórica).
- **Manejo de Errores:** En caso de excepción, registra con `error_log()` sin mostrar trazas internas al usuario y emite `http_response_code(500)` con mensaje genérico.
- **Gestión de Entornos:** `[VERIFICADO PARCIAL]` Lee `getenv('DB_NAME') ?: 'control_asistencia_ingles'`, pero `$host`, `$user` y `$password` tienen valores quemados locales (`localhost`, `root`, `''`).

### 2.4. Sesiones, Autenticación y Autorización (`includes/auth.php`)

- **Inicio de Sesión:** Centralizado en la función `iniciarSesionSegura()`, que comprueba `session_status() === PHP_SESSION_NONE` antes de ejecutar `session_start()`.
- **Estructura de la Sesión (`$_SESSION`):**
  - `usuario_id` o `numero_docente` (string): Identificador único del usuario.
  - `id_rol` (int): Rol numérico del usuario (`1` = Coordinador, `2` = Docente).
  - `nombre`, `apellido_paterno`, `apellido_materno`, `correo`: Metadatos del perfil.
  - `csrf_token` (string): Token criptográfico hexadecimal de 64 caracteres.
- **Guardias de Acceso:**
  - `includes/auth_coordinador.php`: Ejecuta `requerirRol(1);`. Si no está autenticado o su rol difiere, redirige de inmediato a `index.php`.
  - `includes/auth_docente.php`: Ejecuta `requerirRol(2);`. Misma política restrictiva.
- **Cálculo Dinámico de Rutas:** `obtenerRutaLogin()` calcula la distancia de directorios hacia la raíz usando `realpath(dirname(__DIR__))` y `$_SERVER['SCRIPT_FILENAME']`, generando rutas relativas seguras (`../index.php`, `../../index.php`).

### 2.5. Patrón Arquitectónico de Módulos (ADR-002)

Los módulos maduros de ASISTENCIA QR (`periodos`, `alumnos`, `niveles`, `grupos`) implementan una arquitectura modular estricta de separación de responsabilidades:

1. **`Index.php` (Orquestador y Vista):**
   - Requiere guardias de autenticación (`auth_coordinador.php`), notificaciones y conexión.
   - Procesa exportaciones tempranas antes de generar salida HTML.
   - Establece cabeceras de control de caché (`Cache-Control: no-store, no-cache, must-revalidate`).
   - Inicializa el token CSRF para formularios modales.
   - Captura y sanea parámetros de búsqueda y filtrado (`$_GET`).
   - Invoca las consultas de lectura y renderiza la tabla HTML.
2. **`Consultas[Modulo].php` (Capa de Lectura / Model):**
   - Funciones puras que reciben la instancia `$pdo` y criterios de filtro.
   - Solo ejecutan sentencias `SELECT` preparadas.
3. **`Crud[Modulo].php` (Capa de Escritura y Lógica de Negocio):**
   - Funciones de validación de entradas, unicidad, integridad y reglas de negocio.
   - Ejecución de `INSERT` y `UPDATE` dentro de transacciones PDO (`beginTransaction`, `commit`, `rollBack`).
   - Prioriza el **borrado lógico** (`estado = 'Inactivo'`) sobre el borrado físico para preservar trazabilidad.
4. **Endpoints POST (`Crear.php`, `Editar.php`, `Estado.php`):**
   - Verifican obligatoriamente el método `POST` y la coincidencia de tokens CSRF con `hash_equals()`.
   - Llaman a las funciones de `Crud[Modulo].php`.
   - Registran la notificación correspondiente mediante `includes/notificaciones.php`.
   - Redirigen de forma obligatoria mediante **PRG** (`redirigirPRG('Index.php')` emitiendo HTTP 303).
5. **`Exportador[Modulo].php` (Generador de Reportes):**
   - Genera descargas dinámicas en `.xlsx`, `.pdf` y `.csv` respetando los filtros activos de búsqueda, con cabeceras `Content-Type` y `Content-Disposition` adecuadas.

### 2.6. Estandarización de Notificaciones y Mensajes Flash (`includes/notificaciones.php`)

El sistema cuenta con una matriz estricta de notificaciones temporales en sesión (`CLAVE_MENSAJES_FLASH = 'asistencia_qr_flash_messages'`):

| Operación | Color Visual | Clase CSS | Función Requerida |
|---|---|---|---|
| Crear registro | Verde | `toast-success` | `notificarCreacionExitosa($tipo, $nombre)` |
| Activar registro | Verde | `toast-success` | `notificarActivacionExitosa($tipo, $nombre)` |
| Editar / Actualizar | Amarillo | `toast-warning` | `notificarActualizacionExitosa($tipo, $nombre)` |
| Desactivar registro | Rojo | `toast-danger` | `notificarDesactivacionExitosa($tipo, $nombre)` |
| Eliminar registro | Rojo | `toast-danger` | `notificarEliminacionExitosa($tipo, $nombre)` |
| Errores de validación/BD | Rojo | `toast-danger` | `notificarError($mensaje)` |

- **Consumo Único:** `consumirMensajesFlash()` extrae los mensajes y elimina la clave de `$_SESSION` para que no se repitan al recargar.
- **Renderizado Accesible:** `renderizarContenedorNotificaciones()` genera el contenedor `#globalToastContainer` con roles ARIA y botones de cierre.

### 2.7. Convenciones Frontend (CSS y JavaScript)

- **Separación de Archivos:** No se permiten etiquetas `<style>` ni `<script>` extensas en las vistas; se colocan en `assets/css/` y `assets/js/`.
- **Invalidación de Caché:** `auth_coordinador.php` define `obtenerVersionRecurso($rutaFisica)` que utiliza `filemtime()` para añadir un query string con la marca de tiempo de modificación (`?v=1730000000`).
- **Prohibición de Diálogos Nativos:** Prohibido el uso de `window.alert()`, `window.confirm()` o `window.prompt()`. Se emplean modales HTML/CSS accesibles que escuchan la tecla `Escape` y clics en el backdrop.
- **Prevención XSS en Clientes:** La inserción de nombres o valores dinámicos en modales se hace mediante `textContent`, jamás con `innerHTML`.

### 2.8. Base de Datos (`database/control_asistencia_ingles.sql`)

- **Conjunto de Caracteres y Cotejamiento:** `utf8mb4` con collation `utf8mb4_unicode_ci`.
- **Motor:** `InnoDB` exclusivamente (soporte de transacciones y claves foráneas).
- **Convención de Tablas:** Plural o descriptivo en snake_case minúsculas:
  - `usuarios` (clave primaria `numero_docente` VARCHAR(30)).
  - `roles` (clave primaria `id_rol` INT UNSIGNED).
  - `niveles` (clave primaria `id_nivel` INT UNSIGNED).
  - `grupos` (clave primaria `id_grupo` INT UNSIGNED).
  - `periodos_escolares` (clave primaria `id_periodo` INT UNSIGNED).
  - `alumnos` (clave primaria `matricula` VARCHAR(30)).
  - `carreras` (clave primaria `id_carrera` INT UNSIGNED).
  - `asignaciones_alumno` (clave primaria `id_asignacion_alumno` INT UNSIGNED).
  - `asignaciones_docente` (clave primaria `id_asignacion_docente` INT UNSIGNED).
  - `sesiones_asistencia` (clave primaria `id_sesion` INT UNSIGNED).
  - `asistencias` (clave primaria `id_asistencia` INT UNSIGNED).
- **Estados Enumerados:** La mayoría de entidades manejan `estado ENUM('Activo', 'Inactivo') NOT NULL DEFAULT 'Activo'` (o `'Activo'`, `'Cerrado'` en periodos).

---

## 3. Definición de la Arquitectura Compatible para el Proyecto Complementario

Para que el proyecto complementario se desarrolle de forma totalmente autónoma pero garantice una fusión sin fricciones ni reescrituras, debe adherirse a las siguientes directrices:

### 3.1. Estructura de Directorios de Referencia

El proyecto complementario debe adoptar un **espacio de nombres de directorio (Namespace de Carpeta)** propio y no dispersar archivos en la raíz.

```text
PROYECTO COMPLEMENTARIO (Estructura recomendada)
├── modulo_complementario/             # Directorio raíz del sistema complementario (ej. tutorias/, biblioteca/, etc.)
│   ├── Index.php                      # Punto de entrada o dashboard principal del nuevo sistema
│   ├── menu.php                       # Navegación del nuevo sistema
│   ├── submodulo_a/
│   │   ├── Index.php                  # Vista y orquestador del submódulo
│   │   ├── ConsultasSubmoduloA.php    # Capa de solo lectura (PDO SELECT)
│   │   ├── CrudSubmoduloA.php         # Capa de operaciones de escritura (PDO C-U-D)
│   │   ├── Crear.php                  # Receptor POST
│   │   ├── Editar.php                 # Receptor POST
│   │   ├── Estado.php                 # Receptor POST de cambio de estado
│   │   └── ExportadorSubmoduloA.php   # Descargas de reportes
│   └── submodulo_b/
│       └── ...
│
├── config_complementario/             # Configuración aislada propia durante el desarrollo independiente
│   └── conexion.php                   # Conexión independiente durante el desarrollo
│
├── assets/                            # Recursos frontend respetando el espacio de nombres
│   ├── css/
│   │   └── modulo_complementario/     # CSS aislado (evita sobreescribir css/coordinador o css/docente)
│   │       ├── global.css
│   │       └── submodulo_a.css
│   └── js/
│       └── modulo_complementario/     # JS aislado
│           └── submodulo_a.js
│
└── database/
    └── modulo_complementario.sql      # Script DDL/DML exclusivo del nuevo sistema
```

### 3.2. Diferenciación de Componentes y Riesgo de Sobrescritura

| Tipo de Componente | En ASISTENCIA QR | En Proyecto Complementario | Regla de Compatibilidad |
|---|---|---|---|
| **Punto de Entrada Raíz** | `index.php` | `modulo_complementario/Index.php` | El proyecto complementario **no debe crear un `index.php` en la raíz** que colisione con el login central. Debe tener su propio punto de entrada dentro de su carpeta. |
| **Recursos CSS/JS** | `assets/css/coordinador/`, `assets/css/docente/` | `assets/css/modulo_complementario/` | Obligatorio crear un subdirectorio exclusivo bajo `assets/css/` y `assets/js/` con el nombre del nuevo módulo. |
| **Configuración DB** | `config/conexion.php` | `config_complementario/conexion.php` (o interno) | No modificar ni depender de `config/conexion.php` durante el desarrollo independiente para evitar desajustes de host/credenciales locales. |
| **Guardias de Auth** | `includes/auth_coordinador.php` | Guardia propia adaptada o puente | Si el proyecto complementario utiliza otros roles (ej. Administrador de Biblioteca, Tutor, Alumno), no debe forzar el uso de `requerirRol(1)` ni `requerirRol(2)`. |

### 3.3. Convenciones PHP Obligatorias

1. **Declaración Estricta:** Todo archivo PHP debe comenzar con:
   ```php
   <?php
   declare(strict_types=1);
   ```
2. **Inclusiones Relativas Seguras:** Queda prohibido el uso de rutas absolutas quemadas (`C:/...`, `/var/www/...`). Todas las inclusiones deben construirse con `__DIR__`:
   ```php
   require_once __DIR__ . '/../../includes/auth.php';
   require_once __DIR__ . '/ConsultasSubmodulo.php';
   ```
3. **Patrón Post/Redirect/Get (PRG):** Ningún script que procese un formulario POST debe renderizar HTML directamente. Debe ejecutar una redirección 303:
   ```php
   header('Location: Index.php', true, 303);
   exit;
   ```
4. **Validación Exhaustiva en el Servidor:** No confiar en las validaciones de cliente (`required`, patrones HTML5). Sanitizar y validar tipos, rangos y formatos antes de invocar la capa de persistencia.
5. **No emitir salida antes de cabeceras:** Prohibir espacios en blanco antes de `<?php` o llamadas a `echo` antes de `session_start()` o llamadas a `header()`.

### 3.4. Convenciones de Base de Datos y Prevención de Colisiones

1. **Prefijo Obligatorio de Tablas:** Para evitar colisiones con las tablas existentes de ASISTENCIA QR (`usuarios`, `roles`, `alumnos`, `periodos_escolares`, `niveles`, `grupos`, `asignaciones_alumno`, `asignaciones_docente`, `sesiones_asistencia`, `asistencias`, `carreras`), el proyecto complementario debe:
   - `[RECOMENDADO]`: Utilizar un prefijo descriptivo de módulo en todas sus tablas nuevas (por ejemplo: `tut_tutorias`, `tut_sesiones`, `bib_libros`, `bib_prestamos`).
2. **Claves Primarias:** Enteros autoincrementables no signados (`INT UNSIGNED NOT NULL AUTO_INCREMENT`) con nombre `id_[nombre_singular]` (ejemplo: `id_prestamo`).
3. **Cotejamiento Idéntico:** Obligatorio usar `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` para permitir integridad referencial futura sin errores de disparidad de collation.
4. **Consultas Preparadas PDO:**
   - Prohibida la concatenación de variables en consultas (`$pdo->query("SELECT * FROM ... WHERE id = $id")`).
   - Uso obligatorio de placeholders nominales (`:param`) o posicionales (`?`) con paso de parámetros a `execute()`.
5. **Transacciones Atómicas:** Toda operación que involucre dos o más escrituras dependientes debe envolverse en `beginTransaction()`, `commit()` y `rollBack()`.

### 3.5. Estándares de Seguridad

1. **Protección CSRF:** Todo formulario POST debe validar el token almacenado en sesión usando `hash_equals()`:
   ```php
   $tokenRecibido = $_POST['csrf_token'] ?? '';
   if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $tokenRecibido)) {
       // Rechazar petición
   }
   ```
2. **Escape de Salidas (Anti-XSS):** Todo dato proveniente de la base de datos o de peticiones de usuario que se imprima en el DOM debe escaparse con:
   ```php
   htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
   ```
3. **No Exposición de Errores SQL:** En bloques `catch (PDOException $e)`, registrar internamente con `error_log()` y mostrar al usuario final un mensaje genérico. Jamás imprimir `$e->getMessage()` en pantalla.

### 3.6. Estándares Frontend y Aislamiento de Conflictos

1. **Espacio de Nombres CSS (Prefijado de Clases):**
   - Para evitar que los estilos del nuevo proyecto alteren la barra de navegación o los paneles existentes, el proyecto complementario debe usar un prefijo de clase contenedor en sus vistas (ejemplo: `.modcomp-wrapper`, `.modcomp-card`, `.modcomp-table`).
2. **Aislamiento de JavaScript:**
   - Todo código JavaScript debe envolverse en una función autoejecutable (IIFE) o módulo para no contaminar el objeto global `window`:
     ```javascript
     (() => {
         'use strict';
         // Código del módulo complementario
     })();
     ```
   - No utilizar identificadores DOM genéricos en elementos interactivos (evitar `id="btnGuardar"` o `id="modal"`; usar `id="modcompBtnGuardar"` o `id="modcompModalConfirmacion"`).
3. **Prohibición de Alertas Nativas:** Implementar diálogos basados en modales DOM, garantizando que el foco y el evento de cierre con `Escape` estén controlados.

---

## 4. Análisis de Componentes Compartidos Existentes

Evaluación de los componentes de ASISTENCIA QR para su eventual aprovechamiento por el proyecto complementario:

| Componente | Ubicación Real | Responsabilidad | Requisitos para Reutilizarlo | Riesgos de Incompatibilidad | Clasificación |
|---|---|---|---|---|---|
| **Conexión PDO** | `config/conexion.php` | Instancia singleton de conexión a MySQL. | Que ambos proyectos utilicen la misma base de datos física o que el servidor soporte acceso cruzado. | Si el proyecto complementario requiere otra base de datos o credenciales distintas, el include fallará. | `[ADAPTABLE / DECISIÓN PENDIENTE]` |
| **Núcleo de Auth** | `includes/auth.php` | Control de sesiones, datos de usuario autenticado (`obtenerUsuarioSesion()`). | Requiere que el usuario esté registrado en la tabla `usuarios` de ASISTENCIA QR. | Si el nuevo proyecto tiene usuarios propios independientes, `auth.php` redirigirá a `index.php` impidiendo el acceso. | `[MANTENER INDEPENDIENTE INICIALMENTE]` |
| **Guardia Coordinador** | `includes/auth_coordinador.php` | Restringe a Rol 1. | Exclusivo para páginas que deban ser administradas por el Coordinador general. | Incompatible si el nuevo módulo tiene otros administradores con roles distintos. | `[ESPECÍFICO DE ASISTENCIA QR]` |
| **Guardia Docente** | `includes/auth_docente.php` | Restringe a Rol 2. | Exclusivo para el portal de docentes. | No aplica para funcionalidades de otros roles. | `[ESPECÍFICO DE ASISTENCIA QR]` |
| **Sistema Notificaciones** | `includes/notificaciones.php` | Mensajes flash en sesión, código de colores estricto y renderizado de Toasts. | Incluir `notificaciones.php`, llamar a las funciones específicas (`notificarCreacionExitosa`, etc.) y renderizar en la vista con `renderizarContenedorNotificaciones()`. | Compatible al 100%. Solo requiere que se incluyan los estilos CSS correspondientes en la vista. | `[ALTAMENTE REUTILIZABLE]` |

---

## 5. Estrategia de Futura Unificación (Sin Dependencia de GitHub)

Este procedimiento describe el protocolo técnico manual y determinista para fusionar ambos proyectos en un solo despliegue web, prescindiendo por completo de herramientas de control de versiones o repositorios compartidos:

### Fase 1: Inventario y Auditoría de Archivos de Ambos Proyectos
1. Generar un listado exhaustivo de todos los archivos de ambos proyectos (`dir /s /b` o script de inventario).
2. Comparar rutas relativas para identificar colisiones.
   - Si el proyecto complementario respetó el aislamiento de carpetas (`modulo_complementario/`, `assets/css/modulo_complementario/`), **el índice de colisiones directas será cero**.

### Fase 2: Decisión y Unificación de Base de Datos
Antes de mover archivos, se debe ejecutar una de dos decisiones arquitectónicas:
- **Opción A (Base de Datos Compartida - Recomendada):**
  1. Revisar el archivo `modulo_complementario.sql`.
  2. Verificar que ninguna sentencia contenga `CREATE DATABASE` ni `DROP DATABASE`.
  3. Comprobar que no existan tablas con nombres duplicados.
  4. Ejecutar el script SQL del módulo complementario dentro de la base de datos `control_asistencia_ingles`.
- **Opción B (Bases de Datos Separadas):**
  1. Mantener dos bases de datos en MySQL.
  2. Configurar una conexión específica `$pdoComplementario` dentro de `config/conexion_complementario.php`.

### Fase 3: Integración de Sesiones y Control de Acceso
Se debe consensuar cómo ingresarán los usuarios al módulo complementario:
1. **Si los usuarios son los mismos de ASISTENCIA QR:**
   - Se da de alta el nuevo rol en la tabla `roles` (ej. `INSERT INTO roles (id_rol, nombre) VALUES (3, 'Tutor')`).
   - Se crea `includes/auth_complementario.php` invocando `requerirRol(3);`.
   - Se añade el enlace al nuevo módulo en `coordinador/menu.php` o donde corresponda.
2. **Si el proyecto complementario tiene su propio acceso:**
   - Se mantiene su formulario de login dentro de `modulo_complementario/login.php`, asegurando que use una clave de sesión diferenciada o se integre con la sesión existente.

### Fase 4: Copia de Archivos al Árbol de Destino
1. Copiar la carpeta `modulo_complementario/` en la raíz de ASISTENCIA QR.
2. Copiar `assets/css/modulo_complementario/` en `assets/css/`.
3. Copiar `assets/js/modulo_complementario/` en `assets/js/`.
4. Enlazar la navegación modificando el menú centralizado correspondiente.

### Fase 5: Pruebas de Regresión y Validación
1. **Comprobación Sintáctica:** Ejecutar `php -l` sobre todos los archivos PHP copiados para asegurar que no haya errores de compilación por rutas relativas mal resueltas.
2. **Prueba de No Regresión en ASISTENCIA QR:** Iniciar sesión como Coordinador (`rol 1`) y verificar que Docentes, Niveles, Grupos, Alumnos, Periodos y Asignaciones sigan operando con normalidad.
3. **Prueba Funcional del Módulo Complementario:** Validar altas, ediciones, bajas lógicas, consultas y renderizado de mensajes flash en el nuevo módulo.
4. **Inspección de Logs:** Comprobar que `error_log` de Apache/PHP no registre warnings de cabeceras enviadas (`headers already sent`) ni fallos de índices indefinidos.

---

## 6. Contrato de Compatibilidad para el Desarrollador Complementario

> [!IMPORTANT]
> ### Reglas que debe seguir el desarrollador del proyecto complementario
>
> Estimado compañero, para que tu sistema y ASISTENCIA QR puedan unirse en el futuro en una sola plataforma sin necesidad de reprogramar tus módulos, es indispensable que cumplas con este contrato técnico:
>
> 1. **Trabaja dentro de tu propia carpeta (Cero invasión de la raíz):**
>    - Crea todos tus archivos funcionales dentro de una carpeta principal con el nombre de tu sistema (ejemplo: `tutorias/` o `mi_modulo/`).
>    - **NO** crees un archivo `index.php` en la raíz del proyecto; tu punto de entrada debe ser `mi_modulo/Index.php`.
>    - **NO** modifiques ni reemplaces ningún archivo existente de `coordinador/`, `docentes/` ni `includes/`.
>
> 2. **Separa tus archivos CSS y JavaScript en carpetas exclusivas:**
>    - Coloca tus estilos exclusivamente en `assets/css/mi_modulo/`.
>    - Coloca tus scripts exclusivamente en `assets/js/mi_modulo/`.
>    - Para evitar que tus estilos desconfiguren otras pantallas o viceversa, utiliza un prefijo en tus clases CSS principales (ejemplo: `.tut-card`, `.tut-tabla`, `.tut-modal`).
>
> 3. **Convenciones PHP obligatorias:**
>    - Comienza cada archivo PHP estrictamente con `declare(strict_types=1);`.
>    - Realiza todas las inclusiones mediante `require_once __DIR__ . '/ruta_relativa.php'`. Jamás uses rutas fijas como `C:/xampp/...`.
>    - Todo formulario `POST` debe redirigir mediante el patrón **PRG** (`header('Location: Index.php', true, 303); exit;`). Prohibido renderizar vistas directamente en respuestas a peticiones `POST`.
>
> 4. **Reglas para tu Base de Datos MySQL:**
>    - Diseña tus tablas en motor `InnoDB` y juego de caracteres `utf8mb4` con cotejamiento `utf8mb4_unicode_ci`.
>    - **Usa un prefijo en todas tus tablas** (por ejemplo: `tut_alumnos_atencion`, `tut_sesiones`, `tut_reportes`). Esto garantiza al 100% que tus tablas no colisionarán con las tablas ya existentes (`usuarios`, `alumnos`, `grupos`, etc.).
>    - Entrega tu base de datos en un archivo SQL limpio denominado `database/mi_modulo.sql` que contenga únicamente sentencias `CREATE TABLE` e `INSERT`. **No incluyas `CREATE DATABASE` ni `DROP DATABASE`.**
>
> 5. **Consultas a Base de Datos y Seguridad:**
>    - Utiliza obligatoriamente **PDO** con sentencias preparadas y parámetros vinculados (`$stmt->execute([':campo' => $valor])`). Queda estrictamente prohibido concatenar variables directas en el SQL (`"SELECT * FROM ... WHERE id = $id"`).
>    - Si vas a guardar o alterar registros en más de una tabla a la vez, envuelve las consultas en transacciones PDO (`beginTransaction()`, `commit()`, `rollBack()`).
>    - Protege todos tus formularios POST con tokens CSRF comparados con `hash_equals()`.
>    - Escapa cualquier dato que imprimas en el HTML con `htmlspecialchars($dato, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
>
> 6. **Interacciones y Notificaciones:**
>    - No utilices diálogos nativos del navegador (`window.alert()`, `window.confirm()`). Diseña modales en HTML/CSS para confirmar eliminaciones o cambios de estado.
>    - Al unificar, podrás utilizar el sistema central de alertas de ASISTENCIA QR (`includes/notificaciones.php`) con sus colores estándar: Verde para creaciones/activaciones, Amarillo para ediciones y Rojo para desactivaciones o errores.
>
> 7. **Dependencias Externas:**
>    - ASISTENCIA QR no utiliza Composer ni frameworks pesados. Si necesitas incorporar alguna librería PHP o JS externa, consúltalo previamente para acordar si se integrará de forma embebida o aislada.

---

## 7. Decisiones Técnicas Pendientes de Acuerdo Previo a la Unificación

Antes del día de la unificación física, ambos desarrolladores deben reunirse y definir:

1. **Estrategia de Conexión:** ¿El módulo complementario se alojará en la misma base de datos MySQL (`control_asistencia_ingles`) o mantendrá su propio archivo de base de datos?
2. **Modelo de Identidad y Roles:** ¿Los usuarios que accedan al nuevo sistema ya existen en la tabla `usuarios` de ASISTENCIA QR o el nuevo sistema tendrá su propio catálogo de cuentas y autenticación?
3. **Navegación Unificada:** ¿En qué menú se incorporará el acceso directo al nuevo módulo (menú de Coordinador, menú de Docente o un portal principal con selector de sistemas)?
4. **Políticas de Backup:** Procedimiento coordinado para respaldar las bases de datos antes de importar las nuevas tablas en el entorno definitivo.
