<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: DirectorioDocentes.php
 * Responsabilidad: Vista de la opción 3 (Directorio, búsqueda, filtros y acciones de docentes).
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/FuncionesDocentes.php';

// Fallbacks de variables cuando la vista es inspeccionada de forma aislada
$tabActivo = $tabActivo ?? 'directorio';
$todosDocentes = $todosDocentes ?? [];
$totalDocentesCatalogo = $totalDocentesCatalogo ?? (isset($pdo) ? contarDocentes($pdo) : count($todosDocentes));
?>
<!-- ==============================================================
     OPCIÓN 1: FILTRAR Y DESCARGAR INFORMACIÓN (DIRECTORIO)
     ============================================================== -->
<div id="seccionDirectorioDocentes" role="tabpanel" aria-labelledby="navTabDirectorio" style="<?= (($tabActivo ?? 'directorio') === 'directorio') ? '' : 'display: none;' ?>">


    <section class="ad-directory-card" aria-labelledby="tituloDirectorio">
        <header class="ad-form-header">
            <span class="ad-form-header-badge">Control de Personal</span>
            <h2 id="tituloDirectorio">Directorio y Gestión de Profesores</h2>
            <p>Filtre por nombre o estado, edite los datos personales, active o desactive cuentas de acceso y descargue reportes completos.</p>
        </header>

        <!-- Barra de Herramientas: Búsqueda, Filtro y Descarga -->
        <div class="ad-toolbar filter-toolbar">
            <div class="ad-search-filters">
                <form method="get" action="AltaDocentes.php" id="formDirectorioDocentes">
                    <div class="ad-search-box">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" name="busqueda_doc" id="buscarDocenteInput" class="ad-search-input"
                            placeholder="Buscar por nombre, clave o correo…" aria-label="Buscar docentes"
                            value="<?= e($busquedaDocentes ?? '') ?>" autocomplete="off">
                    </div>

                    <select name="estado_doc" id="filtroEstadoSelect" class="ad-filter-select" aria-label="Filtrar por estado">
                        <option value="" <?= ($filtroEstadoDocentes ?? '') === '' ? 'selected' : '' ?>>Todos los estados</option>
                        <option value="Activo" <?= ($filtroEstadoDocentes ?? '') === 'Activo' ? 'selected' : '' ?>>Solo Activos</option>
                        <option value="Inactivo" <?= ($filtroEstadoDocentes ?? '') === 'Inactivo' ? 'selected' : '' ?>>Solo Inactivos</option>
                    </select>

                    <a href="AltaDocentes.php#listado" class="btn-filter-reset" id="btnLimpiarDocentes" title="Restablecer filtros">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                            Limpiar
                        </a>
                </form>
            </div>

            <div class="export-actions" aria-label="Opciones de exportación">
                <span class="export-label">Exportar:</span>
                <a href="AltaDocentes.php?accion=exportar_docentes&amp;formato=xlsx<?= $queryStrExportDoc ?? '' ?>"
                    class="btn-export excel js-exportar-docentes" data-formato="xlsx"
                    title="Exportar resultados a Microsoft Excel (.xlsx)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="8" y1="13" x2="16" y2="17"></line>
                        <line x1="16" y1="13" x2="8" y2="17"></line>
                    </svg>
                    Excel
                </a>
                <a href="AltaDocentes.php?accion=exportar_docentes&amp;formato=pdf<?= $queryStrExportDoc ?? '' ?>"
                    class="btn-export pdf js-exportar-docentes" data-formato="pdf"
                    title="Exportar resultados a PDF (.pdf)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <path d="M9 15h6"></path>
                        <path d="M9 11h6"></path>
                    </svg>
                    PDF
                </a>
                <a href="AltaDocentes.php?accion=exportar_docentes&amp;formato=csv<?= $queryStrExportDoc ?? '' ?>"
                    class="btn-export csv js-exportar-docentes" data-formato="csv"
                    title="Exportar resultados a CSV (.csv)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    CSV
                </a>
            </div>
        </div>

        <!-- Tabla de Docentes Registrados -->
        <div class="table-card">
            <div class="ad-table-container">
                <table class="ad-data-table" id="tablaDocentes">
                <thead>
                    <tr>
                        <th style="width: 60px; text-align: center;">#</th>
                        <th>Clave Docente</th>
                        <th>Profesor(a)</th>
                        <th>Correo Institucional</th>
                        <th>Teléfono</th>
                        <th>Contraseña</th>
                        <th>Estado</th>
                        <th>Fecha y Hora Registro</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($todosDocentes)): ?>
                        <tr id="rowSinDocentes">
                            <td colspan="9" style="text-align: center; padding: 2.5rem; color: var(--text-muted);">
                                <?php if (($busquedaDocentes ?? '') !== '' || ($filtroEstadoDocentes ?? '') !== ''): ?>
                                    No se encontraron resultados con los filtros seleccionados.
                                <?php else: ?>
                                    No hay docentes registrados en el sistema. Utilice la pestaña "Registrar Docente" para dar de alta profesores.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $numDocente = isset($pagDocentes) ? ($pagDocentes['desplazamiento'] + 1) : 1;
                        foreach ($todosDocentes as $doc): 
                        ?>
                            <?php
                            $nomDoc = trim("{$doc['nombre']} {$doc['apellido_paterno']} " . ($doc['apellido_materno'] ?? ''));
                            $estadoClass = ($doc['estado'] === 'Activo') ? 'activo' : 'inactivo';
                            $tsRegistro = !empty($doc['fecha_registro']) ? strtotime((string)$doc['fecha_registro']) : false;
                            $fechaFmt = $tsRegistro ? date('d/m/Y', $tsRegistro) : '—';
                            $horaFmt = $tsRegistro ? date('h:i:s A', $tsRegistro) : '';
                            $hora24 = $tsRegistro ? date('H:i:s', $tsRegistro) : '';
                            ?>
                            <tr class="fila-docente"
                                data-numero="<?= e($doc['numero_docente']) ?>"
                                data-nombre="<?= e($doc['nombre']) ?>"
                                data-paterno="<?= e($doc['apellido_paterno']) ?>"
                                data-materno="<?= e($doc['apellido_materno'] ?? '') ?>"
                                data-correo="<?= e($doc['correo_institucional']) ?>"
                                data-telefono="<?= e($doc['telefono'] ?? '') ?>"
                                data-estado="<?= strtolower($doc['estado']) ?>">
                                <td style="text-align: center; font-weight: 700; color: var(--text-muted);">#<?= $numDocente++ ?></td>
                                <td><span class="ad-doc-number"><?= e($doc['numero_docente']) ?></span></td>
                                <td><strong><?= e($nomDoc) ?></strong></td>
                                <td><?= e($doc['correo_institucional']) ?></td>
                                <td style="white-space: nowrap;"><?= e($doc['telefono'] ?: '—') ?></td>
                                <td style="white-space: nowrap;">
                                    <?php if (!empty($doc['contrasena_visible'])): ?>
                                        <div class="ad-pass-toggle-wrap">
                                            <span class="ad-pass-dots">••••••••</span>
                                            <span class="ad-pass-plain" style="display: none;"><?= e($doc['contrasena_visible']) ?></span>
                                            <button type="button" class="ad-btn-icon btn-toggle-row-pass" title="Mostrar u ocultar contraseña" aria-label="Mostrar u ocultar contraseña">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="icon-eye-show">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                    <circle cx="12" cy="12" r="3"></circle>
                                                </svg>
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="icon-eye-hide" style="display: none;">
                                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                                </svg>
                                            </button>
                                            <button type="button" class="ad-btn-icon btn-copy-row-pass" data-clipboard="<?= e($doc['contrasena_visible']) ?>" title="Copiar contraseña" aria-label="Copiar contraseña">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="ad-pass-badge-legacy" title="Contraseña creada previamente con hash. Puede asignarle una nueva con el botón de llave.">
                                            No disponible
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="ad-status-badge <?= $estadoClass ?>">
                                        <span></span> <?= e($doc['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="ad-datetime-cell" title="Hora de registro: <?= e($hora24) ?> hrs">
                                        <span class="ad-date-val"><?= e($fechaFmt) ?></span>
                                        <?php if ($horaFmt !== ''): ?>
                                            <span class="ad-datetime-sep">-</span>
                                            <span class="ad-time-val"><?= e($horaFmt) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <div class="ad-actions-cell" style="justify-content: flex-end;">
                                        <!-- Botón Editar Información -->
                                        <button type="button" class="btn-table-action edit btn-edit-docente"
                                            data-numero="<?= e($doc['numero_docente']) ?>"
                                            data-nombre="<?= e($doc['nombre']) ?>"
                                            data-paterno="<?= e($doc['apellido_paterno']) ?>"
                                            data-materno="<?= e($doc['apellido_materno'] ?? '') ?>"
                                            data-correo="<?= e($doc['correo_institucional']) ?>"
                                            data-telefono="<?= e($doc['telefono'] ?? '') ?>"
                                            title="Editar docente: <?= e($doc['nombre'] . ' ' . $doc['apellido_paterno']) ?>"
                                            aria-label="Editar docente <?= e($doc['nombre'] . ' ' . $doc['apellido_paterno']) ?>">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                        </button>

                                        <!-- Botón Cambiar / Asignar Contraseña -->
                                        <button type="button" class="btn-table-action key btn-cambiar-password-docente"
                                            data-numero="<?= e($doc['numero_docente']) ?>"
                                            data-nombre="<?= e($nomDoc) ?>"
                                            title="Cambiar contraseña"
                                            aria-label="Cambiar contraseña">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                            </svg>
                                        </button>

                                        <!-- Botón Activar / Desactivar (Abre Modal de Confirmación) -->
                                        <?php if ($doc['estado'] === 'Activo'): ?>
                                            <button type="button" class="btn-table-action toggle-deactivate btn-toggle-estado-docente"
                                                data-numero="<?= e($doc['numero_docente']) ?>"
                                                data-nombre="<?= e($doc['nombre'] . ' ' . $doc['apellido_paterno'] . ($doc['apellido_materno'] ? ' ' . $doc['apellido_materno'] : '')) ?>"
                                                data-estado="Activo"
                                                title="Desactivar docente: <?= e($doc['nombre'] . ' ' . $doc['apellido_paterno']) ?>"
                                                aria-label="Desactivar docente <?= e($doc['nombre'] . ' ' . $doc['apellido_paterno']) ?>">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <line x1="8" y1="12" x2="16" y2="12"></line>
                                                </svg>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn-table-action toggle-activate btn-toggle-estado-docente"
                                                data-numero="<?= e($doc['numero_docente']) ?>"
                                                data-nombre="<?= e($doc['nombre'] . ' ' . $doc['apellido_paterno'] . ($doc['apellido_materno'] ? ' ' . $doc['apellido_materno'] : '')) ?>"
                                                data-estado="Inactivo"
                                                title="Activar docente: <?= e($doc['nombre'] . ' ' . $doc['apellido_paterno']) ?>"
                                                aria-label="Activar docente <?= e($doc['nombre'] . ' ' . $doc['apellido_paterno']) ?>">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                                </svg>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pie de la Tabla con Contador de Registros y Paginación Condicional -->
        <div class="table-footer" style="flex-wrap: wrap; gap: 1rem;">
            <span id="contadorDocentes">
                <?php if (($busquedaDocentes ?? '') !== '' || ($filtroEstadoDocentes ?? '') !== ''): ?>
                    Mostrando <strong><?= count($todosDocentes) ?></strong> de <?= $totalDocentes ?? count($todosDocentes) ?> docentes filtrados (Catálogo total: <?= $totalDocentesCatalogo ?>)
                <?php else: ?>
                    Mostrando <strong><?= count($todosDocentes) ?></strong> de <?= $totalDocentes ?? count($todosDocentes) ?> docentes en catálogo
                <?php endif; ?>
            </span>
            <?php if (isset($pagDocentes)): ?>
                <?= renderizarPaginacion($pagDocentes['pagina_actual'], $pagDocentes['total_paginas'], $paramsDocentes ?? [], 'pagina_doc') ?>
            <?php endif; ?>
            <span>ASISTENCIA QR &bull; Programa de Inglés</span>
        </div>
    </div>
</section>
</div>
