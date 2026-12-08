<?php
declare(strict_types=1);

class Calificacion
{
    public ?int $calificacion_id = null;
    public int $entrega_id = 0;
    public string $matricula = '';
    public float $nota = 0.0;
    public ?string $comentario = null;
    public string $fecha_calificacion = '';
    public bool $activo = true;

    public function __construct(array $datos = [])
    {
        if (empty($datos)) {
            return;
        }

        $this->calificacion_id = isset($datos['calificacion_id']) && (int) $datos['calificacion_id'] > 0
            ? (int) $datos['calificacion_id']
            : null;

        $this->entrega_id         = (int) ($datos['entrega_id'] ?? 0);
        $this->matricula          = trim((string) ($datos['matricula'] ?? ''));
        $this->nota               = (float) ($datos['nota'] ?? 0.0);
        $this->comentario         = isset($datos['comentario'])
            ? trim((string) $datos['comentario'])
            : null;
        $this->fecha_calificacion = (string) ($datos['fecha_calificacion'] ?? '');
        $this->activo             = isset($datos['activo'])
            ? (bool) (int) $datos['activo']
            : true;
    }

    public function guardar(PDO $pdo): bool
    {
        if ($this->calificacion_id === null) {
            $fechaCalificacion = trim($this->fecha_calificacion) !== ''
                ? trim($this->fecha_calificacion)
                : (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

            $sql = "
                INSERT INTO calificaciones (
                    entrega_id,
                    matricula,
                    nota,
                    comentario,
                    fecha_calificacion,
                    activo
                ) VALUES (
                    :entrega_id,
                    :matricula,
                    :nota,
                    :comentario,
                    :fecha_calificacion,
                    :activo
                )
            ";

            $stmt = $pdo->prepare($sql);
            $exito = $stmt->execute([
                ':entrega_id'         => $this->entrega_id,
                ':matricula'          => trim($this->matricula),
                ':nota'               => $this->nota,
                ':comentario'         => $this->comentario !== null ? trim($this->comentario) : null,
                ':fecha_calificacion' => $fechaCalificacion,
                ':activo'             => $this->activo ? 1 : 0,
            ]);

            if ($exito) {
                $this->calificacion_id    = (int) $pdo->lastInsertId();
                $this->fecha_calificacion = $fechaCalificacion;
            }

            return $exito;
        }

        $sql = "
            UPDATE calificaciones
               SET entrega_id = :entrega_id,
                   matricula  = :matricula,
                   nota       = :nota,
                   comentario = :comentario,
                   activo     = :activo
             WHERE calificacion_id = :calificacion_id
        ";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':entrega_id'      => $this->entrega_id,
            ':matricula'       => trim($this->matricula),
            ':nota'            => $this->nota,
            ':comentario'      => $this->comentario !== null ? trim($this->comentario) : null,
            ':activo'          => $this->activo ? 1 : 0,
            ':calificacion_id' => $this->calificacion_id,
        ]);
    }

    /** Baja lógica (activo = 0). */
    public function eliminar(PDO $pdo): bool
    {
        if ($this->calificacion_id === null || $this->calificacion_id <= 0) {
            return false;
        }

        $sql = "
            UPDATE calificaciones
               SET activo = 0
             WHERE calificacion_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([':id' => $this->calificacion_id]);

        if ($exito) {
            $this->activo = false;
        }

        return $exito;
    }

    public function asentarNota(PDO $pdo): void
    {
        $this->guardar($pdo);
    }

    public static function obtenerPorEntrega(PDO $pdo, int $entregaId): ?self
    {
        $sql = "
            SELECT 
                calificacion_id,
                entrega_id,
                matricula,
                nota,
                comentario,
                fecha_calificacion,
                activo
            FROM calificaciones
            WHERE entrega_id = :entrega_id
              AND activo = 1
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':entrega_id' => $entregaId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    public static function obtenerPorId(PDO $pdo, int $calificacionId, bool $soloActiva = true): ?self
    {
        $sql = "
            SELECT 
                calificacion_id,
                entrega_id,
                matricula,
                nota,
                comentario,
                fecha_calificacion,
                activo
            FROM calificaciones
            WHERE calificacion_id = :calificacion_id
        ";

        if ($soloActiva) {
            $sql .= " AND activo = 1";
        }

        $sql .= " LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':calificacion_id' => $calificacionId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    public static function obtenerEntregasCalificadas(PDO $pdo, int $cursoId): array
    {
        if ($cursoId <= 0) {
            return [];
        }

        $sql = "
            SELECT 
                c.calificacion_id,
                c.nota,
                c.comentario,
                c.fecha_calificacion,
                e.entrega_id,
                e.matricula,
                e.archivos_ruta,
                e.fecha_entrega,
                e.tardio,
                a.actividad_id,
                a.titulo AS actividad_titulo,
                a.ponderacion,
                a.fecha_limite,
                t.tema_id,
                t.titulo AS tema_titulo,
                t.orden AS tema_orden,
                al.nombre,
                al.apellido_paterno,
                al.apellido_materno,
                TRIM(CONCAT_WS(' ', al.nombre, al.apellido_paterno, al.apellido_materno)) AS nombre_alumno
            FROM calificaciones c
            INNER JOIN entregas e
                ON e.entrega_id = c.entrega_id
               AND e.activo = 1
            INNER JOIN actividades a
                ON a.actividad_id = e.actividad_id
               AND a.activo = 1
            INNER JOIN temas t
                ON t.tema_id = a.tema_id
               AND t.activo = 1
            INNER JOIN alumnos al
                ON al.matricula = e.matricula
            WHERE t.id_asignacion_docente = :curso_id
              AND c.activo = 1
            ORDER BY t.orden ASC, t.tema_id ASC, a.actividad_id ASC, c.fecha_calificacion DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':curso_id' => $cursoId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

