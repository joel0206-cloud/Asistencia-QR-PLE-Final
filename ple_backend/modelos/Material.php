<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Material.php
 *
 * Patrón de Diseño: Active Record
 * Responsabilidad: Representar una fila de la tabla `material` en memoria y
 * encapsular sus operaciones de persistencia (INSERT, UPDATE, Soft-Delete)
 * y consulta discriminada (por Tema general o por Actividad específica) mediante PDO.
 *
 * Regla de Negocio: Prohibido usar DELETE FROM. La baja lógica se aplica
 * exclusivamente actualizando la columna `activo = 0`.
 */

declare(strict_types=1);

class Material implements ArrayAccess
{
    // =========================================================================
    // 1. Propiedades del Modelo (Mutables para Active Record)
    // =========================================================================

    public ?int $material_id = null;
    public int $tema_id = 0;
    public ?int $actividad_id = null;
    public string $nombre_archivo = '';
    public string $ruta = '';
    public string $tipo_archivo = '';
    public ?string $comentario = null;
    public string $fecha_subida = '';
    public bool $activo = true;

    /**
     * Constructor con hidratación opcional.
     * Si `actividad_id` viene vacío, nulo o menor/igual a cero, se conserva como `null`
     * respetando la cardinalidad opcional (0..1) del diagrama E-R.
     *
     * @param array<string, mixed> $datos Arreglo asociativo opcional
     */
    public function __construct(array $datos = [])
    {
        if (empty($datos)) {
            return;
        }

        $this->material_id = isset($datos['material_id']) && (int) $datos['material_id'] > 0
            ? (int) $datos['material_id']
            : null;

        $this->tema_id = (int) ($datos['tema_id'] ?? 0);

        $this->actividad_id = isset($datos['actividad_id']) && (int) $datos['actividad_id'] > 0
            ? (int) $datos['actividad_id']
            : null;

        $this->nombre_archivo = trim((string) ($datos['nombre_archivo'] ?? ''));
        $this->ruta           = trim((string) ($datos['ruta'] ?? ''));
        $this->tipo_archivo   = trim((string) ($datos['tipo_archivo'] ?? ''));
        $this->comentario     = isset($datos['comentario'])
            ? trim((string) $datos['comentario'])
            : null;
        $this->fecha_subida   = (string) ($datos['fecha_subida'] ?? '');
        $this->activo         = isset($datos['activo'])
            ? (bool) (int) $datos['activo']
            : true;
    }

    // =========================================================================
    // 2. Métodos Operativos Active Record (Persistencia y Baja Lógica)
    // =========================================================================

    /**
     * Persiste el estado actual del objeto en la tabla `material`.
     * - Si `$this->material_id` es null, ejecuta un INSERT y asigna el ID autogenerado.
     * - Si `$this->material_id` ya existe, ejecuta un UPDATE sobre esa fila.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si la operación tuvo éxito
     */
    /**
     * Crea y persiste directamente un nuevo registro de Material en la base de datos.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param array<string, mixed> $datos Datos del material
     * @return bool True si la inserción tuvo éxito
     */
    public static function crear(PDO $pdo, array $datos): bool
    {
        $material = new self($datos);
        return $material->guardar($pdo);
    }

    public function guardar(PDO $pdo): bool
    {
        $actividadIdParam = ($this->actividad_id !== null && $this->actividad_id > 0)
            ? $this->actividad_id
            : null;

        if ($this->material_id === null) {
            $fechaSubida = trim($this->fecha_subida) !== ''
                ? trim($this->fecha_subida)
                : (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

            $sql = "
                INSERT INTO material (
                    tema_id,
                    actividad_id,
                    nombre_archivo,
                    ruta,
                    tipo_archivo,
                    comentario,
                    fecha_subida,
                    activo
                ) VALUES (
                    :tema_id,
                    :actividad_id,
                    :nombre_archivo,
                    :ruta,
                    :tipo_archivo,
                    :comentario,
                    :fecha_subida,
                    :activo
                )
            ";

            $stmt = $pdo->prepare($sql);
            $exito = $stmt->execute([
                ':tema_id'        => $this->tema_id,
                ':actividad_id'   => $actividadIdParam,
                ':nombre_archivo' => trim($this->nombre_archivo),
                ':ruta'           => trim($this->ruta),
                ':tipo_archivo'   => trim($this->tipo_archivo),
                ':comentario'     => $this->comentario !== null ? trim($this->comentario) : null,
                ':fecha_subida'   => $fechaSubida,
                ':activo'         => $this->activo ? 1 : 0,
            ]);

            if ($exito) {
                $this->material_id  = (int) $pdo->lastInsertId();
                $this->actividad_id = $actividadIdParam;
                $this->fecha_subida = $fechaSubida;
            }

            return $exito;
        }

        $sql = "
            UPDATE material
               SET tema_id        = :tema_id,
                   actividad_id   = :actividad_id,
                   nombre_archivo = :nombre_archivo,
                   ruta           = :ruta,
                   tipo_archivo   = :tipo_archivo,
                   comentario     = :comentario,
                   activo         = :activo
             WHERE material_id = :material_id
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([
            ':tema_id'        => $this->tema_id,
            ':actividad_id'   => $actividadIdParam,
            ':nombre_archivo' => trim($this->nombre_archivo),
            ':ruta'           => trim($this->ruta),
            ':tipo_archivo'   => trim($this->tipo_archivo),
            ':comentario'     => $this->comentario !== null ? trim($this->comentario) : null,
            ':activo'         => $this->activo ? 1 : 0,
            ':material_id'    => $this->material_id,
        ]);

        if ($exito) {
            $this->actividad_id = $actividadIdParam;
        }

        return $exito;
    }

    /**
     * Aplica la baja lógica (Soft-Delete) sobre el material actual.
     * Actualiza `activo = 0` sin borrar el registro físico en la base de datos.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si se desactivó correctamente
     */
    public function eliminar(PDO $pdo): bool
    {
        if ($this->material_id === null || $this->material_id <= 0) {
            return false;
        }

        $sql = "
            UPDATE material
               SET activo = 0
             WHERE material_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([':id' => $this->material_id]);

        if ($exito) {
            $this->activo = false;
        }

        return $exito;
    }

    // =========================================================================
    // 3. Métodos del Diagrama de Clases UML (Dominio Operativo)
    // =========================================================================

    /**
     * Registra un material en la base de datos (`+ subirMaterial() : boolean`).
     * Delega la persistencia al método Active Record `guardar()`.
     */
    public function subirMaterial(PDO $pdo): bool
    {
        return $this->guardar($pdo);
    }

    /**
     * Desactiva lógicamente el material (`+ eliminarMaterial() : boolean`).
     * Delega el Soft-Delete al método `eliminar()`.
     */
    public function eliminarMaterial(PDO $pdo): bool
    {
        return $this->eliminar($pdo);
    }

    /**
     * Retorna la ruta normalizada del archivo lista para ser utilizada por el
     * frontend o el controlador de descarga (`+ descargarArchivo() : string`).
     *
     * @param string $prefijoBase Prefijo relativo opcional (ej. '../../') según la vista
     * @return string Ruta lista para descarga o enlace seguro
     */
    public function descargarArchivo(string $prefijoBase = ''): string
    {
        $rutaLimpia = ltrim(str_replace('\\', '/', trim($this->ruta)), '/');
        if ($prefijoBase === '') {
            return $rutaLimpia;
        }

        return rtrim(str_replace('\\', '/', $prefijoBase), '/') . '/' . $rutaLimpia;
    }

    // =========================================================================
    // 4. Métodos Estáticos de Consulta (Lectura Hidratada)
    // =========================================================================

    /**
     * Obtiene los materiales activos vinculados directamente a un tema general,
     * excluyendo aquellos que pertenecen a una actividad específica (`actividad_id IS NULL`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $temaId Identificador del tema (`tema_id`)
     * @return array<int, self> Arreglo de objetos Material
     */
    public static function obtenerPorTema(PDO $pdo, int $temaId): array
    {
        $sql = "
            SELECT 
                material_id,
                tema_id,
                actividad_id,
                nombre_archivo,
                ruta,
                tipo_archivo,
                comentario,
                fecha_subida,
                activo
            FROM material
            WHERE tema_id = :tema_id
              AND actividad_id IS NULL
              AND activo = 1
            ORDER BY fecha_subida ASC, material_id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':tema_id' => $temaId]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Obtiene los materiales activos adjuntos específicamente a una actividad
     * (`actividad_id = :actividad_id`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $actividadId Identificador de la actividad (`actividad_id`)
     * @return array<int, self> Arreglo de objetos Material
     */
    public static function obtenerPorActividad(PDO $pdo, int $actividadId): array
    {
        $sql = "
            SELECT 
                material_id,
                tema_id,
                actividad_id,
                nombre_archivo,
                ruta,
                tipo_archivo,
                comentario,
                fecha_subida,
                activo
            FROM material
            WHERE actividad_id = :actividad_id
              AND activo = 1
            ORDER BY fecha_subida ASC, material_id ASC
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
     * Busca un material específico por su llave primaria (`material_id`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $materialId Identificador del material
     * @param bool $soloActivo Si es true, solo devuelve el material si `activo = 1`
     * @return self|null Objeto Material hidratado o null si no existe
     */
    public static function obtenerPorId(PDO $pdo, int $materialId, bool $soloActivo = true): ?self
    {
        $sql = "
            SELECT 
                material_id,
                tema_id,
                actividad_id,
                nombre_archivo,
                ruta,
                tipo_archivo,
                comentario,
                fecha_subida,
                activo
            FROM material
            WHERE material_id = :material_id
        ";

        if ($soloActivo) {
            $sql .= " AND activo = 1";
        }

        $sql .= " LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':material_id' => $materialId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    // =========================================================================
    // 5. Soporte ArrayAccess para Vistas Frontend
    // =========================================================================

    public function offsetExists(mixed $offset): bool
    {
        return $this->offsetGet($offset) !== null;
    }

    public function offsetGet(mixed $offset): mixed
    {
        return match ((string) $offset) {
            'id_material', 'material_id'                => $this->material_id,
            'id_tema', 'tema_id'                        => $this->tema_id,
            'id_actividad', 'actividad_id'              => $this->actividad_id,
            'nombre_archivo', 'nombre_material', 'nombre' => $this->nombre_archivo,
            'ruta'                                      => $this->ruta,
            'tipo_archivo', 'extension'                 => $this->tipo_archivo,
            'comentario'                                => $this->comentario,
            'fecha_subida'                              => $this->fecha_subida,
            'activo'                                    => $this->activo,
            default                                     => null,
        };
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
    }

    public function offsetUnset(mixed $offset): void
    {
    }
}

if (!class_exists('Ple\\Modelos\\Material', false)) {
    class_alias(Material::class, 'Ple\\Modelos\\Material');
}

