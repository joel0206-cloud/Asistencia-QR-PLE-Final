<?php
/**
 * Fachada de solo lectura para alumnos (no modifica tablas base del sistema).
 */

declare(strict_types=1);

class AlumnoPLE
{
    public readonly string $matricula;
    public readonly string $nombre;
    public readonly string $apellidoPaterno;
    public readonly string $apellidoMaterno;
    public readonly string $nombreCompleto;
    public readonly string $correo;
    public readonly int $idCarrera;
    public readonly string $nombreCarrera;
    public readonly int $semestreActual;
    public readonly string $grupoAcademico;
    public readonly string $estado;

    public function __construct(array $fila)
    {
        $this->matricula       = (string) $fila['matricula'];
        $this->nombre          = trim((string) ($fila['nombre'] ?? ''));
        $this->apellidoPaterno = trim((string) ($fila['apellido_paterno'] ?? ''));
        $this->apellidoMaterno = trim((string) ($fila['apellido_materno'] ?? ''));

        $partesNombre = array_filter(
            [$this->nombre, $this->apellidoPaterno, $this->apellidoMaterno],
            static fn(string $parte): bool => $parte !== ''
        );
        $this->nombreCompleto  = implode(' ', $partesNombre);

        $this->correo          = trim((string) ($fila['correo_institucional'] ?? $fila['correo'] ?? ''));
        $this->idCarrera       = (int) ($fila['id_carrera'] ?? 0);
        $this->nombreCarrera   = trim((string) ($fila['nombre_carrera'] ?? 'Sin carrera asignada'));
        $this->semestreActual  = (int) ($fila['semestre_actual'] ?? 0);
        $this->grupoAcademico  = trim((string) ($fila['grupo_academico'] ?? ''));
        $this->estado          = (string) ($fila['estado'] ?? 'Inactivo');
    }

    public function estaActivo(): bool
    {
        return $this->estado === 'Activo';
    }

    /** Formato "Apellidos, Nombre" para listas y actas ordenadas. */
    public function obtenerNombreFormatoLista(): string
    {
        $apellidos = trim($this->apellidoPaterno . ' ' . $this->apellidoMaterno);
        return sprintf('%s, %s', $apellidos, $this->nombre);
    }

    private static function obtenerSqlBase(): string
    {
        return "
            SELECT 
                a.*,
                c.nombre AS nombre_carrera
            FROM alumnos a
            LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
        ";
    }

    public static function obtenerPorMatricula(PDO $pdo, string $matricula): ?self
    {
        $matriculaLimpia = trim($matricula);
        if ($matriculaLimpia === '') {
            return null;
        }

        $sql = self::obtenerSqlBase() . "
            WHERE a.matricula = :matricula
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':matricula' => $matriculaLimpia]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Lista alumnos inscritos en el curso; incluye históricos cuando $incluirHistoricos es true o el periodo ya cerró.
     */
    public static function obtenerAlumnosPorCurso(
        PDO $pdo,
        int $idAsignacionDocente,
        bool $soloAlumnosActivos = true,
        bool $incluirHistoricos = false
    ): array {
        $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

        $sql = "
            SELECT DISTINCT
                a.*,
                c.nombre AS nombre_carrera
            FROM alumnos a
            LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
            INNER JOIN asignaciones_alumno aa
                ON aa.matricula = a.matricula
            INNER JOIN asignaciones_docente ad
                ON ad.id_grupo = aa.id_grupo
               AND ad.id_periodo = aa.id_periodo
            INNER JOIN grupos g
                ON g.id_grupo = ad.id_grupo
            INNER JOIN niveles n
                ON n.id_nivel = g.id_nivel
            INNER JOIN periodos_escolares p
                ON p.id_periodo = ad.id_periodo
            WHERE ad.id_asignacion_docente = :id_asignacion
              AND (
                  :incluir_historicos = 1
                  OR aa.fecha_fin IS NULL
                  OR p.estado <> 'Activo'
                  OR p.fecha_fin < :hoy
                  OR ad.estado <> 'Activa'
                  OR g.estado <> 'Activo'
                  OR n.estado <> 'Activo'
              )
        ";

        if ($soloAlumnosActivos && !$incluirHistoricos) {
            $sql .= " AND (a.estado = 'Activo' OR p.estado <> 'Activo' OR p.fecha_fin < :hoy_estado OR ad.estado <> 'Activa')";
        }

        $sql .= " ORDER BY a.apellido_paterno ASC, a.apellido_materno ASC, a.nombre ASC";

        $params = [
            ':id_asignacion'      => $idAsignacionDocente,
            ':incluir_historicos' => $incluirHistoricos ? 1 : 0,
            ':hoy'                => $hoy,
        ];

        if ($soloAlumnosActivos && !$incluirHistoricos) {
            $params[':hoy_estado'] = $hoy;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Verifica inscripción del alumno; por defecto exige curso y periodo vigentes.
     */
    public static function estaInscritoEnCurso(
        PDO $pdo,
        string $matricula,
        int $idAsignacionDocente,
        bool $requiereActivo = true
    ): bool {
        $hoy = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

        $sql = "
            SELECT COUNT(*)
            FROM asignaciones_alumno aa
            INNER JOIN asignaciones_docente ad
                ON ad.id_grupo = aa.id_grupo
               AND ad.id_periodo = aa.id_periodo
            INNER JOIN grupos g
                ON g.id_grupo = ad.id_grupo
            INNER JOIN niveles n
                ON n.id_nivel = g.id_nivel
            INNER JOIN periodos_escolares p
                ON p.id_periodo = ad.id_periodo
            INNER JOIN alumnos a
                ON a.matricula = aa.matricula
            WHERE aa.matricula = :matricula
              AND ad.id_asignacion_docente = :id_asignacion
        ";

        $params = [
            ':matricula'     => trim($matricula),
            ':id_asignacion' => $idAsignacionDocente,
        ];

        if ($requiereActivo) {
            $sql .= "
              AND aa.fecha_fin IS NULL
              AND ad.estado = 'Activa'
              AND g.estado = 'Activo'
              AND n.estado = 'Activo'
              AND p.estado = 'Activo'
              AND p.fecha_fin >= :hoy
              AND a.estado = 'Activo'
            ";
            $params[':hoy'] = $hoy;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}

