<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Acta.php
 *
 * Responsabilidad: Construir el Acta de Calificaciones Generales de un curso (RF7-5).
 * - Extrae con PDO puro unidades (con su total_ponderacion), actividades, alumnos inscritos y notas.
 * - Aplica la ponderación: (nota_base_100 / 100) * ponderacion_actividad.
 * - Solo promedia inicialmente las unidades cuya ponderación total sea exactamente 100%.
 */

declare(strict_types=1);

require_once __DIR__ . '/../fachadas/AlumnoPLE.php';

final class Acta
{
    /** Calificación mínima aprobatoria del promedio final. */
    public const NOTA_APROBATORIA = 70.0;

    /**
     * Arma el acta completa del curso.
     *
     * @return array{
     *   unidades: array<int, array{tema_id:int, titulo:string, total_ponderacion:float, completa:bool, actividades: array<int, array{actividad_id:int, titulo:string, ponderacion:float}>}>,
     *   filas: array<int, array{matricula:string, nombre:string, notas: array<int, float|null>, promedios_unidad: array<int, float>, promedio: float, aprobado: bool}>,
     *   ponderacion_total: float
     * }
     */
    public static function construir(PDO $pdo, int $cursoId, bool $esHistorico = false): array
    {
        $unidades = self::obtenerUnidadesConActividades($pdo, $cursoId);
        $notas    = self::obtenerNotasPorAlumno($pdo, $cursoId);
        $alumnos  = AlumnoPLE::obtenerAlumnosPorCurso($pdo, $cursoId, true, $esHistorico);

        // Filtrar únicamente las unidades válidas/completas (total_ponderacion == 100%)
        $unidadesValidas = array_values(array_filter(
            $unidades,
            static fn(array $u): bool => !empty($u['completa'])
        ));

        $totalUnidadesValidas = count($unidadesValidas);

        $filas = [];
        foreach ($alumnos as $alumno) {
            $notasAlumno           = $notas[$alumno->matricula] ?? [];
            $promediosPorUnidad    = [];
            $sumaPromediosUnidades = 0.0;

            foreach ($unidades as $unidad) {
                $idTemaUnidad   = (int) $unidad['tema_id'];
                $promedioUnidad = 0.0;
                foreach ($unidad['actividades'] as $act) {
                    $idAct       = (int) $act['actividad_id'];
                    $ponderacion = (float) $act['ponderacion'];
                    $nota        = isset($notasAlumno[$idAct]) ? (float) $notasAlumno[$idAct] : 0.0;

                    $promedioUnidad += $nota * ($ponderacion / 100.0);
                }

                $promediosPorUnidad[$idTemaUnidad] = round($promedioUnidad, 2);

                if (!empty($unidad['completa'])) {
                    $sumaPromediosUnidades += $promedioUnidad;
                }
            }

            $promedio = $totalUnidadesValidas > 0
                ? round($sumaPromediosUnidades / $totalUnidadesValidas, 2)
                : 0.0;

            $filas[] = [
                'matricula'        => $alumno->matricula,
                'nombre'           => $alumno->obtenerNombreFormatoLista(),
                'notas'            => $notasAlumno,
                'promedios_unidad' => $promediosPorUnidad,
                'promedio'         => $promedio,
                'aprobado'         => $promedio >= self::NOTA_APROBATORIA,
            ];
        }

        return [
            'unidades'          => $unidades,
            'filas'             => $filas,
            'ponderacion_total' => $totalUnidadesValidas > 0 ? 100.0 : 0.0,
        ];
    }

    /**
     * Algoritmo de ponderación: Σ (nota_base_100 / 100) * ponderacion_actividad.
     * Una actividad sin calificación aporta 0 puntos.
     *
     * @param array<int, float|null> $notasAlumno   actividad_id => nota (0-100)
     * @param array<int, float>      $ponderaciones actividad_id => ponderación
     */
    public static function calcularPromedio(array $notasAlumno, array $ponderaciones): float
    {
        $total = 0.0;

        foreach ($ponderaciones as $actividadId => $ponderacion) {
            $nota = $notasAlumno[$actividadId] ?? null;
            if ($nota === null) {
                continue;
            }
            $total += ($nota / 100) * $ponderacion;
        }

        return round($total, 2);
    }

    /**
     * Unidades activas del curso con su suma total de ponderación y sus actividades activas.
     *
     * @return array<int, array{tema_id:int, titulo:string, total_ponderacion:float, completa:bool, actividades: array<int, array{actividad_id:int, titulo:string, ponderacion:float}>}>
     */
    private static function obtenerUnidadesConActividades(PDO $pdo, int $cursoId): array
    {
        $sql = "
            SELECT t.tema_id,
                   t.titulo AS tema_titulo,
                   (
                       SELECT COALESCE(SUM(ta.ponderacion), 0)
                         FROM actividades ta
                        WHERE ta.tema_id = t.tema_id
                          AND ta.activo = 1
                   ) AS total_ponderacion,
                   a.actividad_id,
                   a.titulo AS actividad_titulo,
                   a.ponderacion
              FROM temas t
              LEFT JOIN actividades a
                ON a.tema_id = t.tema_id
               AND a.activo = 1
             WHERE t.id_asignacion_docente = :curso_id
               AND t.activo = 1
             ORDER BY t.orden ASC, t.tema_id ASC, a.fecha_publicacion ASC, a.actividad_id ASC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':curso_id' => $cursoId]);

        $unidades = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $temaId           = (int) $fila['tema_id'];
            $totalPonderacion = round((float) ($fila['total_ponderacion'] ?? 0), 2);

            if (!isset($unidades[$temaId])) {
                $unidades[$temaId] = [
                    'tema_id'           => $temaId,
                    'titulo'            => (string) $fila['tema_titulo'],
                    'total_ponderacion' => $totalPonderacion,
                    'completa'          => abs($totalPonderacion - 100.0) < 0.001,
                    'actividades'       => [],
                ];
            }

            if (!empty($fila['actividad_id'])) {
                $unidades[$temaId]['actividades'][] = [
                    'actividad_id' => (int) $fila['actividad_id'],
                    'titulo'       => (string) $fila['actividad_titulo'],
                    'ponderacion'  => (float) $fila['ponderacion'],
                ];
            }
        }

        return array_values($unidades);
    }

    /**
     * Notas vigentes (entrega activa + calificación activa) agrupadas por matrícula.
     *
     * @return array<string, array<int, float>> matricula => [actividad_id => nota]
     */
    private static function obtenerNotasPorAlumno(PDO $pdo, int $cursoId): array
    {
        $sql = "
            SELECT e.matricula, e.actividad_id, c.nota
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
            WHERE c.activo = 1
              AND t.id_asignacion_docente = :curso_id
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':curso_id' => $cursoId]);

        $notas = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $notas[(string) $fila['matricula']][(int) $fila['actividad_id']] = (float) $fila['nota'];
        }

        return $notas;
    }
}
