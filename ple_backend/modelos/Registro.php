<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Registro.php
 *
 * Patrón de Diseño: Active Record Inmutable (Append-Only Audit Log)
 * Responsabilidad: Representar una fila de la bitácora de auditoría `registros`
 * para el historial de modificaciones sobre calificaciones.
 *
 * Regla de Negocio Estricta:
 * - Esta entidad es INMUTABLE: carece de columna `activo` y de método `eliminar()`.
 * - Su método `guardar()` solo permite la operación `INSERT` para nuevos eventos
 *   de auditoría; bloquea cualquier intento de `UPDATE` sobre un registro existente.
 */

declare(strict_types=1);

class Registro
{
    // =========================================================================
    // 1. Propiedades del Modelo de Auditoría
    // =========================================================================

    public ?int $registro_id = null;
    public int $calificacion_id = 0;
    public float $nota_anterior = 0.0;
    public float $nota_nueva = 0.0;
    public ?string $comentario_anterior = null;
    public ?string $comentario_nuevo = null;
    public string $fecha_modificacion = '';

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

        $this->registro_id = isset($datos['registro_id']) && (int) $datos['registro_id'] > 0
            ? (int) $datos['registro_id']
            : null;

        $this->calificacion_id     = (int) ($datos['calificacion_id'] ?? 0);
        $this->nota_anterior       = (float) ($datos['nota_anterior'] ?? 0.0);
        $this->nota_nueva          = (float) ($datos['nota_nueva'] ?? 0.0);
        $this->comentario_anterior = isset($datos['comentario_anterior'])
            ? trim((string) $datos['comentario_anterior'])
            : null;
        $this->comentario_nuevo    = isset($datos['comentario_nuevo'])
            ? trim((string) $datos['comentario_nuevo'])
            : null;
        $this->fecha_modificacion  = (string) ($datos['fecha_modificacion'] ?? '');
    }

    // =========================================================================
    // 2. Persistencia Inmutable (Solo INSERT, prohibido UPDATE y DELETE)
    // =========================================================================

    /**
     * Inserta un nuevo registro inmutable en la bitácora `registros`.
     * Si el objeto ya posee un `$registro_id`, rechaza la operación para impedir
     * cualquier alteración histórica (prohibido UPDATE).
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si se insertó el evento de auditoría
     */
    public function guardar(PDO $pdo): bool
    {
        if ($this->registro_id !== null) {
            return false;
        }

        $fechaModificacion = trim($this->fecha_modificacion) !== ''
            ? trim($this->fecha_modificacion)
            : (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

        $sql = "
            INSERT INTO registros (
                calificacion_id,
                nota_anterior,
                nota_nueva,
                comentario_anterior,
                comentario_nuevo,
                fecha_modificacion
            ) VALUES (
                :calificacion_id,
                :nota_anterior,
                :nota_nueva,
                :comentario_anterior,
                :comentario_nuevo,
                :fecha_modificacion
            )
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([
            ':calificacion_id'     => $this->calificacion_id,
            ':nota_anterior'       => $this->nota_anterior,
            ':nota_nueva'          => $this->nota_nueva,
            ':comentario_anterior' => $this->comentario_anterior !== null ? trim($this->comentario_anterior) : null,
            ':comentario_nuevo'    => $this->comentario_nuevo !== null ? trim($this->comentario_nuevo) : null,
            ':fecha_modificacion'  => $fechaModificacion,
        ]);

        if ($exito) {
            $this->registro_id        = (int) $pdo->lastInsertId();
            $this->fecha_modificacion = $fechaModificacion;
        }

        return $exito;
    }

    // =========================================================================
    // 3. Método del Diagrama de Clases UML (Dominio de Auditoría)
    // =========================================================================

    /**
     * Registra un cambio de calificación en la bitácora de auditoría
     * (`+ registrarCambio() : void`).
     * Delega la inserción al método inmutable `guardar()`.
     */
    public function registrarCambio(PDO $pdo): void
    {
        $this->guardar($pdo);
    }

    // =========================================================================
    // 4. Métodos Estáticos de Consulta (Lectura de Historial)
    // =========================================================================

    /**
     * Obtiene todo el historial de auditoría asociado a una calificación específica,
     * ordenado desde el cambio más reciente hasta el más antiguo.
     *
     * @param PDO $pdo Conexión activa
     * @param int $calificacionId Identificador de la calificación (`calificacion_id`)
     * @return array<int, self> Arreglo de objetos Registro
     */
    public static function obtenerAuditoriaPorCalificacion(
        PDO $pdo,
        int $calificacionId
    ): array {
        $sql = "
            SELECT 
                registro_id,
                calificacion_id,
                nota_anterior,
                nota_nueva,
                comentario_anterior,
                comentario_nuevo,
                fecha_modificacion
            FROM registros
            WHERE calificacion_id = :calificacion_id
            ORDER BY fecha_modificacion DESC, registro_id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':calificacion_id' => $calificacionId]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Obtiene todo el historial de auditoría de un curso/acta (`id_asignacion_docente`),
     * enriquecido con datos del alumno, actividad, unidad y docente titular,
     * ordenado desde el cambio más reciente hasta el más antiguo.
     *
     * @param PDO $pdo Conexión activa
     * @param int $idAsignacionDocente Identificador de la asignación docente (curso/grupo)
     * @return array<int, array<string, mixed>>
     */
    public static function obtenerAuditoriaPorCurso(
        PDO $pdo,
        int $idAsignacionDocente
    ): array {
        if ($idAsignacionDocente <= 0) {
            return [];
        }

        $sql = "
            SELECT
                r.registro_id,
                r.calificacion_id,
                r.nota_anterior,
                r.nota_nueva,
                r.comentario_anterior,
                r.comentario_nuevo,
                r.fecha_modificacion,
                c.entrega_id,
                c.matricula,
                a.actividad_id,
                a.titulo AS actividad_titulo,
                t.tema_id,
                t.titulo AS tema_titulo,
                t.id_asignacion_docente,
                ad.numero_docente,
                TRIM(CONCAT_WS(' ', al.nombre, al.apellido_paterno, NULLIF(al.apellido_materno, ''))) AS alumno_nombre,
                TRIM(CONCAT_WS(' ', u.nombre, u.apellido_paterno, NULLIF(u.apellido_materno, ''))) AS docente_nombre
            FROM registros r
            INNER JOIN calificaciones c
                ON c.calificacion_id = r.calificacion_id
            INNER JOIN entregas e
                ON e.entrega_id = c.entrega_id
            INNER JOIN actividades a
                ON a.actividad_id = e.actividad_id
            INNER JOIN temas t
                ON t.tema_id = a.tema_id
            INNER JOIN asignaciones_docente ad
                ON ad.id_asignacion_docente = t.id_asignacion_docente
            INNER JOIN alumnos al
                ON al.matricula = c.matricula
            INNER JOIN usuarios u
                ON u.numero_identificador = ad.numero_docente
            WHERE t.id_asignacion_docente = :id_asignacion_docente
            ORDER BY r.fecha_modificacion DESC, r.registro_id DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_asignacion_docente' => $idAsignacionDocente]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

