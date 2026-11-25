<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Actividad.php
 *
 * Patrón de Diseño: Active Record
 * Responsabilidad: Representar una fila de la tabla `actividades` en memoria y
 * encapsular sus operaciones de persistencia (INSERT, UPDATE, prórrogas, Soft-Delete)
 * y consulta mediante PDO.
 *
 * Regla de Negocio: Prohibido usar DELETE FROM. La baja lógica se aplica
 * exclusivamente actualizando la columna `activo = 0`.
 */

declare(strict_types=1);

class Actividad implements ArrayAccess
{
    // =========================================================================
    // 1. Propiedades del Modelo (Mutables para Active Record)
    // =========================================================================

    public ?int $actividad_id = null;
    public int $tema_id = 0;
    public string $titulo = '';
    public ?string $descripcion = null;
    public string $tipo = '';
    public float $ponderacion = 0.0;
    public string $fecha_publicacion = '';
    public string $fecha_limite = '';
    public bool $permite_entrega_tardia = false;
    public bool $activo = true;

    private static bool $esquemaVerificado = false;

    /**
     * Garantiza de forma idempotente que la columna `permite_entrega_tardia` y la tabla
     * `extensiones_tarea` existan en la base de datos activa.
     */
    public static function asegurarEsquemaExtensiones(PDO $pdo): void
    {
        if (self::$esquemaVerificado) {
            return;
        }
        self::$esquemaVerificado = true;

        try {
            $stmtCol = $pdo->query("SHOW COLUMNS FROM `actividades` LIKE 'permite_entrega_tardia'");
            if ($stmtCol && $stmtCol->fetch() === false) {
                $pdo->exec(
                    "ALTER TABLE `actividades` ADD COLUMN `permite_entrega_tardia` TINYINT(1) NOT NULL DEFAULT 0 AFTER `fecha_limite`"
                );
            }

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `extensiones_tarea` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_tarea` INT UNSIGNED NOT NULL,
                    `matricula_alumno` VARCHAR(30) COLLATE utf8mb4_unicode_ci NOT NULL,
                    `nueva_fecha_limite` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uq_extension_tarea_alumno` (`id_tarea`, `matricula_alumno`),
                    KEY `idx_extension_matricula` (`matricula_alumno`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } catch (Throwable $e) {
            error_log('[PLE Actividad::asegurarEsquemaExtensiones] ' . $e->getMessage());
        }
    }

    /**
     * Constructor con hidratación opcional.
     * Permite instanciar una actividad vacía (`new Actividad()`) o hidratarla
     * desde un arreglo asociativo proveniente de PDO (`new Actividad($fila)`).
     *
     * @param array<string, mixed> $datos Arreglo asociativo opcional
     */
    public function __construct(array $datos = [])
    {
        if (empty($datos)) {
            return;
        }

        $this->actividad_id = isset($datos['actividad_id']) && (int) $datos['actividad_id'] > 0
            ? (int) $datos['actividad_id']
            : null;

        $this->tema_id                = (int) ($datos['tema_id'] ?? 0);
        $this->titulo                 = trim((string) ($datos['titulo'] ?? ''));
        $this->descripcion            = isset($datos['descripcion'])
            ? trim((string) $datos['descripcion'])
            : null;
        $this->tipo                   = trim((string) ($datos['tipo'] ?? ''));
        $this->ponderacion            = (float) ($datos['ponderacion'] ?? 0.0);
        $this->fecha_publicacion      = (string) ($datos['fecha_publicacion'] ?? '');
        $this->fecha_limite           = (string) ($datos['fecha_limite'] ?? '');
        $this->permite_entrega_tardia = !empty($datos['permite_entrega_tardia']);
        $this->activo                 = isset($datos['activo'])
            ? (bool) (int) $datos['activo']
            : true;
    }

    // =========================================================================
    // 2. Métodos Operativos Active Record (Persistencia y Baja Lógica)
    // =========================================================================

    /**
     * Persiste el estado actual del objeto en la tabla `actividades`.
     * - Si `$this->actividad_id` es null, ejecuta un INSERT y asigna el ID autogenerado.
     * - Si `$this->actividad_id` ya existe, ejecuta un UPDATE sobre esa fila.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si la operación tuvo éxito
     */
    public function guardar(PDO $pdo): bool
    {
        self::asegurarEsquemaExtensiones($pdo);

        if ($this->actividad_id === null) {
            $fechaPublicacion = trim($this->fecha_publicacion) !== ''
                ? trim($this->fecha_publicacion)
                : (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d H:i:s');

            $sql = "
                INSERT INTO actividades (
                    tema_id,
                    titulo,
                    descripcion,
                    tipo,
                    ponderacion,
                    fecha_publicacion,
                    fecha_limite,
                    permite_entrega_tardia,
                    activo
                ) VALUES (
                    :tema_id,
                    :titulo,
                    :descripcion,
                    :tipo,
                    :ponderacion,
                    :fecha_publicacion,
                    :fecha_limite,
                    :permite_entrega_tardia,
                    :activo
                )
            ";

            $stmt = $pdo->prepare($sql);
            $exito = $stmt->execute([
                ':tema_id'                => $this->tema_id,
                ':titulo'                 => trim($this->titulo),
                ':descripcion'            => $this->descripcion !== null ? trim($this->descripcion) : null,
                ':tipo'                   => trim($this->tipo),
                ':ponderacion'            => $this->ponderacion,
                ':fecha_publicacion'      => $fechaPublicacion,
                ':fecha_limite'           => trim($this->fecha_limite),
                ':permite_entrega_tardia' => $this->permite_entrega_tardia ? 1 : 0,
                ':activo'                 => $this->activo ? 1 : 0,
            ]);

            if ($exito) {
                $this->actividad_id      = (int) $pdo->lastInsertId();
                $this->fecha_publicacion = $fechaPublicacion;
            }

            return $exito;
        }

        $sql = "
            UPDATE actividades
               SET tema_id                = :tema_id,
                   titulo                 = :titulo,
                   descripcion            = :descripcion,
                   tipo                   = :tipo,
                   ponderacion            = :ponderacion,
                   fecha_limite           = :fecha_limite,
                   permite_entrega_tardia = :permite_entrega_tardia,
                   activo                 = :activo
             WHERE actividad_id = :actividad_id
        ";

        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':tema_id'                => $this->tema_id,
            ':titulo'                 => trim($this->titulo),
            ':descripcion'            => $this->descripcion !== null ? trim($this->descripcion) : null,
            ':tipo'                   => trim($this->tipo),
            ':ponderacion'            => $this->ponderacion,
            ':fecha_limite'           => trim($this->fecha_limite),
            ':permite_entrega_tardia' => $this->permite_entrega_tardia ? 1 : 0,
            ':activo'                 => $this->activo ? 1 : 0,
            ':actividad_id'           => $this->actividad_id,
        ]);
    }

    /**
     * Aplica la baja lógica (Soft-Delete) sobre la actividad actual.
     * Actualiza `activo = 0` en la actividad y sus materiales sin eliminar
     * el registro físico ni alterar entregas, prórrogas o calificaciones.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @return bool True si se desactivó correctamente
     */
    public function eliminar(PDO $pdo): bool
    {
        if ($this->actividad_id === null || $this->actividad_id <= 0) {
            return false;
        }

        return $this->desactivarActividad($pdo, $this->actividad_id);
    }

    // =========================================================================
    // 3. Métodos del Diagrama de Clases UML (Dominio Operativo)
    // =========================================================================

    /**
     * Publica una actividad en el tema (`+ publicarActividad() : void`).
     * Delega la inserción al método Active Record `guardar()`.
     */
    public function publicarActividad(PDO $pdo): void
    {
        $this->guardar($pdo);
    }

    /**
     * Edita los datos de una actividad existente (`+ editarActividad() : boolean`).
     * Delega la actualización al método Active Record `guardar()`.
     */
    public function editarActividad(PDO $pdo): bool
    {
        return $this->guardar($pdo);
    }

    /**
     * Desactiva lógicamente la actividad (`+ desactivarActividad() : boolean`) (RF4-3 / RF4-8).
     * Dentro de una transacción PDO desactiva la actividad y sus materiales adjuntos,
     * conservando intactos todos los registros de entregas, prórrogas y calificaciones.
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int|null $actividadId ID opcional de la actividad a desactivar
     * @return bool True si se desactivó correctamente
     */
    public function desactivarActividad(PDO $pdo, ?int $actividadId = null): bool
    {
        $idObjetivo = $actividadId ?? $this->actividad_id ?? 0;
        if ($idObjetivo <= 0) {
            return false;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            $stmtAct = $pdo->prepare('UPDATE actividades SET activo = 0 WHERE actividad_id = :id');
            $exito   = $stmtAct->execute([':id' => $idObjetivo]);

            $stmtMat = $pdo->prepare('UPDATE material SET activo = 0 WHERE actividad_id = :id');
            $stmtMat->execute([':id' => $idObjetivo]);

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            if ($exito && $this->actividad_id === $idObjetivo) {
                $this->activo = false;
            }

            return $exito;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PLE Actividad::desactivarActividad] Error transaccional: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Método estático de conveniencia para desactivar lógicamente una actividad por su ID.
     */
    public static function desactivarPorId(PDO $pdo, int $actividadId): bool
    {
        return (new self())->desactivarActividad($pdo, $actividadId);
    }

    /**
     * Reactiva en cascada una actividad previamente desactivada (`activo = 1`) dentro de
     * una transacción PDO, restaurando sus materiales didácticos y garantizando que sus
     * entregas vigentes (no anuladas) y calificaciones permanezcan activas.
     */
    public static function reactivarPorId(PDO $pdo, int $actividadId): bool
    {
        if ($actividadId <= 0) {
            return false;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            $stmtAct = $pdo->prepare('UPDATE actividades SET activo = 1 WHERE actividad_id = :id');
            $exito   = $stmtAct->execute([':id' => $actividadId]);

            $stmtMat = $pdo->prepare('UPDATE material SET activo = 1 WHERE actividad_id = :id');
            $stmtMat->execute([':id' => $actividadId]);

            $stmtEnt = $pdo->prepare(
                'UPDATE entregas
                    SET activo = 1
                  WHERE actividad_id = :id
                    AND fecha_anulacion IS NULL'
            );
            $stmtEnt->execute([':id' => $actividadId]);

            $stmtCal = $pdo->prepare(
                'UPDATE calificaciones c
                 INNER JOIN entregas e ON e.entrega_id = c.entrega_id
                    SET c.activo = 1
                  WHERE e.actividad_id = :id
                    AND e.activo = 1'
            );
            $stmtCal->execute([':id' => $actividadId]);

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            return $exito;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[PLE Actividad::reactivarPorId] Error transaccional: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualiza exclusivamente la `fecha_limite` de una actividad existente en la
     * base de datos y sincroniza la propiedad en memoria (`+ habilitarProrroga() : boolean`).
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param string $nuevaFechaLimite Nueva fecha y hora límite en formato 'Y-m-d H:i:s'
     * @return bool True si se actualizó la prórroga correctamente
     */
    public function habilitarProrroga(PDO $pdo, string $nuevaFechaLimite): bool
    {
        $fechaLimpia = trim($nuevaFechaLimite);
        if ($this->actividad_id === null || $this->actividad_id <= 0 || $fechaLimpia === '') {
            return false;
        }

        $sql = "
            UPDATE actividades
               SET fecha_limite = :fecha_limite
             WHERE actividad_id = :id
        ";

        $stmt = $pdo->prepare($sql);
        $exito = $stmt->execute([
            ':fecha_limite' => $fechaLimpia,
            ':id'           => $this->actividad_id,
        ]);

        if ($exito) {
            $this->fecha_limite = $fechaLimpia;
        }

        return $exito;
    }

    /**
     * Otorga o actualiza una prórroga de fecha límite por lote a uno o varios alumnos
     * dentro de una transacción PDO (`extensiones_tarea`).
     *
     * @param PDO             $pdo              Conexión activa a la base de datos
     * @param int             $actividadId      Identificador de la actividad (`id_tarea` / `actividad_id`)
     * @param array<int,mixed> $matriculas      Lista de matrículas de alumnos seleccionados
     * @param string          $nuevaFechaLimite Nueva fecha y hora límite ('Y-m-d H:i' o 'Y-m-d H:i:s')
     * @return int Cantidad de alumnos a los que se les aplicó la prórroga
     */
    public static function otorgarProrrogaPorLote(
        PDO $pdo,
        int $actividadId,
        array $matriculas,
        string $nuevaFechaLimite
    ): int {
        self::asegurarEsquemaExtensiones($pdo);

        $fechaRaw = trim(str_replace('T', ' ', $nuevaFechaLimite));
        if ($actividadId <= 0 || $fechaRaw === '' || empty($matriculas)) {
            return 0;
        }

        $fechaFormateada = strlen($fechaRaw) === 16 ? ($fechaRaw . ':00') : $fechaRaw;

        // Validar que la fecha sea interpretable por DateTime
        $dtValida = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fechaFormateada);
        if ($dtValida === false) {
            try {
                $dtValida = new DateTimeImmutable($fechaFormateada);
                $fechaFormateada = $dtValida->format('Y-m-d H:i:s');
            } catch (Throwable) {
                return 0;
            }
        }

        $matriculasLimpias = [];
        foreach ($matriculas as $mat) {
            $limpia = trim((string) $mat);
            if ($limpia !== '' && preg_match('/^[a-zA-Z0-9_-]{1,30}$/', $limpia) === 1) {
                $matriculasLimpias[$limpia] = $limpia;
            }
        }

        if (empty($matriculasLimpias)) {
            return 0;
        }

        $iniciarTransaccionPropia = !$pdo->inTransaction();
        if ($iniciarTransaccionPropia) {
            $pdo->beginTransaction();
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO extensiones_tarea (id_tarea, matricula_alumno, nueva_fecha_limite)
                 VALUES (:id_tarea, :matricula_alumno, :nueva_fecha_limite)
                 ON DUPLICATE KEY UPDATE nueva_fecha_limite = VALUES(nueva_fecha_limite)'
            );

            $totalProcesados = 0;
            foreach ($matriculasLimpias as $matricula) {
                $stmt->execute([
                    ':id_tarea'           => $actividadId,
                    ':matricula_alumno'   => $matricula,
                    ':nueva_fecha_limite' => $fechaFormateada,
                ]);
                $totalProcesados++;
            }

            if ($iniciarTransaccionPropia) {
                $pdo->commit();
            }

            return $totalProcesados;
        } catch (Throwable $e) {
            if ($iniciarTransaccionPropia && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // 4. Métodos Estáticos de Consulta (Lectura Hidratada)
    // =========================================================================

    /**
     * Obtiene todas las actividades activas asociadas a un tema específico,
     * ordenadas por `fecha_publicacion` de forma ascendente.
     *
     * @param PDO $pdo Conexión activa
     * @param int $temaId Identificador del tema (`tema_id`)
     * @return array<int, self> Arreglo de objetos Actividad
     */
    public static function obtenerPorTema(PDO $pdo, int $temaId): array
    {
        self::asegurarEsquemaExtensiones($pdo);

        $sql = "
            SELECT 
                actividad_id,
                tema_id,
                titulo,
                descripcion,
                tipo,
                ponderacion,
                fecha_publicacion,
                fecha_limite,
                permite_entrega_tardia,
                activo
            FROM actividades
            WHERE tema_id = :tema_id
              AND activo = 1
            ORDER BY fecha_publicacion ASC, actividad_id ASC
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
     * Busca una actividad específica por su llave primaria (`actividad_id`).
     *
     * @param PDO $pdo Conexión activa
     * @param int $actividadId Identificador de la actividad
     * @param bool $soloActiva Si es true, solo devuelve la actividad si `activo = 1`
     * @return self|null Objeto Actividad hidratado o null si no existe
     */
    public static function obtenerPorId(PDO $pdo, int $actividadId, bool $soloActiva = true): ?self
    {
        self::asegurarEsquemaExtensiones($pdo);

        $sql = "
            SELECT 
                actividad_id,
                tema_id,
                titulo,
                descripcion,
                tipo,
                ponderacion,
                fecha_publicacion,
                fecha_limite,
                permite_entrega_tardia,
                activo
            FROM actividades
            WHERE actividad_id = :actividad_id
        ";

        if ($soloActiva) {
            $sql .= " AND activo = 1";
        }

        $sql .= " LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':actividad_id' => $actividadId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        return new self($fila);
    }

    /**
     * Obtiene el detalle integral de una actividad para la vista del alumno (TAREA 3 - RF6-3):
     * 1. Consulta mediante PDO preparado los datos de la actividad, su unidad (`temas`)
     *    y aplica LEFT JOIN con la tabla `material` para recuperar los archivos de apoyo del docente.
     * 2. Consulta la tabla `entregas` filtrando por `actividad_id`, `matricula = :alumnoId`
     *    y `activo = 1` para determinar si el alumno ya entregó y alimentar el panel "Tu trabajo".
     *
     * @param PDO $pdo Conexión activa a la base de datos
     * @param int $actividadId Identificador de la actividad (`actividad_id`)
     * @param string|int $alumnoId Identificador / matrícula del alumno en sesión
     * @return array{
     *   actividad: array<string, mixed>|null,
     *   materiales: array<int, array<string, mixed>>,
     *   entrega: array<string, mixed>|null,
     *   entregado: bool
     * }
     */
    public static function obtenerDetalleParaAlumno(
        PDO $pdo,
        int $actividadId,
        string|int $alumnoId
    ): array {
        self::asegurarEsquemaExtensiones($pdo);

        $resultado = [
            'actividad'    => null,
            'materiales'   => [],
            'entrega'      => null,
            'entregado'    => false,
            'calificacion' => null,
            'calificado'   => false,
        ];

        $alumnoIdentificador = trim((string) $alumnoId);
        if ($actividadId <= 0 || $alumnoIdentificador === '') {
            return $resultado;
        }

        // 1. Consulta con LEFT JOIN a `material` para traer la actividad y sus adjuntos docentes
        $sqlActividadMateriales = "
            SELECT 
                a.actividad_id,
                a.tema_id,
                a.titulo AS actividad_titulo,
                a.descripcion AS actividad_descripcion,
                a.tipo AS actividad_tipo,
                a.ponderacion,
                a.fecha_publicacion,
                a.fecha_limite,
                a.permite_entrega_tardia,
                t.id_asignacion_docente AS curso_id,
                t.titulo AS tema_titulo,
                m.material_id,
                m.nombre_archivo,
                m.ruta AS material_ruta,
                m.tipo_archivo,
                m.comentario AS material_comentario
            FROM actividades a
            INNER JOIN temas t
                ON t.tema_id = a.tema_id
               AND t.activo = 1
            LEFT JOIN material m
                ON m.actividad_id = a.actividad_id
               AND m.activo = 1
            WHERE a.actividad_id = :actividad_id
              AND a.activo = 1
            ORDER BY m.fecha_subida ASC, m.material_id ASC
        ";

        $stmtAct = $pdo->prepare($sqlActividadMateriales);
        $stmtAct->execute([':actividad_id' => $actividadId]);
        $filas = $stmtAct->fetchAll(PDO::FETCH_ASSOC);

        if (empty($filas)) {
            return $resultado;
        }

        $primera = $filas[0];
        $resultado['actividad'] = [
            'actividad_id'           => (int) $primera['actividad_id'],
            'tema_id'                => (int) $primera['tema_id'],
            'curso_id'               => (int) $primera['curso_id'],
            'tema_titulo'            => (string) $primera['tema_titulo'],
            'titulo'                 => (string) $primera['actividad_titulo'],
            'descripcion'            => (string) ($primera['actividad_descripcion'] ?? ''),
            'tipo'                   => (string) ($primera['actividad_tipo'] ?? 'Tarea'),
            'ponderacion'            => (float) $primera['ponderacion'],
            'fecha_publicacion'      => (string) $primera['fecha_publicacion'],
            'fecha_limite'           => (string) $primera['fecha_limite'],
            'permite_entrega_tardia' => (int) ($primera['permite_entrega_tardia'] ?? 0),
        ];

        foreach ($filas as $fila) {
            if (!empty($fila['material_id'])) {
                $resultado['materiales'][] = [
                    'material_id'    => (int) $fila['material_id'],
                    'nombre_archivo' => (string) $fila['nombre_archivo'],
                    'ruta'           => (string) $fila['material_ruta'],
                    'tipo_archivo'   => (string) $fila['tipo_archivo'],
                    'comentario'     => (string) ($fila['comentario'] ?? ''),
                ];
            }
        }

        // 2. Consulta a `entregas` con LEFT JOIN a `calificaciones` (RF6-3 y bloqueo post-calificación)
        $sqlEntrega = "
            SELECT 
                e.entrega_id,
                e.actividad_id,
                e.matricula,
                e.archivos_ruta,
                e.fecha_entrega,
                e.tardio,
                e.activo,
                c.calificacion_id,
                c.nota,
                c.comentario AS comentario_docente,
                c.fecha_calificacion
            FROM entregas e
            LEFT JOIN calificaciones c
                ON c.entrega_id = e.entrega_id
               AND c.activo = 1
            WHERE e.actividad_id = :actividad_id
              AND e.matricula = :alumno_id
              AND e.activo = 1
            ORDER BY e.fecha_entrega DESC, e.entrega_id DESC
            LIMIT 1
        ";

        $stmtEntrega = $pdo->prepare($sqlEntrega);
        $stmtEntrega->execute([
            ':actividad_id' => $actividadId,
            ':alumno_id'    => $alumnoIdentificador,
        ]);
        $filaEntrega = $stmtEntrega->fetch(PDO::FETCH_ASSOC);

        if ($filaEntrega) {
            $resultado['entrega'] = [
                'entrega_id'     => (int) $filaEntrega['entrega_id'],
                'actividad_id'   => (int) $filaEntrega['actividad_id'],
                'matricula'      => (string) $filaEntrega['matricula'],
                'archivos_ruta'  => (string) $filaEntrega['archivos_ruta'],
                'nombre_archivo' => basename((string) $filaEntrega['archivos_ruta']),
                'fecha_entrega'  => (string) $filaEntrega['fecha_entrega'],
                'tardio'         => ((int) $filaEntrega['tardio']) === 1,
            ];
            $resultado['entregado'] = true;

            if (!empty($filaEntrega['calificacion_id'])) {
                $resultado['calificacion'] = [
                    'calificacion_id'    => (int) $filaEntrega['calificacion_id'],
                    'nota'               => (float) $filaEntrega['nota'],
                    'comentario'         => (string) ($filaEntrega['comentario_docente'] ?? ''),
                    'fecha_calificacion' => (string) ($filaEntrega['fecha_calificacion'] ?? ''),
                ];
                $resultado['calificado'] = true;
            }
        }

        return $resultado;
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
            'id_actividad', 'actividad_id'      => $this->actividad_id,
            'id_tema', 'tema_id'                => $this->tema_id,
            'titulo'                            => $this->titulo,
            'descripcion'                       => $this->descripcion,
            'tipo'                              => $this->tipo,
            'valor_porcentaje', 'ponderacion'   => $this->ponderacion,
            'fecha_publicacion'                 => $this->fecha_publicacion,
            'fecha_limite'                      => $this->fecha_limite,
            'permite_entrega_tardia'            => $this->permite_entrega_tardia ? 1 : 0,
            'activo'                            => $this->activo,
            default                             => null,
        };
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
    }

    public function offsetUnset(mixed $offset): void
    {
    }
}

if (!class_exists('Ple\\Modelos\\Actividad', false)) {
    class_alias(Actividad::class, 'Ple\\Modelos\\Actividad');
}

