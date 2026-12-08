<?php
declare(strict_types=1);

class Material implements ArrayAccess
{
    public ?int $material_id = null;
    public int $tema_id = 0;
    public ?int $actividad_id = null;
    public string $nombre_archivo = '';
    public string $ruta = '';
    public string $tipo_archivo = '';
    public ?string $comentario = null;
    public string $fecha_subida = '';
    public bool $activo = true;

    /** Conserva `actividad_id` en null si viene <= 0 (cardinalidad opcional 0..1). */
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

    /** Baja lógica (activo = 0). */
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

    public function subirMaterial(PDO $pdo): bool
    {
        return $this->guardar($pdo);
    }

    public function eliminarMaterial(PDO $pdo): bool
    {
        return $this->eliminar($pdo);
    }

    public function descargarArchivo(string $prefijoBase = ''): string
    {
        $rutaLimpia = ltrim(str_replace('\\', '/', trim($this->ruta)), '/');
        if ($prefijoBase === '') {
            return $rutaLimpia;
        }

        return rtrim(str_replace('\\', '/', $prefijoBase), '/') . '/' . $rutaLimpia;
    }

    /** Materiales de tema general (actividad_id IS NULL). */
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

