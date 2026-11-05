<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/modelos/Acta.php
 *
 * Responsabilidad: Construir el Acta de Calificaciones Generales de un curso (RF7-5).
 * - Extrae con PDO puro unidades, actividades, alumnos inscritos y notas.
 * - Aplica la ponderación: (nota_base_100 / 100) * ponderacion_actividad.
 * - Suma los puntos ponderados para obtener el promedio final del curso.
 *
 * La misma estructura alimenta la vista HTML (calificaciones.php) y la
 * exportación a CSV (exportar_excel.php), evitando duplicar la lógica matemática.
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
     *   unidades: array<int, array{tema_id:int, titulo:string, actividades: array<int, array{actividad_id:int, titulo:string, ponderacion:float}>}>,
     *   filas: array<int, array{matricula:string, nombre:string, notas: array<int, float|null>, promedio: float, aprobado: bool}>,
     *   ponderacion_total: float
     * }
     */
    public static function construir(PDO $pdo, int $cursoId): array
    {
        $unidades = self::obtenerUnidadesConActividades($pdo, $cursoId);
        $notas    = self::obtenerNotasPorAlumno($pdo, $cursoId);
        $alumnos  = AlumnoPLE::obtenerAlumnosPorCurso($pdo, $cursoId);

        // Aplanar actividades (id => ponderación) para el cálculo
        $ponderaciones = [];
        foreach ($unidades as $unidad) {
            foreach ($unidad['actividades'] as $act) {
                $ponderaciones[$act['actividad_id']] = $act['ponderacion'];
            }
        }

        $filas = [];
        foreach ($alumnos as $alumno) {
            $notasAlumno = $notas[$alumno->matricula] ?? [];
            $promedio    = self::calcularPromedio($notasAlumno, $ponderaciones);

            $filas[] = [
                'matricula' => $alumno->matricula,
                'nombre'    => $alumno->obtenerNombreFormatoLista(),
                'notas'     => $notasAlumno,
                'promedio'  => $promedio,
                'aprobado'  => $promedio >= self::NOTA_APROBATORIA,
            ];
        }

        return [
            'unidades'          => $unidades,
            'filas'             => $filas,
            'ponderacion_total' => array_sum($ponderaciones),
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
     * Unidades activas del curso con sus actividades activas (ordenadas).
     *
     * @return array<int, array{tema_id:int, titulo:string, actividades: array<int, array{actividad_id:int, titulo:string, ponderacion:float}>}>
     */
    private static function obtenerUnidadesConActividades(PDO $pdo, int $cursoId): array
    {
        $sql = "
            SELECT t.tema_id, t.titulo AS tema_titulo,
                   a.actividad_id, a.titulo AS actividad_titulo, a.ponderacion
            FROM temas t
            INNER JOIN actividades a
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
            $temaId = (int) $fila['tema_id'];

            if (!isset($unidades[$temaId])) {
                $unidades[$temaId] = [
                    'tema_id'     => $temaId,
                    'titulo'      => (string) $fila['tema_titulo'],
                    'actividades' => [],
                ];
            }

            $unidades[$temaId]['actividades'][] = [
                'actividad_id' => (int) $fila['actividad_id'],
                'titulo'       => (string) $fila['actividad_titulo'],
                'ponderacion'  => (float) $fila['ponderacion'],
            ];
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

