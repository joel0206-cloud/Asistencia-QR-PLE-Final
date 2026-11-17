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
    public readonly int $idNivel;
    public readonly string $nombreNivel;
    public readonly int $idPeriodo;
    public readonly string $nombrePeriodo;
    public readonly string $fechaInicioPeriodo;
    public readonly string $fechaFinPeriodo;
    public readonly string $estadoPeriodo;
    public readonly string $estadoAsignacion;
    public readonly int $totalAlumnosActivos;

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
        $this->idNivel             = (int) $fila['id_nivel'];
        // Nota de compatibilidad: En la BD original la columna se llama `nombre_level`
        $this->nombreNivel         = (string) $fila['nombre_level'];
        $this->idPeriodo           = (int) $fila['id_periodo'];
        $this->nombrePeriodo       = (string) $fila['nombre_periodo'];
        $this->fechaInicioPeriodo  = (string) $fila['fecha_inicio'];
        $this->fechaFinPeriodo     = (string) $fila['fecha_fin'];
        $this->estadoPeriodo       = (string) $fila['estado_periodo'];
        $this->estadoAsignacion    = (string) $fila['estado_asignacion'];
        $this->totalAlumnosActivos = (int) ($fila['total_alumnos'] ?? 0);
    }

    // =========================================================================
    // 2. Métodos de Comportamiento y Presentación Limpia (Helpers de Dominio)
    // =========================================================================

    /**
     * Devuelve una etiqueta legible para encabezados y tarjetas de la PLE.
     * Ejemplo: "Nivel A1-1 — Grupo A-R"
     */
    public function obtenerTituloCurso(): string
    {
        return sprintf('Nivel %s — %s', $this->nombreNivel, $this->nombreGrupo);
    }

    /**
     * Indica si el curso se encuentra operativo tanto en su asignación como en su periodo.
     */
    public function estaActivo(): bool
    {
        return $this->estadoAsignacion === 'Activa'
            && $this->estadoPeriodo === 'Activo';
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
            'id_nivel'                          => $this->idNivel,
            'nivel_idioma', 'nombre_nivel'      => 'Nivel ' . $this->nombreNivel,
            'nombre_curso'                      => $this->obtenerTituloCurso(),
            'id_periodo'                        => $this->idPeriodo,
            'nombre_periodo'                    => $this->nombrePeriodo,
            'fecha_inicio'                      => $this->fechaInicioPeriodo,
            'fecha_fin'                         => $this->fechaFinPeriodo,
            'estado_periodo'                    => $this->estadoPeriodo,
            'estado_asignacion'                 => $this->estadoAsignacion,
            'total_alumnos'                     => $this->totalAlumnosActivos,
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
                ad.estado AS estado_asignacion,
                g.nombre_grupo,
                n.id_nivel,
                n.nombre_level,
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
                    AND aa.fecha_fin IS NULL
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
        $sql = self::obtenerSqlBase() . "
            WHERE ad.id_asignacion_docente = :id_asignacion
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_asignacion' => $idAsignacionDocente]);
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
     * Por defecto filtra únicamente asignaciones activas en periodos activos.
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
        $sql = self::obtenerSqlBase() . "
            WHERE ad.numero_docente = :numero_docente
        ";

        if ($soloActivos) {
            $sql .= "
                AND ad.estado = 'Activa'
                AND g.estado = 'Activo'
                AND n.estado = 'Activo'
                AND p.estado = 'Activo'
            ";
        }

        $sql .= " ORDER BY p.fecha_inicio DESC, n.nombre_level ASC, g.nombre_grupo ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':numero_docente' => $numeroDocente]);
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
        $sql = self::obtenerSqlBase() . "
            INNER JOIN asignaciones_alumno aa
                ON aa.id_grupo = ad.id_grupo
                AND aa.id_periodo = ad.id_periodo
            WHERE aa.matricula = :matricula
                AND aa.fecha_fin IS NULL
                AND ad.estado = 'Activa'
                AND p.estado = 'Activo'
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':matricula' => $matricula]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Verifica si un curso pertenece legítimamente a un docente determinado.
     * Útil como guardia de autorización antes de permitir crear temas o calificar.
     *
     * @param PDO $pdo Conexión activa
     * @param int $idAsignacionDocente ID del curso
     * @param string $numeroDocente Identificador del docente en sesión
     */
    public static function perteneceADocente(
        PDO $pdo,
        int $idAsignacionDocente,
        string $numeroDocente
    ): bool {
        $curso = self::obtenerPorId($pdo, $idAsignacionDocente);

        if ($curso === null) {
            return false;
        }

        return $curso->numeroDocente === $numeroDocente && $curso->estaActivo();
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