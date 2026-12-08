<?php
declare(strict_types=1);

class Tema implements ArrayAccess
{
    public ?int $tema_id = null;
    public int $id_asignacion_docente = 0;
    public string $titulo = '';
    public ?string $descripcion = null;
    public int $orden = 1;
    public string $fecha_creacion = '';
    public bool $activo = true;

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

    public function eliminar(PDO $pdo): bool
    {
        if ($this->tema_id === null || $this->tema_id <= 0) {
            return false;
        }

        $exito = self::desactivarTema($pdo, $this->tema_id);
        if ($exito) {
            $this->activo = false;
        }

        return $exito;
    }

    /** Baja lógica en cascada de tema, actividades y materiales (conserva entregas y notas). */
    public static function desactivarTema(PDO $pdo, int $temaId): bool
    {
        if ($temaId <= 0) {
            return false;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            $stmtTema = $pdo->prepare('UPDATE temas SET activo = 0 WHERE tema_id = :id');
            $stmtTema->execute([':id' => $temaId]);

            $stmtAct = $pdo->prepare('UPDATE actividades SET activo = 0 WHERE tema_id = :id');
            $stmtAct->execute([':id' => $temaId]);

            $stmtMat = $pdo->prepare('UPDATE material SET activo = 0 WHERE tema_id = :id');
            $stmtMat->execute([':id' => $temaId]);

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PLE Tema::desactivarTema] Error transaccional: ' . $e->getMessage());
            return false;
        }
    }

    /** Reactiva tema, actividades (hasta 100%), materiales y entregas/calificaciones vigentes. */
    public static function reactivarTema(PDO $pdo, int $temaId): bool
    {
        if ($temaId <= 0) {
            return false;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            $temaObjetivo = self::obtenerPorId($pdo, $temaId, false);
            if ($temaObjetivo === null) {
                if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                return false;
            }

            $idTemaRestaurar = $temaId;

            $stmtCountPropias = $pdo->prepare('SELECT COUNT(*) FROM actividades WHERE tema_id = :id');
            $stmtCountPropias->execute([':id' => $temaId]);
            $totalActPropias = (int) $stmtCountPropias->fetchColumn();

            // Si este registro está vacío pero hay un hermano homónimo con actividades, restaurar el que conserva historial
            if ($totalActPropias === 0) {
                $stmtHermanoConDatos = $pdo->prepare(
                    'SELECT t.tema_id
                       FROM temas t
                      WHERE t.id_asignacion_docente = :curso_id
                        AND t.tema_id != :tema_id
                        AND LOWER(TRIM(t.titulo)) = LOWER(TRIM(:titulo))
                        AND EXISTS (SELECT 1 FROM actividades a WHERE a.tema_id = t.tema_id)
                      ORDER BY t.activo DESC, t.tema_id ASC
                      LIMIT 1'
                );
                $stmtHermanoConDatos->execute([
                    ':curso_id' => $temaObjetivo->id_asignacion_docente,
                    ':tema_id'  => $temaId,
                    ':titulo'   => $temaObjetivo->titulo,
                ]);
                $idHermano = (int) $stmtHermanoConDatos->fetchColumn();

                if ($idHermano > 0) {
                    $stmtDesactivarVacio = $pdo->prepare('UPDATE temas SET activo = 0 WHERE tema_id = :id_vacio');
                    $stmtDesactivarVacio->execute([':id_vacio' => $temaId]);
                    $idTemaRestaurar = $idHermano;
                }
            } else {
                $stmtDesactivarDuplicadosVacios = $pdo->prepare(
                    'UPDATE temas t
                        SET t.activo = 0
                      WHERE t.id_asignacion_docente = :curso_id
                        AND t.tema_id != :tema_id
                        AND LOWER(TRIM(t.titulo)) = LOWER(TRIM(:titulo))
                        AND NOT EXISTS (SELECT 1 FROM actividades a WHERE a.tema_id = t.tema_id)'
                );
                $stmtDesactivarDuplicadosVacios->execute([
                    ':curso_id' => $temaObjetivo->id_asignacion_docente,
                    ':tema_id'  => $idTemaRestaurar,
                    ':titulo'   => $temaObjetivo->titulo,
                ]);
            }

            $stmtTema = $pdo->prepare('UPDATE temas SET activo = 1 WHERE tema_id = :id');
            $stmtTema->execute([':id' => $idTemaRestaurar]);

            $stmtActividades = $pdo->prepare(
                'SELECT a.actividad_id,
                        a.ponderacion,
                        a.activo,
                        (SELECT COUNT(*) FROM entregas e WHERE e.actividad_id = a.actividad_id AND e.fecha_anulacion IS NULL) AS total_entregas
                   FROM actividades a
                  WHERE a.tema_id = :id
                  ORDER BY a.activo DESC, total_entregas DESC, a.fecha_publicacion ASC, a.actividad_id ASC
                  FOR UPDATE'
            );
            $stmtActividades->execute([':id' => $idTemaRestaurar]);
            $listaActividades = $stmtActividades->fetchAll(PDO::FETCH_ASSOC);

            $sumaTotalCandidatas = 0.0;
            foreach ($listaActividades as $actRow) {
                $sumaTotalCandidatas += (float) ($actRow['ponderacion'] ?? 0);
            }

            if ($sumaTotalCandidatas <= 100.001) {
                $stmtReactivarAct = $pdo->prepare('UPDATE actividades SET activo = 1 WHERE tema_id = :id');
                $stmtReactivarAct->execute([':id' => $idTemaRestaurar]);
            } else {
                $acumulado     = 0.0;
                $stmtUpdateAct = $pdo->prepare('UPDATE actividades SET activo = :activo WHERE actividad_id = :id_act');
                foreach ($listaActividades as $actRow) {
                    $idActRow = (int) $actRow['actividad_id'];
                    $pondRow  = (float) ($actRow['ponderacion'] ?? 0);
                    if (($acumulado + $pondRow) <= 100.001) {
                        $stmtUpdateAct->execute([':activo' => 1, ':id_act' => $idActRow]);
                        $acumulado += $pondRow;
                    } else {
                        $stmtUpdateAct->execute([':activo' => 0, ':id_act' => $idActRow]);
                    }
                }
            }

            $stmtMat = $pdo->prepare(
                'UPDATE material m
                 LEFT JOIN actividades a ON a.actividad_id = m.actividad_id
                    SET m.activo = 1
                  WHERE m.tema_id = :id
                    AND (m.actividad_id IS NULL OR a.activo = 1)'
            );
            $stmtMat->execute([':id' => $idTemaRestaurar]);

            $stmtEntregas = $pdo->prepare(
                'UPDATE entregas e
                 INNER JOIN actividades a ON a.actividad_id = e.actividad_id
                    SET e.activo = 1
                  WHERE a.tema_id = :id
                    AND a.activo = 1
                    AND e.fecha_anulacion IS NULL'
            );
            $stmtEntregas->execute([':id' => $idTemaRestaurar]);

            $stmtCalificaciones = $pdo->prepare(
                'UPDATE calificaciones c
                 INNER JOIN entregas e ON e.entrega_id = c.entrega_id
                 INNER JOIN actividades a ON a.actividad_id = e.actividad_id
                    SET c.activo = 1
                  WHERE a.tema_id = :id
                    AND a.activo = 1
                    AND e.activo = 1'
            );
            $stmtCalificaciones->execute([':id' => $idTemaRestaurar]);

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            return true;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PLE Tema::reactivarTema] Error transaccional: ' . $e->getMessage());
            return false;
        }
    }

    public function crearTema(PDO $pdo): void
    {
        $this->guardar($pdo);
    }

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

            $stmtInactivoLocal = $pdo->prepare(
                'SELECT tema_id
                   FROM temas
                  WHERE id_asignacion_docente = :curso_actual
                    AND activo = 0
                    AND LOWER(TRIM(titulo)) = :titulo_norm
                  ORDER BY tema_id ASC
                  LIMIT 1'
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

                // Reactivar tema inactivo homónimo en destino en lugar de crear un duplicado vacío
                $stmtInactivoLocal->execute([
                    ':curso_actual' => $idCursoDestino,
                    ':titulo_norm'  => $tituloNorm,
                ]);
                $idTemaInactivoLocal = (int) $stmtInactivoLocal->fetchColumn();
                if ($idTemaInactivoLocal > 0) {
                    self::reactivarTema($pdo, $idTemaInactivoLocal);
                    continue;
                }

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
     * Temas activos de cursos previos del mismo docente y nivel candidatos a clonación.
     *
     * @return array<int, array<string, mixed>>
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

