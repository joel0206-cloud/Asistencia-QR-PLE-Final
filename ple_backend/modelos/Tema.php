<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Tema.php
 *
 * Patrón de Diseño: Active Record
 * Responsabilidad: Representar una fila de la tabla `temas` en memoria y
 * encapsular sus operaciones de persistencia (INSERT, UPDATE, Soft-Delete)
 * y consulta mediante PDO.
 *
 * Regla de Negocio: Prohibido usar DELETE FROM. La baja lógica se aplica
 * exclusivamente actualizando la columna `activo = 0`.
 */

declare(strict_types=1);

class Tema implements ArrayAccess
{
    // =========================================================================
    // 1. Propiedades del Modelo (Mutables para Active Record)
    // =========================================================================

    public ?int $tema_id = null;
    public int $id_asignacion_docente = 0;
    public string $titulo = '';
    public ?string $descripcion = null;
    public int $orden = 1;
    public string $fecha_creacion = '';
    public bool $activo = true;

    /**
     * Constructor con hidratación opcional.
     * Permite tanto instanciar un tema vacío (`new Tema()`) para poblarlo
     * manualmente, como hidratarlo desde una fila de PDO (`new Tema($fila)`).
     *
     * @param array<string, mixed> $datos Arreglo asociativo opcional
     */
    public function __construct(array $datos = [])
    {
        if (empty($datos)) {
            return;
        }

        $this->tema_id = isset($datos['tema_id']) && (int) $datos['tema_id'] > 0
            ? (int) $datos['tema_id']
            : null;

        $this->id_asignacion_docente = (int) ($datos['id_asignacion_docente'] ?? 0);
        $this->titulo                = trim((string) ($datos['titulo'] ?? ''));
        $this->descripcion           = isset($datos['descripcion'])
            ? trim((string) $datos['descripcion'])
            : null;
        $this->orden                 = (int) ($datos['orden'] ?? 1);
        $this->fecha_creacion        = (string) ($datos['fecha_creacion'] ?? '');
        $this->activo                = isset($datos['activo'])
            ? (bool) (int) $datos['activo']
            : true;
    }

    // =========================================================================
    // 2. Métodos Operativos Active Record (Persistencia y Baja Lógica)
    // =========================================================================

    /**
     * Persiste el estado actual del objeto en la tabla `temas`.
     * - Si `$this->tema_id` es null, ejecuta un INSERT y asigna el ID autogenerado.
     * - Si `$this->tema_id` ya existe, ejecuta un UPDATE sobre esa fila.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si la operación tuvo éxito
     */
    public function guardar(PDO $pdo): bool
    {
        if ($this->tema_id === null) {
            $sql = "
                INSERT INTO temas (
                    id_asignacion_docente,
                    titulo,
                    descripcion,
                    orden,
                    activo
                ) VALUES (
                    :id_asignacion_docente,
                    :titulo,
                    :descripcion,
                    :orden,
                    :activo
                )
            ";

            $stmt = $pdo->prepare($sql);
            $exito = $stmt->execute([
                ':id_asignacion_docente' => $this->id_asignacion_docente,
                ':titulo'                => trim($this->titulo),
                ':descripcion'           => $this->descripcion !== null ? trim($this->descripcion) : null,
                ':orden'                 => $this->orden,
                ':activo'                => $this->activo ? 1 : 0,
            ]);

            if ($exito) {
                $this->tema_id = (int) $pdo->lastInsertId();
            }

            return $exito;
        }

        $sql = "
            UPDATE temas
               SET id_asignacion_docente = :id_asignacion_docente,
                   titulo                = :titulo,
                   descripcion           = :descripcion,
                   orden                 = :orden,
                   activo                = :activo
             WHERE tema_id = :tema_id
        ";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':id_asignacion_docente' => $this->id_asignacion_docente,
            ':titulo'                => trim($this->titulo),
            ':descripcion'           => $this->descripcion !== null ? trim($this->descripcion) : null,
            ':orden'                 => $this->orden,
            ':activo'                => $this->activo ? 1 : 0,
            ':tema_id'               => $this->tema_id,
        ]);
    }

    /**
     * Aplica la baja lógica (Soft-Delete) sobre el tema actual.
     * Actualiza `activo = 0` sin destruir el registro físico en la base de datos.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si se desactivó correctamente
     */
    public function eliminar(PDO $pdo): bool
    {
        if ($this->tema_id === null || $this->tema_id <= 0) {
            return false;
        }

        $sql = "
            UPDATE temas
               SET activo = 0
             WHERE tema_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([':id' => $this->tema_id]);

        if ($exito) {
            $this->activo = false;
        }

        return $exito;
    }

    /**
     * Ejecuta la baja lógica (Soft-Delete) de un tema por su ID (RF4-3 / RF4-8).
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int $temaId Identificador del tema (`tema_id`)
     * @return bool True si se desactivó correctamente
     */
    public static function desactivarTema(PDO $pdo, int $temaId): bool
    {
        if ($temaId <= 0) {
            return false;
        }

        $sql = "
            UPDATE temas
               SET activo = 0
             WHERE tema_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([':id' => $temaId]);
    }

    /**
     * Reactiva un tema previamente desactivado (`activo = 1`).
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int $temaId Identificador del tema (`tema_id`)
     * @return bool True si se reactivó correctamente
     */
    public static function reactivarTema(PDO $pdo, int $temaId): bool
    {
        if ($temaId <= 0) {
            return false;
        }

        $sql = "
            UPDATE temas
               SET activo = 1
             WHERE tema_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([':id' => $temaId]);
    }

    // =========================================================================
    // 3. Métodos del Diagrama de Clases UML (Dominio Operativo)
    // =========================================================================

    /**
     * Método definido en el Diagrama de Clases UML (`+ crearTema() : void`).
     * Delega la inserción al método Active Record `guardar()`.
     */
    public function crearTema(PDO $pdo): void
    {
        $this->guardar($pdo);
    }

    /**
     * Método estático de conveniencia para crear e insertar un tema directamente.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int $idCurso ID del curso (`id_asignacion_docente`)
     * @param string $titulo Título del tema
     * @param string|null $descripcion Descripción opcional del tema
     * @param int $orden Orden numérico de aparición
     * @return bool True si se insertó correctamente
     */
    public static function crear(
        PDO $pdo,
        int $idCurso,
        string $titulo,
        ?string $descripcion = null,
        int $orden = 1
    ): bool {
        $nuevoTema = new self([
            'id_asignacion_docente' => $idCurso,
            'titulo'                => $titulo,
            'descripcion'           => $descripcion,
            'orden'                 => $orden > 0 ? $orden : 1,
        ]);

        return $nuevoTema->guardar($pdo);
    }

    // =========================================================================
    // 3.1 Soporte ArrayAccess para Vistas Frontend ($tema['titulo'])
    // =========================================================================

    public function offsetExists(mixed $offset): bool
    {
        return $this->offsetGet($offset) !== null;
    }

    public function offsetGet(mixed $offset): mixed
    {
        return match ((string) $offset) {
            'id_tema', 'tema_id'                => $this->tema_id,
            'id_curso', 'id_asignacion_docente' => $this->id_asignacion_docente,
            'titulo'                            => $this->titulo,
            'descripcion'                       => $this->descripcion,
            'orden'                             => $this->orden,
            'fecha_creacion'                    => $this->fecha_creacion,
            'activo'                            => $this->activo,
            default                             => null,
        };
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === 'titulo') {
            $this->titulo = (string) $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
    }

    /**
     * Clona todos los temas activos de un curso origen hacia un curso destino,
     * respetando su título, descripción y orden (`+ clonarTemario() : boolean`).
     * Utiliza una transacción PDO para garantizar atomicidad.
     *
     * @param PDO $pdo Conexión activa
     * @param int $idCursoOrigen ID de asignación docente del curso fuente
     * @param int $idCursoDestino ID de asignación docente del curso receptor
     * @return bool True si la clonación se completó exitosamente
     */
    public static function clonarTemario(
        PDO $pdo,
        int $idCursoOrigen,
        int $idCursoDestino
    ): bool {
        if ($idCursoOrigen <= 0 || $idCursoDestino <= 0 || $idCursoOrigen === $idCursoDestino) {
            return false;
        }

        $temasOrigen = self::obtenerPorCurso($pdo, $idCursoOrigen);
        if (empty($temasOrigen)) {
            return false;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            foreach ($temasOrigen as $temaBase) {
                $nuevoTema = new self([
                    'id_asignacion_docente' => $idCursoDestino,
                    'titulo'                => $temaBase->titulo,
                    'descripcion'           => $temaBase->descripcion,
                    'orden'                 => $temaBase->orden,
                    'activo'                => 1,
                ]);
                $nuevoTema->guardar($pdo);
            }

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PLE Tema::clonarTemario] Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Clona una selección específica de temas (y sus actividades activas) hacia el curso destino (RF4-8).
     *
     * @param PDO $pdo Conexión activa
     * @param array<int, int|string> $idsTemasOrigen Arreglo de IDs de temas seleccionados
     * @param int $idCursoDestino ID del curso receptor (`id_asignacion_docente`)
     * @return bool True si se clonaron correctamente
     */
    public static function clonarSeleccion(
        PDO $pdo,
        array $idsTemasOrigen,
        int $idCursoDestino
    ): bool {
        if ($idCursoDestino <= 0 || empty($idsTemasOrigen)) {
            return false;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            $stmtExistentes = $pdo->prepare(
                'SELECT LOWER(TRIM(titulo)) FROM temas WHERE id_asignacion_docente = :curso_actual AND activo = 1'
            );
            $stmtExistentes->execute([':curso_actual' => $idCursoDestino]);
            $titulosExistentes = array_map(
                static fn(mixed $t): string => mb_strtolower(trim((string) $t), 'UTF-8'),
                $stmtExistentes->fetchAll(PDO::FETCH_COLUMN)
            );

            foreach ($idsTemasOrigen as $idRaw) {
                $idTemaOrigen = (int) $idRaw;
                if ($idTemaOrigen <= 0) {
                    continue;
                }

                $temaBase = self::obtenerPorId($pdo, $idTemaOrigen);
                if ($temaBase === null || $temaBase->id_asignacion_docente === $idCursoDestino) {
                    continue;
                }

                $tituloNorm = mb_strtolower(trim($temaBase->titulo), 'UTF-8');
                if (in_array($tituloNorm, $titulosExistentes, true)) {
                    continue;
                }
                $titulosExistentes[] = $tituloNorm;

                $nuevoTema = new self([
                    'id_asignacion_docente' => $idCursoDestino,
                    'titulo'                => $temaBase->titulo,
                    'descripcion'           => $temaBase->descripcion,
                    'orden'                 => $temaBase->orden,
                    'activo'                => 1,
                ]);

                if ($nuevoTema->guardar($pdo) && $nuevoTema->tema_id !== null && class_exists('Actividad')) {
                    $actividadesOrigen = Actividad::obtenerPorTema($pdo, $idTemaOrigen);
                    foreach ($actividadesOrigen as $actBase) {
                        $nuevaActividad = new Actividad([
                            'tema_id'      => $nuevoTema->tema_id,
                            'titulo'       => $actBase->titulo,
                            'descripcion'  => $actBase->descripcion,
                            'tipo'         => $actBase->tipo !== '' ? $actBase->tipo : 'Tarea',
                            'ponderacion'  => $actBase->ponderacion,
                            'fecha_limite' => $actBase->fecha_limite,
                            'activo'       => 1,
                        ]);
                        $nuevaActividad->guardar($pdo);
                    }
                }
            }

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PLE Tema::clonarSeleccion] Error: ' . $e->getMessage());
            return false;
        }
    }

    // =========================================================================
    // 4. Métodos Estáticos de Consulta (Lectura Hidratada)
    // =========================================================================

    /**
     * Obtiene todos los temas activos pertenecientes a un curso específico,
     * ordenados ascendentemente por la columna `orden`.
     *
     * @param PDO $pdo Conexión activa
     * @param int $idAsignacionDocente Identificador del curso (`id_asignacion_docente`)
     * @return array<int, self> Arreglo de objetos Tema
     */
    public static function obtenerPorCurso(PDO $pdo, int $idAsignacionDocente): array
    {
        $sql = "
            SELECT 
                tema_id,
                id_asignacion_docente,
                titulo,
                descripcion,
                orden,
                fecha_creacion,
                activo
            FROM temas
            WHERE id_asignacion_docente = :id_asignacion_docente
              AND activo = 1
            ORDER BY orden ASC, tema_id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id_asignacion_docente' => $idAsignacionDocente]);
        $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn(array $fila): self => new self($fila),
            $filas
        );
    }

    /**
     * Busca un tema específico por su llave primaria (`tema_id`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $temaId Identificador del tema
     * @param bool $soloActivo Si es true, solo devuelve el tema si `activo = 1`
     * @return self|null Objeto Tema hidratado o null si no existe
     */
    public static function obtenerPorId(PDO $pdo, int $temaId, bool $soloActivo = true): ?self
    {
        $sql = "
            SELECT 
                tema_id,
                id_asignacion_docente,
                titulo,
                descripcion,
                orden,
                fecha_creacion,
                activo
            FROM temas
            WHERE tema_id = :tema_id
        ";

        if ($soloActivo) {
            $sql .= " AND activo = 1";
        }

        $sql .= " LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':tema_id' => $temaId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Obtiene los temas activos de cursos previos del mismo docente y mismo nivel
     * que sean candidatos a clonarse hacia el curso actual (RF4-4).
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param string|int $docenteId Identificador del docente (`numero_docente`)
     * @param string $nivel Nombre del nivel (ej. 'A1-1' o 'Nivel A1-1')
     * @param int $cursoActualId ID del curso actual (`id_asignacion_docente`) a excluir
     * @return array<int, array<string, mixed>> Arreglo de temas clonables con metadatos
     */
    public static function obtenerTemariosClonables(
        PDO $pdo,
        string|int $docenteId,
        string $nivel,
        int $cursoActualId
    ): array {
        $nivelLimpio = trim((string) preg_replace('/^Nivel\s+/i', '', trim($nivel)));

        $sql = "
            SELECT 
                t.tema_id,
                t.id_asignacion_docente AS curso_id,
                t.titulo,
                t.descripcion,
                t.orden,
                g.nombre_grupo,
                n.nombre_level AS nivel,
                p.nombre AS nombre_periodo,
                (
                    SELECT COUNT(*)
                    FROM actividades a
                    WHERE a.tema_id = t.tema_id
                      AND a.activo = 1
                ) AS total_actividades
            FROM temas t
            INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = t.id_asignacion_docente
            INNER JOIN grupos g ON g.id_grupo = ad.id_grupo
            INNER JOIN niveles n ON n.id_nivel = g.id_nivel
            INNER JOIN periodos_escolares p ON p.id_periodo = ad.id_periodo
            WHERE ad.numero_docente = :docenteId
              AND (n.nombre_level = :nivelLimpio OR n.nombre_level = :nivelOriginal)
              AND ad.id_asignacion_docente != :cursoActualId
              AND t.activo = 1
            ORDER BY p.fecha_inicio DESC, t.orden ASC, t.tema_id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':docenteId'     => (string) $docenteId,
            ':nivelLimpio'   => $nivelLimpio,
            ':nivelOriginal' => trim($nivel),
            ':cursoActualId' => $cursoActualId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!class_exists('Ple\\Modelos\\Tema', false)) {
    class_alias(Tema::class, 'Ple\\Modelos\\Tema');
}

