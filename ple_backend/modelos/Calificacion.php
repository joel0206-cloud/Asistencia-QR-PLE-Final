<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Calificacion.php
 *
 * Patrón de Diseño: Active Record
 * Responsabilidad: Representar una fila de la tabla `calificaciones` en memoria y
 * encapsular sus operaciones de persistencia (INSERT, UPDATE, Soft-Delete)
 * y consulta mediante PDO.
 *
 * Regla de Negocio: Prohibido usar DELETE FROM. La baja lógica se aplica
 * exclusivamente actualizando la columna `activo = 0`.
 */

declare(strict_types=1);

class Calificacion
{
    // =========================================================================
    // 1. Propiedades del Modelo (Mutables para Active Record)
    // =========================================================================

    public ?int $calificacion_id = null;
    public int $entrega_id = 0;
    public string $matricula = '';
    public float $nota = 0.0;
    public ?string $comentario = null;
    public string $fecha_calificacion = '';
    public bool $activo = true;

    /**
     * Constructor con hidratación opcional.
     *
     * @param array<string, mixed> $datos Arreglo asociativo opcional
     */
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

    // =========================================================================
    // 2. Métodos Operativos Active Record (Persistencia y Baja Lógica)
    // =========================================================================

    /**
     * Persiste el estado actual del objeto en la tabla `calificaciones`.
     * - Si `$this->calificacion_id` es null, ejecuta un INSERT y asigna el ID autogenerado.
     * - Si `$this->calificacion_id` ya existe, ejecuta un UPDATE sobre esa fila.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si la operación tuvo éxito
     */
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

    /**
     * Aplica la baja lógica (Soft-Delete) sobre la calificación actual.
     * Actualiza `activo = 0` sin eliminar el registro físico en la base de datos.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si se desactivó correctamente
     */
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

    // =========================================================================
    // 3. Métodos del Diagrama de Clases UML (Dominio Operativo)
    // =========================================================================

    /**
     * Asienta la nota y retroalimentación de una entrega (`+ asentarNota() : void`).
     * Delega la persistencia al método Active Record `guardar()`.
     */
    public function asentarNota(PDO $pdo): void
    {
        $this->guardar($pdo);
    }

    // =========================================================================
    // 4. Métodos Estáticos de Consulta (Lectura Hidratada)
    // =========================================================================

    /**
     * Obtiene la calificación activa (`activo = 1`) correspondiente a una entrega.
     *
     * @param PDO $pdo Conexión activa
     * @param int $entregaId Identificador de la entrega (`entrega_id`)
     * @return self|null Objeto Calificacion hidratado o null si aún no ha sido calificada
     */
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

    /**
     * Busca una calificación específica por su llave primaria (`calificacion_id`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $calificacionId Identificador de la calificación
     * @param bool $soloActiva Si es true, solo devuelve la calificación si `activo = 1`
     * @return self|null Objeto Calificacion hidratado o null si no existe
     */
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

    /**
     * Obtiene todas las entregas que ya cuentan con calificación activa en un curso (RF7-3).
     *
     * Reglas de Negocio:
     * - Une con INNER JOIN `calificaciones`, `entregas`, `actividades`, `temas` y `alumnos` (usuarios).
     * - Filtra exclusivamente registros donde `entregas.activo = 1` y `calificaciones.activo = 1`.
     * - Ordena por Unidad (`temas.orden ASC`), `tema_id`, `actividad_id` y por fecha de calificación DESC.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int $cursoId Identificador del curso (`id_asignacion_docente`)
     * @return array<int, array<string, mixed>> Lista de entregas evaluadas agrupables
     */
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

