# Auditoría Arquitectónica y Guía de Compatibilidad Técnica para la Futura Unificación de Proyectos PHP

- **Documento:** Revisión 2 (Segunda Auditoría Documental y Contrato de Compatibilidad)
- **Proyecto Base de Referencia:** ASISTENCIA QR
- **Fecha de Auditoría:** 2026-10-27
- **Archivo Previo:** Se conserva el documento inicial en `docs/ai-context/plan_arquitectura_e_integracion.md` como registro histórico.
- **Propósito:** Brindar al desarrollador del proyecto complementario un marco técnico riguroso, basado en evidencias comprobables del código fuente, para que su desarrollo independiente sea arquitectónicamente compatible y facilite una futura unificación sin fricciones, sin asumir integración por GitHub y sin imponer decisiones de infraestructura no consensuadas.

---

## 1. Contexto, Premisas y Criterios Documentales

### 1.1. Premisas Fundamentales
1. **Independencia Funcional:** El proyecto complementario **no** consiste en desarrollar el Portal Docente ni en implementar submódulos existentes de ASISTENCIA QR; es un sistema independiente con objetivos de negocio propios.
2. **Independencia de Plataforma/Git:** La unificación técnica final **no depende de GitHub** (ni de pull requests, ni de ramas compartidas, ni de forks). La compatibilidad debe garantizarse a nivel de código PHP, archivos, base de datos MySQL, sesiones y recursos frontend.
3. **Preservación y No Modificación:** ASISTENCIA QR es la referencia arquitectónica existente. No se modifica su código fuente, base de datos ni estructura física durante esta auditoría.
4. **No Imposición:** No se presupone que ambos proyectos compartirán obligatoriamente la misma base de datos, el mismo mecanismo de login o la misma sesión sin un acuerdo formal entre los desarrolladores.

### 1.2. Clasificación de Criterios
- `[VERIFICADO]`: Comprobado fehacientemente con inspección de archivos, código PHP, configuraciones o esquemas SQL del repositorio.
- `[RECOMENDADO]`: Buena práctica de diseño técnico propuesta para el proyecto complementario con el fin de evitar colisiones futuras.
- `[PENDIENTE DE DECISIÓN]`: Aspecto arquitectónico que carece de resolución unívoca en el código actual y requiere un acuerdo explícito entre ambos desarrolladores antes de la integración.

---

## 2. Auditoría Técnica de la Arquitectura Existente en ASISTENCIA QR

### 2.1. Estructura de Directorios y Archivos Relevantes
Inspección directa del árbol de trabajo:
```text
/ (raíz del proyecto)
├── index.php                          # [VERIFICADO] Punto de entrada general y login único para roles 1 y 2.
├── .env.example                       # [VERIFICADO] Plantilla de variables de entorno para conexión DB.
├── .gitignore                         # [VERIFICADO] Exclusiones de credenciales, lockfiles y memoria de IA.
├── README.md                          # [VERIFICADO] Guía de instalación en Windows, requisitos y respaldos.
├── AGENTS.md / GEMINI.md              # [VERIFICADO] Directrices y memoria compartida.
│
├── config/                            # Configuración del servidor y base de datos
│   ├── conexion.php                   # [VERIFICADO] Inicializador PDO con fallback y lectura parcial de env.
│   ├── inicializar_coordinador.php    # [VERIFICADO] Bootstrap de cuenta inicial de Coordinador.
│   ├── logout.php                     # [VERIFICADO] Cierre seguro de sesión (session_destroy) y redirección.
│   └── .coord_instalado.lock          # [VERIFICADO] Candado local de bloqueo de inicialización.
│
├── includes/                          # Componentes transversales
│   ├── auth.php                       # [VERIFICADO] Funciones base de sesión, autenticación y obtención de usuario.
│   ├── auth_coordinador.php           # [VERIFICADO] Guardia de acceso para Rol 1 (Coordinador) y helper de caché.
│   ├── auth_docente.php               # [VERIFICADO] Guardia de acceso para Rol 2 (Docente).
│   └── notificaciones.php             # [VERIFICADO] Sistema flash de sesión (PRG) y renderizado de Toasts.
│
├── coordinador/                       # Módulos del Rol Coordinador (Administrador)
│   ├── PanelCoordinador.php           # [VERIFICADO] Dashboard principal con métricas.
│   ├── menu.php                       # [VERIFICADO] Menú lateral y barra móvil del coordinador.
│   ├── docentes/                      # [VERIFICADO] CRUD y carga masiva CSV/TXT de docentes.
│   ├── niveles/                       # [VERIFICADO] CRUD y exportaciones de niveles académicos.
│   ├── grupos/                        # [VERIFICADO] CRUD y exportaciones de grupos.
│   ├── alumnos/                       # [VERIFICADO] CRUD y carga masiva de alumnos.
│   ├── periodos/                      # [VERIFICADO] Ciclos escolares y cierre inmutable.
│   └── asignaciones/                  # [VERIFICADO] Matriz de asignación de alumnos a grupos y periodos.
│
├── docentes/                          # Portal del Rol Docente (En construcción)
│   ├── panel_docente.php              # [VERIFICADO] Dashboard inicial del docente autenticado.
│   ├── menu.php                       # [VERIFICADO] Menú docente con accesos en estado "Próximamente".
│   ├── clases/                        # [VERIFICADO] Directorio reservado sin archivos funcionales.
│   ├── grupos/                        # [VERIFICADO] Directorio reservado sin archivos funcionales.
│   └── procesos/                      # [VERIFICADO] Procesamiento de asistencia (ProcesarAsistencia.php).
│
├── database/                          # Esquemas y migraciones
│   ├── control_asistencia_ingles.sql  # [VERIFICADO] Volcado SQL (DDL + datos semilla + datos de prueba).
│   └── migrations/                    # [VERIFICADO] Scripts SQL incrementales de asignaciones (up/down).
│
├── assets/                            # Recursos estáticos
│   ├── css/
│   │   ├── compartido/login.css       # [VERIFICADO] Estilos del formulario de inicio de sesión.
│   │   ├── coordinador/               # [VERIFICADO] Estilos modulares del coordinador.
│   │   └── docente/                   # [VERIFICADO] Estilos del portal docente.
│   └── js/
│       ├── compartido/                # [VERIFICADO] Scripts JS compartidos (menú, modales, etc.).
│       ├── coordinador/               # [VERIFICADO] Lógica JS modular del coordinador.
│       └── docente/                   # [VERIFICADO] Lógica JS del portal docente.
│
└── docs/                              # Memoria técnica versionable
    └── ai-context/                    # [VERIFICADO] Contexto arquitectónico, ADRs y bitácoras.
```

### 2.2. Tecnologías y Dependencias Verificables
- **PHP:** Versión 8.2 o superior (`declare(strict_types=1);` verificado en la totalidad de controladores y modelos).
- **Dependencias y Paquetes:** `[VERIFICADO: AUSENTES]` No existen `composer.json`, `composer.lock`, `package.json` ni `node_modules`. No hay frameworks PHP ni librerías CSS/JS externas. La arquitectura es 100% Vanilla PHP, Vanilla CSS y Vanilla JavaScript.
- **Base de Datos:** MySQL 8.x / MariaDB 10.6+ con motor `InnoDB` y cotejamiento `utf8mb4_unicode_ci`.
- **Extensiones PHP:** `pdo`, `pdo_mysql`, `mbstring`, `session`, `filter`, `json`, `zlib`.

### 2.3. Conexión a Base de Datos (`config/conexion.php`)
- **DSN y Opciones:**
  ```php
  $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
  $options = [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Excepciones ante errores SQL
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Arrays asociativos
      PDO::ATTR_EMULATE_PREPARES   => false,                  // Sentencias preparadas nativas reales
  ];
  ```
- **Variables Globales Expuestas:** Expone tanto `$pdo` como `$conexion` (sinónimo por compatibilidad).
- **Manejo de Errores:** Captura `PDOException`, escribe el detalle en `error_log()` sin mostrar datos de tablas o contraseñas al usuario y emite `http_response_code(500)`.
- **Estado de Entornos:** `[VERIFICADO PARCIAL]` Utiliza `getenv('DB_NAME') ?: 'control_asistencia_ingles'`, pero `$host` ('localhost'), `$user` ('root') y `$password` ('') tienen valores locales quemados por defecto.

### 2.4. Sesiones, Autenticación y Autorización
- **Gestión de Sesión:** `iniciarSesionSegura()` comprueba `session_status() === PHP_SESSION_NONE` antes de ejecutar `session_start()`.
- **Estructura de `$_SESSION` Verificada:**
  - `usuario_id` o `numero_docente` (string): Identificador primario en la tabla `usuarios`.
  - `id_rol` (int): Rol numérico (`1` = Coordinador, `2` = Docente).
  - `nombre`, `apellido_paterno`, `apellido_materno`, `correo`: Metadatos informativos.
- **Guardias de Acceso:**
  - `includes/auth_coordinador.php`: Ejecuta `requerirRol(1);`. Redirige a `index.php` ante rol no autorizado o sesión ausente.
  - `includes/auth_docente.php`: Ejecuta `requerirRol(2);`. Misma política restrictiva.
- **Cálculo de Rutas Relativas:** `obtenerRutaLogin()` resuelve dinámicamente la distancia a `index.php` (`../index.php`, `../../index.php`) mediante `realpath()` sin depender de nombres estáticos de VirtualHost.

### 2.5. Patrón de Tokens CSRF en el Código Real
- **En `index.php`:** Se utiliza un token general almacenado en `$_SESSION['csrf_token']` validado con `hash_equals()`.
- **En Módulos de Coordinador (ADR-002):** `[VERIFICADO]` Cada módulo maduro implementa una clave de sesión específica y aislada para su token CSRF:
  - Niveles: `$_SESSION['csrf_token_niveles']` (generado por `obtenerCsrfTokenNiveles()` y validado por `validarCsrfNiveles()`).
  - Periodos: `$_SESSION['csrf_token_periodos']` (generado por `obtenerCsrfTokenPeriodos()`).
  - Grupos: `$_SESSION['csrf_token_grupos']`.
  - Alumnos: `$_SESSION['csrf_token_alumnos']`.
  - Asignaciones: `$_SESSION['csrf_token_asignaciones']`.
- **Lección Arquitectónica:** Aislar los tokens por módulo previene que una petición concurrente en otra pestaña sobreescriba el token del formulario en edición.

### 2.6. Patrón Modular de Controladores y Modelos (ADR-002)
Cada módulo funcional maduro se compone de:
1. `Index.php`: Orquestador de vista, control de acceso, exportación temprana y captura de filtros `$_GET`.
2. `Consultas[Modulo].php`: Funciones de lectura pura con consultas `SELECT` preparadas.
3. `Crud[Modulo].php`: Funciones de escritura con validaciones de negocio y transacciones PDO.
4. `Crear.php`, `Editar.php`, `Estado.php`: Receptores `POST` con validación CSRF y redirección **PRG** (`redirigirPRG('Index.php')`).
5. `Exportador[Modulo].php`: Generación de reportes en `.xlsx`, `.pdf` y `.csv` respetando los filtros activos.

### 2.7. Notificaciones Flash (`includes/notificaciones.php`)
- Matriz semántica verificada:
  - Crear / Activar: Verde (`toast-success`).
  - Editar / Actualizar: Amarillo (`toast-warning`).
  - Desactivar / Eliminar / Error: Rojo (`toast-danger`).
- Mecanismo PRG: Las notificaciones se guardan en `$_SESSION['asistencia_qr_flash_messages']` y se vacían (`unset`) al consumirse mediante `renderizarContenedorNotificaciones()`.

### 2.8. Base de Datos Actual y Restricciones
- **Tablas Verificadas:** `usuarios`, `roles`, `niveles`, `grupos`, `periodos_escolares`, `alumnos`, `carreras`, `asignaciones_alumno`, `asignaciones_docente`, `sesiones_asistencia`, `asistencias`.
- **Integridad Referencial:** Todas las tablas secundarias contienen llaves foráneas formales (`CONSTRAINT ... FOREIGN KEY ... REFERENCES ... ON DELETE RESTRICT ON UPDATE CASCADE`).
- **Estados:** `ENUM('Activo', 'Inactivo')` (o `'Activo'`, `'Cerrado'`). Prioridad estricta al **borrado lógico** para no romper la integridad referencial de asistencias históricas.
- **Contenido del Archivo SQL:** `[VERIFICADO]` `database/control_asistencia_ingles.sql` contiene tanto las sentencias de estructura DDL (`CREATE TABLE`) como sentencias DML con datos semilla (`roles`, `niveles`) y registros de prueba/desarrollo (`usuarios`, `alumnos`).

---

## 3. Guía de Arquitectura para el Proyecto Complementario

### 3.1. Estructura de Directorios Aislada
El proyecto complementario debe residir completamente en su propio espacio de nombres de carpetas para evitar sobrescribir cualquier archivo de ASISTENCIA QR:

```text
PROYECTO COMPLEMENTARIO (Estructura de trabajo independiente)
├── [nombre_modulo_complementario]/     # Ejemplo: tutorias/, biblioteca/, seguimiento/
│   ├── Index.php                      # Punto de entrada o dashboard principal del nuevo sistema
│   ├── menu.php                       # Menú de navegación propio
│   ├── [submodulo]/
│   │   ├── Index.php                  # Orquestador y vista
│   │   ├── Consultas[Submodulo].php   # Capa de datos (SELECT)
│   │   ├── Crud[Submodulo].php        # Capa de negocio (INSERT, UPDATE)
│   │   ├── Crear.php                  # Receptor POST
│   │   ├── Editar.php                 # Receptor POST
│   │   ├── Estado.php                 # Receptor POST (cambio de estado)
│   │   └── Exportador[Submodulo].php  # Descargas
│   └── ...
│
├── config_[modulo]/                   # Configuración independiente durante desarrollo
│   └── conexion.php                   # Conexión local aislada
│
├── assets/                            # Recursos estáticos segregados
│   ├── css/[nombre_modulo]/           # CSS exclusivo del módulo
│   └── js/[nombre_modulo]/            # JS exclusivo del módulo
│
└── database/
    ├── [nombre_modulo]_esquema.sql    # ÚNICAMENTE DDL (CREATE TABLE)
    ├── [nombre_modulo]_semilla.sql    # ÚNICAMENTE datos iniciales indispensables
    └── [nombre_modulo]_pruebas.sql    # Opcional: datos ficticios de prueba local
```

### 3.2. Reglas de Prevención de Colisiones de Archivos

| Ubicación | Archivo en ASISTENCIA QR | Regla para el Proyecto Complementario |
|---|---|---|
| Raíz (`/`) | `index.php` | **PROHIBIDO crear `index.php` en la raíz.** Su punto de entrada debe ser `[nombre_modulo]/Index.php`. |
| `config/` | `conexion.php`, `logout.php` | No modificar ni sobrescribir. Trabajar con su propio archivo de configuración durante el desarrollo. |
| `includes/` | `auth.php`, `auth_coordinador.php`, `auth_docente.php` | No modificar. Si requiere autenticación o roles propios, crear un guardia específico (ej. `includes/auth_[modulo].php`). |
| `assets/css/` | `coordinador/`, `docente/`, `compartido/` | Colocar estilos en un subdirectorio exclusivo `assets/css/[nombre_modulo]/`. |
| `assets/js/` | `coordinador/`, `docente/`, `compartido/` | Colocar scripts en un subdirectorio exclusivo `assets/js/[nombre_modulo]/`. |

---

## 4. Convenciones Técnicas Obligatorias para Ambos Desarrolladores

### 4.1. Convenciones PHP
1. **Tipado Estricto:** Obligatorio en la primera línea de cada archivo:
   ```php
   <?php
   declare(strict_types=1);
   ```
2. **Inclusiones Relativas Robustas:** Prohibido usar rutas absolutas quemadas (`C:\xampp\...` o `/var/www/...`). Todas las inclusiones deben usar `__DIR__`:
   ```php
   require_once __DIR__ . '/../../includes/notificaciones.php';
   ```
3. **Control de Flujo PRG:** Todo formulario `POST` debe procesarse y culminar en redirección HTTP 303:
   ```php
   header('Location: Index.php', true, 303);
   exit;
   ```
4. **Validación Exhaustiva:** Sanitizar entradas y validar tipos antes de interactuar con la base de datos.
5. **Sin Salidas Previas a Cabeceras:** Prohibido emitir `echo`, `print` o espacios en blanco antes de `header()`, `session_start()` o llamadas a redirecciones.

### 4.2. Convenciones de Base de Datos y Alcance Real de los Prefijos

> [!WARNING]
> ### El uso de prefijos reduce colisiones pero NO garantiza una integración libre de conflictos
> El uso de un prefijo en los nombres de tabla (por ejemplo `tut_` o `bib_`) es una **medida preventiva eficaz para evitar que dos tablas se llamen igual**, pero **no resuelve por sí solo los siguientes problemas**:
> 1. **Diferencias de Collation:** Si el segundo proyecto usa `latin1` o `utf8mb4_general_ci`, cualquier JOIN o llave foránea contra tablas de ASISTENCIA QR (`utf8mb4_unicode_ci`) fallará con el error `Illegal mix of collations`.
> 2. **Tipos de Datos Incompatibles en Llaves Foráneas:** Si una tabla del nuevo proyecto referencia a `usuarios.numero_docente` (VARCHAR(30)) pero la define como INT o VARCHAR(50), MySQL rechazará la creación de la constraint.
> 3. **Colisión de Nombres de Constraints:** Los nombres de claves foráneas e índices (ej. `fk_usuario`, `idx_fecha`) son globales en el esquema de la base de datos. Deben prefijarse también (ej. `fk_tut_usuario_docente`).
> 4. **Triggers y Procedimientos Almacenados:** Comparten el mismo espacio de nombres del esquema; no deben nombrarse de forma genérica.

**Reglas de Base de Datos Verificadas y Obligatorias:**
- **Motor:** `InnoDB` exclusivamente.
- **Cotejamiento:** `utf8mb4` con collation `utf8mb4_unicode_ci`.
- **Llaves Primarias:** Enteros no signados `id_[nombre_singular] INT UNSIGNED NOT NULL AUTO_INCREMENT`.
- **Consultas Preparadas PDO:** Prohibida toda concatenación de variables en sentencias SQL. Uso exclusivo de placeholders nominales (`:param`) o posicionales (`?`).
- **Transacciones Atómicas:** Si una operación altera más de una tabla o requiere consistencia, envolver con `$pdo->beginTransaction()`, `$pdo->commit()` y `$pdo->rollBack()`.
- **Separación Obligatoria de Scripts SQL:**
  - El proyecto complementario **no debe entregar un dump monolítico con datos de prueba**.
  - Debe entregar archivos separados:
    1. `database/[modulo]_esquema.sql`: Solo DDL (`CREATE TABLE`, `ALTER TABLE ADD CONSTRAINT`). Prohibido incluir `CREATE DATABASE`, `USE` o `DROP DATABASE`.
    2. `database/[modulo]_datos_iniciales.sql`: Solo catálogos base estrictamente necesarios.
    3. `database/[modulo]_datos_prueba.sql`: Registros ficticios para pruebas locales.

### 4.3. Convenciones de Seguridad y Sesiones
1. **Tokens CSRF Aislados por Módulo:** Para no entrar en conflicto con la sesión compartida ni con otros formularios, el nuevo proyecto debe utilizar una clave de sesión específica para su token:
   ```php
   // Ejemplo en CrudSubmodulo.php:
   const CSRF_CLAVE_SUBMODULO = 'csrf_token_[nombre_submodulo]';
   ```
   Y validar mediante `hash_equals($_SESSION[CSRF_CLAVE_SUBMODULO] ?? '', $tokenRecibido)`.
2. **Escape Anti-XSS:** Toda salida de datos en el HTML debe escaparse con:
   ```php
   htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
   ```
3. **Manejo Seguro de Excepciones:** En bloques `catch (PDOException $e)`, registrar el fallo con `error_log()` y presentar al usuario un mensaje general sin exponer consultas SQL, nombres de tablas ni trazas.

### 4.4. Convenciones Frontend y Aislamiento Visual
1. **Encapsulamiento CSS:** Toda vista del proyecto complementario debe envolverse en un contenedor raíz con clase prefijada (ejemplo: `.modcomp-container`). Todas las reglas en `assets/css/[modulo]/` deben anidarse bajo ese selector para no alterar el menú ni otros paneles.
2. **Espacio de Nombres JavaScript:** Prohibido declarar variables y funciones sueltas en el ámbito global. Envolver el código en IIFEs:
   ```javascript
   (() => {
       'use strict';
       // Lógica del módulo complementario
   })();
   ```
3. **Modales Accesibles vs Diálogos Nativos:** Prohibido usar `window.alert()` y `window.confirm()`. Diseñar modales accesibles compatibles con cierre por tecla `Escape` y clic fuera del modal.

---

## 5. Análisis de Componentes Compartidos Existentes

| Componente | Ubicación Real | Responsabilidad | Viabilidad de Reutilización | Riesgo de Incompatibilidad |
|---|---|---|---|---|
| **`includes/notificaciones.php`** | `includes/notificaciones.php` | Mensajes flash en sesión, código de colores estandarizado y renderizado de Toasts. | `[ALTAMENTE REUTILIZABLE]` | Ninguno, siempre que el nuevo módulo incluya los estilos visuales de toasts en su vista. |
| **`config/conexion.php`** | `config/conexion.php` | Instancia singleton PDO (`$pdo` / `$conexion`). | `[ADAPTABLE CON DECISIÓN PREVIA]` | Si el proyecto complementario requiere otra base de datos física o credenciales distintas en desarrollo, fallará. Durante el desarrollo independiente debe usar su propia conexión. |
| **`includes/auth.php`** | `includes/auth.php` | Control de sesión, usuario activo y redirección al login raíz. | `[MANTENER INDEPENDIENTE INICIALMENTE]` | Diseñado exclusivamente para roles 1 (Coordinador) y 2 (Docente). Si el nuevo módulo atiende otros perfiles (ej. Tutores, Alumnos, Bibliotecarios), `requerirRol()` bloqueará el acceso. |
| **`includes/auth_coordinador.php` / `auth_docente.php`** | `includes/` | Guardias de rol restrictivas. | `[ESPECÍFICO DE ASISTENCIA QR]` | No deben utilizarse en el proyecto complementario a menos que sus vistas sean administradas exclusivamente por el Coordinador General (Rol 1). |

---

## 6. Procedimiento Formal de Futura Unificación (Sin GitHub)

Cuando ambos proyectos estén finalizados y listos para fusionarse en un solo despliegue, se ejecutará el siguiente procedimiento técnico estructurado:

```mermaid
flowchart TD
    A[Inicio: Preparación de Unificación] --> B[Paso 1: Respaldo Completo de Código y BD]
    B --> C[Paso 2: Inventario de Archivos y Detección de Colisiones]
    C --> D[Paso 3: Auditoría Estática del Script SQL DDL]
    D --> E[Paso 4: Despliegue en Entorno de Pruebas Aislado]
    E --> F[Paso 5: Ejecución de Scripts SQL en Base de Pruebas]
    F --> G[Paso 6: Copia de Módulos y Recursos Estáticos]
    G --> H[Paso 7: Pruebas de Sintaxis php -l]
    H --> I[Paso 8: Pruebas de No Regresión en ASISTENCIA QR]
    I --> J[Paso 9: Pruebas Funcionales del Nuevo Módulo]
    J --> K{¿Todo Aprobado?}
    K -- Sí --> L[Paso 10: Promoción a Entorno Definitivo]
    K -- No --> M[Paso de Reversión: Restaurar Respaldos del Paso 1]
```

### Paso 1: Respaldo Completo y Plan de Reversión
1. **Respaldo de Base de Datos:** Generar un volcado íntegro de la base de datos de producción/desarrollo:
   ```powershell
   mysqldump -u root -p control_asistencia_ingles > respaldo_previo_unificacion.sql
   ```
2. **Respaldo de Archivos:** Copiar el directorio completo de ASISTENCIA QR en una ubicación de respaldo comprimida.
3. **Plan de Reversión:** Si cualquier prueba crítica falla durante la unificación, se borra el directorio de trabajo, se restaura la copia de archivos y se reimporta `respaldo_previo_unificacion.sql`.

### Paso 2: Inventario de Archivos y Detección de Colisiones
1. Comparar el listado de archivos de ambos proyectos.
2. Comprobar que el proyecto complementario no contenga ningún archivo que coincida en ruta y nombre con los de ASISTENCIA QR (especialmente en la raíz, en `config/`, en `includes/` o en `assets/`).

### Paso 3: Auditoría Estática del Script SQL
1. Abrir `database/[modulo]_esquema.sql` y validar:
   - Que no contenga `CREATE DATABASE`, `USE` ni `DROP DATABASE`.
   - Que no contenga `DROP TABLE` ni sentencias destructivas.
   - Que todas las tablas tengan cotejamiento `utf8mb4_unicode_ci` y motor `InnoDB`.
   - Que los nombres de tablas, claves foráneas e índices no colisionen con los de ASISTENCIA QR.

### Paso 4 y 5: Integración en Entorno Aislado de Pruebas
1. Levantar una base de datos de prueba (`control_asistencia_test`).
2. Importar primero el esquema y datos de ASISTENCIA QR.
3. Importar el script `database/[modulo]_esquema.sql` y luego `database/[modulo]_datos_iniciales.sql`.
4. Verificar que MySQL no reporte errores de sintaxis, tipos incompatibles o fallos de collation.

### Paso 6 y 7: Copia de Archivos y Verificación Sintáctica
1. Copiar la carpeta del módulo dentro de la raíz de ASISTENCIA QR.
2. Copiar los estilos a `assets/css/[modulo]/` y los scripts a `assets/js/[modulo]/`.
3. Ejecutar comprobación de sintaxis en consola sobre todos los archivos incorporados:
   ```powershell
   Get-ChildItem -Path ".\nombre_modulo" -Filter *.php -Recurse | ForEach-Object { php -l $_.FullName }
   ```

### Paso 8 y 9: Pruebas de Regresión y Validación Funcional
1. **Pruebas de No Regresión en ASISTENCIA QR:**
   - Iniciar sesión como Coordinador (`rol 1`) en `index.php`.
   - Verificar altas, consultas, ediciones y exportaciones en Docentes, Niveles, Grupos, Alumnos, Periodos y Asignaciones.
   - Confirmar que las notificaciones flash y los modales sigan funcionando sin desconfiguraciones visuales.
2. **Pruebas del Módulo Complementario:**
   - Acceder al nuevo módulo y validar su flujo completo (CRUD, PRG, CSRF, modales).
   - Comprobar que en el `error_log` de PHP no aparezcan advertencias de `headers already sent`, `undefined index` o fallos de conexión PDO.

### Paso 10: Promoción o Reversión
- Si todas las aserciones son exitosas, se integra el enlace del nuevo módulo en el menú correspondiente (`coordinador/menu.php` o portal principal) y se da por completada la unificación.
- Si surge un fallo estructural que requiera rediseño, se activa de inmediato el plan de reversión del Paso 1.

---

## 7. Contrato de Compatibilidad para el Desarrollador Complementario

> [!IMPORTANT]
> ### Reglas que debe seguir el desarrollador del proyecto complementario
>
> Estimado compañero, para que tu sistema y ASISTENCIA QR puedan unificarse en el futuro sin necesidad de reescribir código ni generar conflictos, debes cumplir estrictamente con este contrato técnico:
>
> 1. **Espacio de Trabajo Aislado (Cero archivos en la raíz):**
>    - Desarrolla todo tu sistema dentro de una carpeta principal única (ejemplo: `tutorias/`, `biblioteca/` o `mi_modulo/`).
>    - **PROHIBIDO crear un archivo `index.php` en la raíz.** Tu pantalla de inicio o dashboard debe ubicarse en `mi_modulo/Index.php`.
>    - **NO modifiques ni sobrescribas** ningún archivo de las carpetas `coordinador/`, `docentes/`, `config/` ni `includes/`.
>
> 2. **Recursos Estáticos en Carpetas Exclusivas:**
>    - Coloca tus hojas de estilo en `assets/css/mi_modulo/`.
>    - Coloca tus scripts en `assets/js/mi_modulo/`.
>    - Envuelve tus vistas en un contenedor raíz con una clase prefijada (ejemplo: `.tut-wrapper`) y utiliza prefijos en tus clases CSS para que tus estilos no afecten las pantallas existentes.
>    - Todo tu código JavaScript debe estar encapsulado en funciones autoejecutables `(() => { 'use strict'; ... })();` sin variables globales.
>
> 3. **Convenciones PHP Obligatorias:**
>    - Inicia cada archivo PHP con `declare(strict_types=1);`.
>    - Todas las inclusiones deben ser relativas usando `require_once __DIR__ . '/ruta.php'`. Prohibido usar rutas absolutas de tu máquina (`C:/...`).
>    - Todo procesamiento de formulario `POST` debe terminar en una redirección HTTP 303 (Patrón **PRG**):
>      ```php
>      header('Location: Index.php', true, 303);
>      exit;
>      ```
>    - Queda prohibido imprimir HTML directamente como respuesta a una petición POST.
>
> 4. **Reglas Estrictas para la Base de Datos:**
>    - Utiliza motor `InnoDB` y cotejamiento exacto `utf8mb4_unicode_ci`.
>    - **Prefija todas tus tablas** (ejemplo: `tut_sesiones`, `tut_registros`). Esto reduce colisiones con las tablas existentes (`usuarios`, `alumnos`, `grupos`, etc.).
>    - Si vas a relacionar tus tablas con `usuarios` (clave `numero_docente` VARCHAR(30)) o `alumnos` (clave `matricula` VARCHAR(30)), asegúrate de que el tipo de datos y collation sean exactamente idénticos.
>    - Prefija también los nombres de tus llaves foráneas e índices (ejemplo: `fk_tut_usuario`).
>    - **Entrega tus scripts SQL separados:**
>      1. `database/mi_modulo_esquema.sql` (Solo `CREATE TABLE` sin `CREATE DATABASE` ni `DROP DATABASE`).
>      2. `database/mi_modulo_datos_iniciales.sql` (Solo catálogos base indispensables).
>      3. `database/mi_modulo_datos_prueba.sql` (Opcional, datos ficticios de prueba).
>
> 5. **Seguridad y Consultas SQL (PDO):**
>    - Todas las consultas a MySQL deben realizarse mediante **sentencias preparadas con PDO** vinculando parámetros en `execute()`. Prohibido concatenar variables directas en el SQL.
>    - Envuelve operaciones que afecten múltiples tablas en transacciones PDO (`beginTransaction`, `commit`, `rollBack`).
>    - Todo formulario POST debe incluir un campo oculto `csrf_token` validado con `hash_equals()`. Utiliza una clave de sesión específica para tu módulo (ej. `$_SESSION['csrf_token_mi_modulo']`).
>    - Escapa toda salida hacia el DOM con `htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
>
> 6. **Interacciones con el Usuario:**
>    - No utilices diálogos nativos (`alert()`, `confirm()`). Implementa modales accesibles en HTML y CSS.
>    - Durante la unificación podrás reutilizar el sistema de notificaciones flash central (`includes/notificaciones.php`) con sus colores institucionalizados: Verde (Crear/Activar), Amarillo (Editar), Rojo (Desactivar/Eliminar/Error).
>
> 7. **Dependencias:**
>    - No introduzcas dependencias de Composer, npm ni frameworks pesados sin previo acuerdo, para preservar la ligereza del sistema.

---

## 8. Decisiones Arquitectónicas que Requieren Acuerdo Previo

Ambos desarrolladores deben reunirse y definir explícitamente los siguientes puntos antes de la integración física:

1. **Topología de Base de Datos:**
   - *Opción A:* Unificar todo en la misma base de datos MySQL `control_asistencia_ingles`.
   - *Opción B:* Mantener dos bases de datos separadas en el mismo servidor MySQL con dos conexiones PDO independientes.
2. **Modelo de Autenticación y Cuentas:**
   - *Opción A:* Compartir la tabla `usuarios` y el formulario de `index.php`, añadiendo nuevos roles en la tabla `roles`.
   - *Opción B:* Mantener un catálogo de usuarios propio y una pantalla de login independiente para el módulo complementario.
3. **Punto de Entrada en la Navegación:**
   - ¿Cómo accederán los usuarios al nuevo sistema? ¿Desde un enlace en el menú lateral de Coordinador, desde una barra superior compartida o desde una pantalla intermedia de selección de sistemas?
4. **Política y Responsabilidad de Respaldos:**
   - Coordinar el cronograma y la responsabilidad técnica de generar y custodiar los respaldos antes de proceder a la fusión de código y datos.
