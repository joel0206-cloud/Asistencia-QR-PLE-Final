<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/tarjetas_grupos_nivel.php
 *
 * Responsabilidad: Helpers reutilizables para formatear nombres/horarios de grupos,
 * agrupar asignaciones por nivel y renderizar tarjetas homologadas con el Portal Docente
 * (paleta institucional verde, sin fila de Docente titular).
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

if (!function_exists('pleDocenteEscapar')) {
    function pleDocenteEscapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('pleDocenteObtenerNivelRaw')) {
    /**
     * Obtiene el código/nombre puro del nivel (ej. "A1-1") sin el prefijo "Nivel ".
     */
    function pleDocenteObtenerNivelRaw(mixed $curso): string
    {
        if ($curso instanceof \Ple\Fachadas\Curso) {
            return trim($curso->nombreNivel);
        }

        $nivel = trim((string) ($curso['nombre_nivel_raw'] ?? $curso['nivel_idioma'] ?? ''));
        $nivelLimpio = trim((string) preg_replace('/^nivel\s+/iu', '', $nivel));

        return $nivelLimpio;
    }
}

if (!function_exists('pleDocenteFormatearNombreGrupo')) {
    /**
     * Limpia el prefijo de nivel repetido y evita duplicar la palabra "Grupo ".
     */
    function pleDocenteFormatearNombreGrupo(string $nombreGrupo, string $nivelRaw = ''): string
    {
        $limpio = trim($nombreGrupo);
        if ($limpio === '') {
            return 'Sin grupo';
        }

        if ($nivelRaw !== '' && mb_stripos($limpio, $nivelRaw, 0, 'UTF-8') === 0) {
            $recortado = ltrim(
                mb_substr($limpio, mb_strlen($nivelRaw, 'UTF-8'), null, 'UTF-8'),
                " \t\n\r\0\x0B-–—"
            );
            if ($recortado !== '') {
                $limpio = $recortado;
            }
        }

        if (preg_match('/^grupo\b/iu', $limpio) === 1) {
            return $limpio;
        }

        return 'Grupo ' . $limpio;
    }
}

if (!function_exists('pleDocenteFormatearHorario')) {
    /**
     * Formatea días y rango horario en formato "Lunes a Viernes • 08:00 - 09:00".
     */
    function pleDocenteFormatearHorario(?string $diasSemana, ?string $horaInicio, ?string $horaFin): string
    {
        $partes = [];
        $dias = trim((string) $diasSemana);
        if ($dias !== '') {
            $partes[] = $dias;
        }

        if (!empty($horaInicio) && !empty($horaFin)) {
            $inicio = substr((string) $horaInicio, 0, 5);
            $fin    = substr((string) $horaFin, 0, 5);
            $partes[] = $inicio . ' - ' . $fin;
        }

        return implode(' • ', $partes);
    }
}

if (!function_exists('pleDocenteAgruparCursosPorNivel')) {
    /**
     * Agrupa los cursos por nivel y ordena niveles y grupos de forma natural.
     *
     * @param array<int, mixed> $cursos
     * @return array<int, array{id_nivel:int, nombre_nivel:string, grupos:array<int, mixed>}>
     */
    function pleDocenteAgruparCursosPorNivel(array $cursos): array
    {
        $porNivel = [];

        foreach ($cursos as $curso) {
            $idNivel = (int) ($curso['id_nivel'] ?? 0);
            $nombreNivel = pleDocenteObtenerNivelRaw($curso);
            if ($nombreNivel === '') {
                $nombreNivel = 'Sin nivel';
            }

            if (!isset($porNivel[$idNivel])) {
                $porNivel[$idNivel] = [
                    'id_nivel'     => $idNivel,
                    'nombre_nivel' => $nombreNivel,
                    'grupos'       => [],
                ];
            }

            $porNivel[$idNivel]['grupos'][] = $curso;
        }

        uasort(
            $porNivel,
            static fn(array $a, array $b): int => strnatcasecmp($a['nombre_nivel'], $b['nombre_nivel'])
        );

        foreach ($porNivel as &$bloque) {
            usort(
                $bloque['grupos'],
                static fn(mixed $a, mixed $b): int => strnatcasecmp(
                    (string) ($a['nombre_grupo'] ?? ''),
                    (string) ($b['nombre_grupo'] ?? '')
                )
            );
        }
        unset($bloque);

        return array_values($porNivel);
    }
}

if (!function_exists('pleDocenteRenderizarGruposPorNivel')) {
    /**
     * Renderiza las secciones agrupadas por nivel y las tarjetas de grupo para el Portal Docente PLE.
     *
     * @param array<int, mixed> $cursos
     * @param array{url_base?:string, texto_boton?:string, mostrar_finalizado?:bool, id_prefijo?:string} $opciones
     */
    function pleDocenteRenderizarGruposPorNivel(array $cursos, array $opciones = []): void
    {
        $urlBase           = (string) ($opciones['url_base'] ?? 'aula.php?id=');
        $textoBoton        = (string) ($opciones['texto_boton'] ?? 'Ir al aula');
        $mostrarFinalizado = (bool) ($opciones['mostrar_finalizado'] ?? false);
        $idPrefijo         = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($opciones['id_prefijo'] ?? 'nivel')) ?: 'nivel';

        $gruposPorNivel = pleDocenteAgruparCursosPorNivel($cursos);
        if (empty($gruposPorNivel)) {
            return;
        }
        ?>
        <div class="ple-niveles-list">
            <?php foreach ($gruposPorNivel as $bloqueNivel): ?>
                <?php
                $totalGruposNivel = count($bloqueNivel['grupos']);
                $headingId = 'ple-' . $idPrefijo . '-heading-' . (int) $bloqueNivel['id_nivel'];
                ?>
                <section class="ple-nivel-section" aria-labelledby="<?= pleDocenteEscapar($headingId) ?>">
                    <header class="ple-nivel-header">
                        <div class="ple-nivel-title-wrap">
                            <span class="ple-nivel-badge">Nivel</span>
                            <h3 class="ple-nivel-title" id="<?= pleDocenteEscapar($headingId) ?>">
                                <?= pleDocenteEscapar($bloqueNivel['nombre_nivel']) ?>
                            </h3>
                        </div>
                        <span class="ple-nivel-count">
                            <?= $totalGruposNivel ?> <?= $totalGruposNivel === 1 ? 'grupo' : 'grupos' ?>
                        </span>
                    </header>

                    <div class="ple-grupos-grid">
                        <?php foreach ($bloqueNivel['grupos'] as $curso): ?>
                            <?php
                            $nombreGrupoFmt = pleDocenteFormatearNombreGrupo(
                                (string) ($curso['nombre_grupo'] ?? ''),
                                $bloqueNivel['nombre_nivel']
                            );
                            $horarioFmt = pleDocenteFormatearHorario(
                                $curso['dias_semana'] ?? null,
                                $curso['hora_inicio'] ?? null,
                                $curso['hora_fin'] ?? null
                            );
                            $totalAlumnos = (int) ($curso['total_alumnos'] ?? 0);
                            $idCurso      = (int) ($curso['id_curso'] ?? 0);
                            ?>
                            <article class="ple-grupo-card">
                                <div class="ple-grupo-top">
                                    <div class="ple-grupo-heading">
                                        <h4 class="ple-grupo-nombre" title="<?= pleDocenteEscapar($nombreGrupoFmt) ?>">
                                            <?= pleDocenteEscapar($nombreGrupoFmt) ?>
                                        </h4>
                                        <?php if ($horarioFmt !== ''): ?>
                                            <span class="ple-grupo-schedule"><?= pleDocenteEscapar($horarioFmt) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($mostrarFinalizado): ?>
                                        <span class="ple-grupo-status-tag is-finalizado">Finalizado</span>
                                    <?php endif; ?>
                                </div>

                                <dl class="ple-grupo-meta">
                                    <div class="ple-meta-row">
                                        <dt>
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                                <circle cx="9" cy="7" r="4"></circle>
                                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                            </svg>
                                            <span>Alumnos inscritos</span>
                                        </dt>
                                        <dd>
                                            <span class="ple-alumnos-pill">
                                                <?= $totalAlumnos ?> <?= $totalAlumnos === 1 ? 'alumno' : 'alumnos' ?>
                                            </span>
                                        </dd>
                                    </div>
                                </dl>

                                <div class="ple-grupo-footer">
                                    <a href="<?= pleDocenteEscapar($urlBase . $idCurso) ?>" class="ple-btn-ver-grupo">
                                        <span><?= pleDocenteEscapar($textoBoton) ?></span>
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
