<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Entrega.php
 *
 * Patrón de Diseño: Active Record
 * Responsabilidad: Representar una fila de la tabla `entregas` en memoria y
 * encapsular sus operaciones de persistencia (INSERT, UPDATE, anulación por
 * reemplazo, validación de tiempos límite y Soft-Delete) mediante PDO.
 *
 * Regla de Negocio: Prohibido usar DELETE FROM. La baja lógica se aplica
 * exclusivamente actualizando la columna `activo = 0`.
 */

declare(strict_types=1);

class Entrega
{
    // =========================================================================
    // 1. Propiedades del Modelo (Mutables para Active Record)
    // =========================================================================

    public ?int $entrega_id = null;
    public int $actividad_id = 0;
    public string $matricula = '';
    public string $archivos_ruta = '';
    public string $fecha_entrega = '';
    public ?string $fecha_anulacion = null;
    public bool $tardio = false;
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

        $this->entrega_id = isset($datos['entrega_id']) && (int) $datos['entrega_id'] > 0
            ? (int) $datos['entrega_id']
            : null;

        $this->actividad_id  = (int) ($datos['actividad_id'] ?? 0);
        $this->matricula     = trim((string) ($datos['matricula'] ?? ''));
        $this->archivos_ruta = trim((string) ($datos['archivos_ruta'] ?? ''));
        $this->fecha_entrega = (string) ($datos['fecha_entrega'] ?? '');

        $fechaAnulacion = isset($datos['fecha_anulacion']) ? trim((string) $datos['fecha_anulacion']) : '';
        $this->fecha_anulacion = $fechaAnulacion !== '' ? $fechaAnulacion : null;

        $this->tardio = isset($datos['tardio'])
            ? (bool) (int) $datos['tardio']
            : false;

        $this->activo = isset($datos['activo'])
            ? (bool) (int) $datos['activo']
            : true;
    }

    // =========================================================================
    // 2. Métodos Operativos Active Record (Persistencia y Baja Lógica)
    // =========================================================================

    /**
     * Persiste el estado actual del objeto en la tabla `entregas`.
     * - Si `$this->entrega_id` es null, ejecuta un INSERT y asigna el ID autogenerado.
     * - Si `$this->entrega_id` ya existe, ejecuta un UPDATE sobre esa fila.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si la operación tuvo éxito
     */
    public function guardar(PDO $pdo): bool
    {
        if ($this->entrega_id === null) {
            $fechaEntrega = trim($this->fecha_entrega) !== ''
                ? trim($this->fecha_entrega)
                : (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

            $sql = "
                INSERT INTO entregas (
                    actividad_id,
                    matricula,
                    archivos_ruta,
                    fecha_entrega,
                    fecha_anulacion,
                    tardio,
                    activo
                ) VALUES (
                    :actividad_id,
                    :matricula,
                    :archivos_ruta,
                    :fecha_entrega,
                    :fecha_anulacion,
                    :tardio,
                    :activo
                )
            ";

            $stmt = $pdo->prepare($sql);
            $exito = $stmt->execute([
                ':actividad_id'    => $this->actividad_id,
                ':matricula'       => trim($this->matricula),
                ':archivos_ruta'   => trim($this->archivos_ruta),
                ':fecha_entrega'   => $fechaEntrega,
                ':fecha_anulacion' => $this->fecha_anulacion,
                ':tardio'          => $this->tardio ? 1 : 0,
                ':activo'          => $this->activo ? 1 : 0,
            ]);

            if ($exito) {
                $this->entrega_id    = (int) $pdo->lastInsertId();
                $this->fecha_entrega = $fechaEntrega;
            }

            return $exito;
        }

        $sql = "
            UPDATE entregas
               SET actividad_id    = :actividad_id,
                   matricula       = :matricula,
                   archivos_ruta   = :archivos_ruta,
                   fecha_entrega   = :fecha_entrega,
                   fecha_anulacion = :fecha_anulacion,
                   tardio          = :tardio,
                   activo          = :activo
             WHERE entrega_id = :entrega_id
        ";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':actividad_id'    => $this->actividad_id,
            ':matricula'       => trim($this->matricula),
            ':archivos_ruta'   => trim($this->archivos_ruta),
            ':fecha_entrega'   => trim($this->fecha_entrega),
            ':fecha_anulacion' => $this->fecha_anulacion,
            ':tardio'          => $this->tardio ? 1 : 0,
            ':activo'          => $this->activo ? 1 : 0,
            ':entrega_id'      => $this->entrega_id,
        ]);
    }

    /**
     * Aplica la baja lógica (Soft-Delete) sobre la entrega actual.
     * Actualiza `activo = 0` sin destruir el registro físico en la base de datos.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si se desactivó correctamente
     */
    public function eliminar(PDO $pdo): bool
    {
        if ($this->entrega_id === null || $this->entrega_id <= 0) {
            return false;
        }

        $sql = "
            UPDATE entregas
               SET activo = 0
             WHERE entrega_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([':id' => $this->entrega_id]);

        if ($exito) {
            $this->activo = false;
        }

        return $exito;
    }

    // =========================================================================
    // 3. Métodos del Diagrama de Clases y Secuencia UML (Dominio Operativo)
    // =========================================================================

    /**
     * Registra la entrega adjuntada por el estudiante (`+ adjuntarArchivo() : boolean`).
     * Delega la inserción al método Active Record `guardar()`.
     */
    public function adjuntarArchivo(PDO $pdo): bool
    {
        return $this->guardar($pdo);
    }

    /**
     * Anula la entrega previa cuando el alumno sube una nueva versión antes de
     * ser calificada (`+ remplazarEntrega() : void`).
     * Invoca `eliminar()` (Soft-Delete `activo = 0`) y estampa la fecha y hora
     * exacta de anulación en `fecha_anulacion`.
     */
    public function remplazarEntrega(PDO $pdo): void
    {
        if ($this->entrega_id === null || $this->entrega_id <= 0) {
            return;
        }

        if ($this->eliminar($pdo)) {
            $ahora = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

            $sql = "
                UPDATE entregas
                   SET fecha_anulacion = :fecha_anulacion
                 WHERE entrega_id = :id
            ";

            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([':fecha_anulacion' => $ahora, ':id' => $this->entrega_id])) {
                $this->fecha_anulacion = $ahora;
            }
        }
    }

    /**
     * Evalúa si el envío se realiza fuera del tiempo límite de la actividad
     * (`+ evaluarRetraso() : boolean`).
     * Compara `$this->fecha_entrega` (o la hora actual si aún no se ha fijado)
     * contra `$fechaLimiteActividad` y asigna `$this->tardio = true` si la supera.
     *
     * @param string $fechaLimiteActividad Fecha límite de la actividad ('Y-m-d H:i:s')
     * @return bool True si la entrega es tardía, false si está en tiempo
     */
    public function evaluarRetraso(string $fechaLimiteActividad): bool
    {
        $zonaHoraria = new DateTimeZone('America/Mexico_City');

        $fechaReferencia = trim($this->fecha_entrega) !== ''
            ? new DateTimeImmutable(trim($this->fecha_entrega), $zonaHoraria)
            : new DateTimeImmutable('now', $zonaHoraria);

        $fechaLimite = new DateTimeImmutable(trim($fechaLimiteActividad), $zonaHoraria);

        $this->tardio = ($fechaReferencia > $fechaLimite);

        return $this->tardio;
    }

    // =========================================================================
    // 4. Métodos Estáticos de Consulta (Lectura Hidratada)
    // =========================================================================

    /**
     * Obtiene la única entrega activa (`activo = 1`) que haya subido un estudiante
     * para una actividad específica.
     *
     * @param PDO $pdo Conexión activa
     * @param int $actividadId Identificador de la actividad (`actividad_id`)
     * @param string $matricula Matrícula del alumno (`matricula`)
     * @return self|null Objeto Entrega hidratado o null si el alumno no tiene entrega activa
     */
    public static function obtenerActivaPorAlumno(
        PDO $pdo,
        int $actividadId,
        string $matricula
    ): ?self {
        $sql = "
            SELECT 
                entrega_id,
                actividad_id,
                matricula,
                archivos_ruta,
                fecha_entrega,
                fecha_anulacion,
                tardio,
                activo
            FROM entregas
            WHERE actividad_id = :actividad_id
              AND matricula = :matricula
              AND activo = 1
            ORDER BY fecha_entrega DESC, entrega_id DESC
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':actividad_id' => $actividadId,
            ':matricula'    => trim($matricula),
        ]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Obtiene todas las entregas activas (`activo = 1`) de una actividad para que
     * el docente pueda revisarlas y evaluarlas.
     *
     * @param PDO $pdo Conexión activa
     * @param int $actividadId Identificador de la actividad
     * @return array<int, self> Arreglo de objetos Entrega
     */
    public static function obtenerPorActividad(PDO $pdo, int $actividadId): array
    {
        $sql = "
            SELECT 
                entrega_id,
                actividad_id,
                matricula,
                archivos_ruta,
                fecha_entrega,
                fecha_anulacion,
                tardio,
                activo
            FROM entregas
            WHERE actividad_id = :actividad_id
              AND activo = 1
            ORDER BY fecha_entrega ASC, entrega_id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':actividad_id' => $actividadId]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Busca una entrega específica por su llave primaria (`entrega_id`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $entregaId Identificador de la entrega
     * @param bool $soloActiva Si es true, solo devuelve la entrega si `activo = 1`
     * @return self|null Objeto Entrega hidratado o null si no existe
     */
    public static function obtenerPorId(PDO $pdo, int $entregaId, bool $soloActiva = true): ?self
    {
        $sql = "
            SELECT 
                entrega_id,
                actividad_id,
                matricula,
                archivos_ruta,
                fecha_entrega,
                fecha_anulacion,
                tardio,
                activo
            FROM entregas
            WHERE entrega_id = :entrega_id
        ";

        if ($soloActiva) {
            $sql .= " AND activo = 1";
        }

        $sql .= " LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':entrega_id' => $entregaId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Obtiene todas las entregas activas (`entregas.activo = 1`) de un curso que
     * AÚN NO cuentan con una calificación activa en la tabla `calificaciones` (TAREA 4).
     *
     * Reglas de Negocio:
     * - Une `temas`, `actividades`, `entregas` y `alumnos` (tabla de usuarios alumnos),
     *   y aplica LEFT JOIN con `calificaciones` filtrando `c.calificacion_id IS NULL`.
     * - No filtra por `fecha_limite` para permitir al docente calificar entregas anticipadas.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int $cursoId Identificador del curso (`id_asignacion_docente`)
     * @return array<int, array<string, mixed>> Lista de entregas pendientes de calificar
     */
    public static function obtenerEntregasPorCalificar(PDO $pdo, int $cursoId): array
    {
        if ($cursoId <= 0) {
            return [];
        }

        $sql = "
            SELECT 
                e.entrega_id,
                e.actividad_id,
                e.matricula,
                e.archivos_ruta,
                e.fecha_entrega,
                e.tardio,
                a.titulo AS actividad_titulo,
                a.ponderacion,
                a.fecha_limite,
                t.tema_id,
                t.titulo AS tema_titulo,
                al.nombre,
                al.apellido_paterno,
                al.apellido_materno,
                TRIM(CONCAT_WS(' ', al.nombre, al.apellido_paterno, al.apellido_materno)) AS nombre_alumno
            FROM entregas e
            INNER JOIN actividades a
                ON a.actividad_id = e.actividad_id
               AND a.activo = 1
            INNER JOIN temas t
                ON t.tema_id = a.tema_id
               AND t.activo = 1
            INNER JOIN alumnos al
                ON al.matricula = e.matricula
            LEFT JOIN calificaciones c
                ON c.entrega_id = e.entrega_id
               AND c.activo = 1
            WHERE t.id_asignacion_docente = :curso_id
              AND e.activo = 1
              AND c.calificacion_id IS NULL
            ORDER BY t.orden ASC, a.actividad_id ASC, e.fecha_entrega ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':curso_id' => $cursoId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Helper de conveniencia para consultar entregas evaluadas de un curso (RF7-3).
     * Delega la consulta a Calificacion::obtenerEntregasCalificadas().
     */
    public static function obtenerEntregasCalificadas(PDO $pdo, int $cursoId): array
    {
        if (!class_exists('Calificacion')) {
            require_once __DIR__ . '/Calificacion.php';
        }
        return Calificacion::obtenerEntregasCalificadas($pdo, $cursoId);
    }
}


