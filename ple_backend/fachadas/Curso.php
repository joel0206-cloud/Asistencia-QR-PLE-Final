<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/fachadas/Curso.php
 *
 * Patrón de Diseño: Facade (Fachada de Solo Lectura)
 * Responsabilidad: Unificar de forma no invasiva las tablas existentes del sistema
 * (`asignaciones_docente`, `grupos`, `niveles`, `periodos_escolares` y `usuarios`)
 * exponiendo una entidad de dominio limpia (`Curso`) para los módulos de la PLE.
 *
 * Regla de Negocio: Esta clase NUNCA realiza INSERT, UPDATE o DELETE sobre las
 * tablas del sistema original de Asistencia-QR.
 */

declare(strict_types=1);

class Curso implements ArrayAccess
{
    // =========================================================================
    // 1. Propiedades del Dominio (Tipado Estricto PHP 8.2)
    // =========================================================================

    public readonly int $idAsignacionDocente;
    public readonly string $numeroDocente;
    public readonly string $nombreDocente;
    public readonly int $idGrupo;
    public readonly string $nombreGrupo;
    public readonly string $estadoGrupo;
    public readonly int $idNivel;
    public readonly string $nombreNivel;
    public readonly string $estadoNivel;
    public readonly int $idPeriodo;
    public readonly string $nombrePeriodo;
    public readonly string $fechaInicioPeriodo;
    public readonly string $fechaFinPeriodo;
    public readonly string $estadoPeriodo;
    public readonly string $estadoAsignacion;
    public readonly int $totalAlumnosActivos;
    public readonly ?string $diasSemana;
    public readonly ?string $horaInicio;
    public readonly ?string $horaFin;

    /**
     * Constructor semánticamente hidratado desde la consulta SQL unificada.
     *
     * @param array<string, mixed> $fila Datos crudos de PDO::FETCH_ASSOC
     */
    public function __construct(array $fila)
    {
        $this->idAsignacionDocente = (int) $fila['id_asignacion_docente'];
        $this->numeroDocente       = (string) $fila['numero_docente'];
        $this->nombreDocente       = trim((string) ($fila['nombre_docente'] ?? ''));
        $this->idGrupo             = (int) $fila['id_grupo'];
        $this->nombreGrupo         = (string) $fila['nombre_grupo'];
        $this->estadoGrupo         = (string) ($fila['estado_grupo'] ?? 'Activo');
        $this->idNivel             = (int) $fila['id_nivel'];
        // Nota de compatibilidad: En la BD original la columna se llama `nombre_level`
        $this->nombreNivel         = (string) $fila['nombre_level'];
        $this->estadoNivel         = (string) ($fila['estado_nivel'] ?? 'Activo');
        $this->idPeriodo           = (int) $fila['id_periodo'];
        $this->nombrePeriodo       = (string) $fila['nombre_periodo'];
        $this->fechaInicioPeriodo  = (string) $fila['fecha_inicio'];
        $this->fechaFinPeriodo     = (string) $fila['fecha_fin'];
        $this->estadoPeriodo       = (string) $fila['estado_periodo'];
        $this->estadoAsignacion    = (string) $fila['estado_asignacion'];
        $this->totalAlumnosActivos = (int) ($fila['total_alumnos'] ?? 0);
        $this->diasSemana          = isset($fila['dias_semana']) && trim((string) $fila['dias_semana']) !== ''
            ? trim((string) $fila['dias_semana'])
            : null;
        $this->horaInicio          = isset($fila['hora_inicio']) && trim((string) $fila['hora_inicio']) !== ''
            ? trim((string) $fila['hora_inicio'])
            : null;
        $this->horaFin             = isset($fila['hora_fin']) && trim((string) $fila['hora_fin']) !== ''
            ? trim((string) $fila['hora_fin'])
            : null;
    }

    // =========================================================================
    // 2. Métodos de Comportamiento y Presentación Limpia (Helpers de Dominio)
    // =========================================================================

    /**
     * Devuelve la fecha actual en zona horaria America/Mexico_City en formato 'Y-m-d'.
     */
    public static function obtenerFechaHoyMexico(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');
    }

    /**
     * Devuelve una etiqueta legible para encabezados y tarjetas de la PLE.
     * Ejemplo: "Nivel A1-1 — Grupo A-R"
     */
    public function obtenerTituloCurso(): string
    {
        return sprintf('Nivel %s — %s', $this->nombreNivel, $this->nombreGrupo);
    }

    /**
     * Indica si el curso se encuentra vigente y operativo cumpliendo las 5 reglas:
     * 1. ad.estado = 'Activa'
     * 2. g.estado  = 'Activo'
     * 3. n.estado  = 'Activo'
     * 4. p.estado  = 'Activo'
     * 5. p.fecha_fin >= fecha actual (America/Mexico_City)
     */
    public function estaActivo(): bool
    {
        $hoy = self::obtenerFechaHoyMexico();

        return $this->estadoAsignacion === 'Activa'
            && $this->estadoGrupo === 'Activo'
            && $this->estadoNivel === 'Activo'
            && $this->estadoPeriodo === 'Activo'
            && $this->fechaFinPeriodo !== ''
            && $this->fechaFinPeriodo >= $hoy;
    }

    // =========================================================================
    // 2.1 Soporte ArrayAccess de Solo Lectura para Vistas Frontend
    // =========================================================================

    public function offsetExists(mixed $offset): bool
    {
        return $this->offsetGet($offset) !== null;
    }

    public function offsetGet(mixed $offset): mixed
    {
        return match ((string) $offset) {
            'id_curso', 'id_asignacion_docente' => $this->idAsignacionDocente,
            'numero_docente'                    => $this->numeroDocente,
            'nombre_docente'                    => $this->nombreDocente,
            'id_grupo'                          => $this->idGrupo,
            'nombre_grupo'                      => $this->nombreGrupo,
            'estado_grupo'                      => $this->estadoGrupo,
            'id_nivel'                          => $this->idNivel,
            'nivel_idioma', 'nombre_nivel'      => 'Nivel ' . $this->nombreNivel,
            'estado_nivel'                      => $this->estadoNivel,
            'nombre_curso'                      => $this->obtenerTituloCurso(),
            'id_periodo'                        => $this->idPeriodo,
            'nombre_periodo'                    => $this->nombrePeriodo,
            'fecha_inicio'                      => $this->fechaInicioPeriodo,
            'fecha_fin'                         => $this->fechaFinPeriodo,
            'estado_periodo'                    => $this->estadoPeriodo,
            'estado_asignacion'                 => $this->estadoAsignacion,
            'total_alumnos'                     => $this->totalAlumnosActivos,
            'dias_semana'                       => $this->diasSemana,
            'hora_inicio'                       => $this->horaInicio,
            'hora_fin'                          => $this->horaFin,
            'nombre_nivel_raw'                  => $this->nombreNivel,
            default                             => null,
        };
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new LogicException('La fachada Curso es de solo lectura.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new LogicException('La fachada Curso es de solo lectura.');
    }

    // =========================================================================
    // 3. Consultas de Fachada (Encapsulamiento de JOINs Complejos)
    // =========================================================================

    /**
     * Fragmento SQL base que encapsula el JOIN entre las tablas de Asistencia-QR.
     * Centralizar este SELECT evita duplicar lógica SQL en los métodos de búsqueda (DRY).
     */
    private static function obtenerSqlBase(): string
    {
        return "
            SELECT 
                ad.id_asignacion_docente,
                ad.numero_docente,
                ad.id_grupo,
                ad.id_periodo,
                ad.dias_semana,
                ad.hora_inicio,
                ad.hora_fin,
                ad.estado AS estado_asignacion,
                g.nombre_grupo,
                g.estado AS estado_grupo,
                n.id_nivel,
                n.nombre_level,
                n.estado AS estado_nivel,
                p.nombre AS nombre_periodo,
                p.fecha_inicio,
                p.fecha_fin,
                p.estado AS estado_periodo,
                CONCAT(
                    u.nombre, ' ', u.apellido_paterno,
                    IFNULL(CONCAT(' ', u.apellido_materno), '')
                ) AS nombre_docente,
                (
                    SELECT COUNT(*)
                    FROM asignaciones_alumno aa
                    WHERE aa.id_grupo = ad.id_grupo
                    AND aa.id_periodo = ad.id_periodo
                    AND (
                        aa.fecha_fin IS NULL
                        OR p.estado <> 'Activo'
                        OR p.fecha_fin < :hoy_alumnos
                        OR ad.estado <> 'Activa'
                    )
                ) AS total_alumnos
            FROM asignaciones_docente ad
            INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
            INNER JOIN niveles n ON n.id_nivel = g.id_nivel
            INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
            INNER JOIN usuarios u ON u.numero_identificador = ad.numero_docente
        ";
    }

    /**
     * Busca un curso específico por su llave primaria (`id_asignacion_docente`).
     *
     * @param PDO $pdo Conexión activa proveniente de `config/conexion.php`
     * @param int $idAsignacionDocente Identificador de la asignación docente
     * @return self|null Objeto Curso hidratado o null si no existe
     */
    public static function obtenerPorId(PDO $pdo, int $idAsignacionDocente): ?self
    {
        $hoy = self::obtenerFechaHoyMexico();
        $sql = self::obtenerSqlBase() . "
            WHERE ad.id_asignacion_docente = :id_asignacion
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id_asignacion' => $idAsignacionDocente,
            ':hoy_alumnos'   => $hoy,
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Obtiene la información básica hidratada de un curso por su ID (`id_asignacion_docente`).
     * Alias semántico de `obtenerPorId()` para las vistas del aula virtual.
     */
    public static function obtenerInformacionBasica(PDO $pdo, int $idAsignacionDocente): ?self
    {
        return self::obtenerPorId($pdo, $idAsignacionDocente);
    }

    /**
     * Obtiene todos los cursos asignados a un docente en particular.
     * Por defecto filtra únicamente asignaciones activas en periodos activos y vigentes por fecha.
     *
     * @param PDO $pdo Conexión activa
     * @param string $numeroDocente Número identificador del docente en sesión
     * @param bool $soloActivos Si es true, filtra cursos y periodos vigentes
     * @return array<int, self> Arreglo de objetos Curso
     */
    public static function obtenerPorDocente(
        PDO $pdo,
        string $numeroDocente,
        bool $soloActivos = true
    ): array {
        $hoy    = self::obtenerFechaHoyMexico();
        $params = [
            ':numero_docente' => $numeroDocente,
            ':hoy_alumnos'    => $hoy,
        ];

        $sql = self::obtenerSqlBase() . "
            WHERE ad.numero_docente = :numero_docente
        ";

        if ($soloActivos) {
            $sql .= "
                AND ad.estado = 'Activa'
                AND g.estado = 'Activo'
                AND n.estado = 'Activo'
                AND p.estado = 'Activo'
                AND p.fecha_fin >= :hoy
            ";
            $params[':hoy'] = $hoy;
        }

        $sql .= " ORDER BY p.fecha_inicio DESC, n.nombre_level ASC, g.nombre_grupo ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Obtiene únicamente los cursos finalizados/históricos del docente
     * (aquellos donde el periodo venció por fecha, fue cerrado o la asignación/grupo/nivel dejó de estar activo),
     * ordenados del periodo más reciente al más antiguo.
     *
     * @param PDO $pdo Conexión activa
     * @param string $numeroDocente Número identificador del docente en sesión
     * @return array<int, self>
     */
    public static function obtenerFinalizadosPorDocente(PDO $pdo, string $numeroDocente): array
    {
        $hoy = self::obtenerFechaHoyMexico();
        $sql = self::obtenerSqlBase() . "
            WHERE ad.numero_docente = :numero_docente
              AND (
                  p.estado <> 'Activo'
                  OR p.fecha_fin < :hoy
                  OR ad.estado <> 'Activa'
                  OR g.estado <> 'Activo'
                  OR n.estado <> 'Activo'
              )
            ORDER BY p.fecha_fin DESC, p.id_periodo DESC, n.nombre_level ASC, g.nombre_grupo ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':numero_docente' => $numeroDocente,
            ':hoy_alumnos'    => $hoy,
            ':hoy'            => $hoy,
        ]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Alias semántico para obtener únicamente los cursos activos asignados al docente.
     *
     * @param PDO $pdo Conexión activa
     * @param string $numeroDocente Número identificador del docente en sesión
     * @return array<int, self>
     */
    public static function obtenerCursosActivosPorDocente(PDO $pdo, string $numeroDocente): array
    {
        return self::obtenerPorDocente($pdo, $numeroDocente, true);
    }

    /**
     * Obtiene el curso activo en el que está inscrito un alumno por su matrícula.
     * Conecta `asignaciones_alumno` con `asignaciones_docente` a través de grupo y periodo.
     *
     * @param PDO $pdo Conexión activa
     * @param string $matricula Matrícula del estudiante
     * @return self|null Objeto Curso activo del alumno o null si no tiene asignación vigente
     */
    public static function obtenerCursoActivoPorAlumno(PDO $pdo, string $matricula): ?self
    {
        $hoy = self::obtenerFechaHoyMexico();
        $sql = self::obtenerSqlBase() . "
            INNER JOIN asignaciones_alumno aa
                ON aa.id_grupo = ad.id_grupo
                AND aa.id_periodo = ad.id_periodo
            WHERE aa.matricula = :matricula
                AND aa.fecha_fin IS NULL
                AND ad.estado = 'Activa'
                AND g.estado = 'Activo'
                AND n.estado = 'Activo'
                AND p.estado = 'Activo'
                AND p.fecha_fin >= :hoy
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':matricula'   => $matricula,
            ':hoy_alumnos' => $hoy,
            ':hoy'         => $hoy,
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Verifica si un curso pertenece legítimamente a un docente determinado.
     * Por defecto ($requiereActivo = true) exige que el curso esté vigente y activo;
     * para consultas de solo lectura en Historial se puede pasar $requiereActivo = false.
     *
     * @param PDO $pdo Conexión activa
     * @param int $idAsignacionDocente ID del curso
     * @param string $numeroDocente Identificador del docente en sesión
     * @param bool $requiereActivo Si es true, exige que el curso siga vigente/activo
     */
    public static function perteneceADocente(
        PDO $pdo,
        int $idAsignacionDocente,
        string $numeroDocente,
        bool $requiereActivo = true
    ): bool {
        $curso = self::obtenerPorId($pdo, $idAsignacionDocente);

        if ($curso === null || $curso->numeroDocente !== $numeroDocente) {
            return false;
        }

        return $requiereActivo ? $curso->estaActivo() : true;
    }
}

// Alias de compatibilidad para llamadas con namespace \Ple\Fachadas\Curso
if (!class_exists('Ple\\Fachadas\\Curso', false)) {
    class_alias(Curso::class, 'Ple\\Fachadas\\Curso');
}


// Alias de compatibilidad para llamadas con namespace \Ple\Fachadas\Curso
if (!class_exists('Ple\\Fachadas\\Curso', false)) {
    class_alias(Curso::class, 'Ple\\Fachadas\\Curso');
}