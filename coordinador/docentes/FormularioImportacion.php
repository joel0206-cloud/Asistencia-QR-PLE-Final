<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: FormularioImportacion.php
 * Responsabilidad: Vista de importación de docentes mediante archivos CSV o TXT delimitados.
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
$resultadoImportacion = $resultadoImportacion ?? null;
$rolDisponible = $rolDisponible ?? true;
$csrfToken = $csrfToken ?? '';
?>
<!-- ==============================================================
     OPCIÓN 3: IMPORTAR DOCENTES (CARGA MASIVA CSV/TXT)
     ============================================================== -->
<div id="panelMasivo" role="tabpanel" aria-labelledby="navTabMasivo"
    style="<?= (($tabActivo ?? 'directorio') === 'masivo') ? '' : 'display: none;' ?>">

    <?php if ($resultadoImportacion !== null): ?>
        <?php
        $tipoResultado = (string) ($resultadoImportacion['tipo'] ?? 'error');
        $configuracionResultado = [
            'exito' => ['clase' => 'success', 'titulo' => 'Importación completada'],
            'parcial' => ['clase' => 'warning', 'titulo' => 'Importación completada parcialmente'],
            'vacio' => ['clase' => 'warning', 'titulo' => 'Archivo sin datos'],
            'sin_cambios' => ['clase' => 'warning', 'titulo' => 'Importación sin cambios'],
            'sin_validos' => ['clase' => 'error', 'titulo' => 'No se encontraron filas válidas'],
            'aviso' => ['clase' => 'warning', 'titulo' => 'Formato de archivo no compatible'],
            'error' => ['clase' => 'error', 'titulo' => 'No fue posible procesar la importación'],
        ];
        $presentacionResultado = $configuracionResultado[$tipoResultado] ?? $configuracionResultado['error'];
        $tieneEstadisticas = array_key_exists('exitosos', $resultadoImportacion);
        ?>
        <section class="ad-alert ad-alert-<?= e($presentacionResultado['clase']) ?>" id="alertaImportacionDocentes"
            role="<?= $presentacionResultado['clase'] === 'success' ? 'status' : 'alert' ?>" aria-live="polite">
            <div class="ad-alert-head">
                <?php if ($presentacionResultado['clase'] === 'success'): ?>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                <?php elseif ($presentacionResultado['clase'] === 'warning'): ?>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                <?php else: ?>
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                <?php endif; ?>
                <h2><?= e($presentacionResultado['titulo']) ?></h2>
                <button type="button" class="ad-alert-close-btn" data-dismiss-alert aria-label="Cerrar mensaje" title="Cerrar mensaje">&times;</button>
            </div>

            <p><?= e((string) ($resultadoImportacion['mensaje'] ?? 'No fue posible determinar el resultado de la importación.')) ?></p>
            <?php if (!empty($resultadoImportacion['archivo'])): ?>
                <p>Archivo procesado: <strong><?= e((string) $resultadoImportacion['archivo']) ?></strong></p>
            <?php endif; ?>

            <?php if ($tieneEstadisticas): ?>
                <div class="ad-import-stats">
                    <div class="ad-stat-box success">
                        <span class="ad-stat-num"><?= e((string) ($resultadoImportacion['exitosos'] ?? 0)) ?></span>
                        <span class="ad-stat-lbl">Docentes registrados</span>
                    </div>
                    <div class="ad-stat-box warning">
                        <span class="ad-stat-num"><?= e((string) ($resultadoImportacion['duplicados'] ?? 0)) ?></span>
                        <span class="ad-stat-lbl">Omitidos (Ya existían)</span>
                    </div>
                    <div class="ad-stat-box">
                        <span class="ad-stat-num"><?= e((string) count((array) ($resultadoImportacion['errores'] ?? []))) ?></span>
                        <span class="ad-stat-lbl">Filas con error</span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($resultadoImportacion['docentes'])): ?>
                <h4 style="margin: 1rem 0 0.5rem; font-size: 0.95rem; color: #1F2A44;">Docentes registrados y contraseñas asignadas:</h4>
                <div class="ad-columns-table-wrap" style="max-height: 260px; overflow-y: auto;">
                    <table class="ad-columns-table">
                        <thead>
                            <tr>
                                <th>Clave</th>
                                <th>Docente</th>
                                <th>Correo de acceso</th>
                                <th>Contraseña asignada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resultadoImportacion['docentes'] as $docImp): ?>
                                <tr>
                                    <td><code><?= e($docImp['numero_docente']) ?></code></td>
                                    <td><strong><?= e($docImp['nombre_completo']) ?></strong></td>
                                    <td><?= e($docImp['correo']) ?></td>
                                    <td class="ad-password-cell"><code><?= e($docImp['contrasena']) ?></code></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (!empty($resultadoImportacion['errores'])): ?>
                <details class="ad-import-errors-details" style="margin-top: 1rem;">
                    <summary style="cursor: pointer; font-weight: 600; color: #991b1b;">
                        Ver detalle de filas omitidas por error (<?= count($resultadoImportacion['errores']) ?>)
                    </summary>
                    <ul class="ad-import-errors-list" style="margin-top: 0.5rem;">
                        <?php foreach ($resultadoImportacion['errores'] as $errFila): ?>
                            <li><?= e($errFila) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        </section>
    <?php endif; ?>

        <?php if (($vistaPreviaDocentes ?? null) !== null): ?>
        <?php
        $filasValidasPrev = (array) ($vistaPreviaDocentes['filas_validas'] ?? []);
        $totalValidas = count($filasValidasPrev);
        $totalOmitidas = (int) ($vistaPreviaDocentes['duplicados_count'] ?? 0);
        $totalErrores = (int) ($vistaPreviaDocentes['errores_count'] ?? 0);
        $nombreArch = (string) ($vistaPreviaDocentes['archivo'] ?? 'archivo');
        $tokenConfirm = (string) ($vistaPreviaDocentes['token_confirmacion'] ?? '');
        ?>
        <section class="ad-alert ad-alert-warning" id="alertaPreviaDocentes" role="region" aria-label="Vista previa de importación de docentes" style="border: 2px solid #f59e0b; background: #fffbeb; margin-bottom: 2rem;">
            <div class="ad-alert-head">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
                <h2>Etapa de Vista Previa: <?= e($nombreArch) ?></h2>
                <button type="button" class="ad-alert-close-btn" data-dismiss-alert aria-label="Cerrar mensaje" title="Cerrar mensaje">&times;</button>
            </div>
            <p>Revise el balance de docentes antes de guardar en la base de datos. <strong>Ningún dato ha sido insertado aún.</strong></p>

            <div class="ad-import-stats">
                <div class="ad-stat-box success">
                    <span class="ad-stat-num"><?= $totalValidas ?></span>
                    <span class="ad-stat-lbl">Docentes listos para registrar</span>
                </div>
                <div class="ad-stat-box warning">
                    <span class="ad-stat-num"><?= $totalOmitidas ?></span>
                    <span class="ad-stat-lbl">Omitidos (Ya existían)</span>
                </div>
                <div class="ad-stat-box error">
                    <span class="ad-stat-num"><?= $totalErrores ?></span>
                    <span class="ad-stat-lbl">Filas con errores</span>
                </div>
            </div>

            <?php if ($totalValidas > 0): ?>
                <h4 style="margin: 1rem 0 0.5rem; font-size: 0.95rem; color: #1F2A44;">Docentes validados para importar (primeros <?= min(20, $totalValidas) ?> de <?= $totalValidas ?>):</h4>
                <div class="ad-columns-table-wrap" style="max-height: 260px; overflow-y: auto;">
                    <table class="ad-columns-table">
                        <thead>
                            <tr>
                                <th>Fila</th>
                                <th>Clave</th>
                                <th>Nombre Completo</th>
                                <th>Correo Institucional</th>
                                <th>Teléfono</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($filasValidasPrev, 0, 20) as $fVal): ?>
                                <tr>
                                    <td><strong>#<?= (int) $fVal['fila_numero'] ?></strong></td>
                                    <td><code><?= e($fVal['numero_identificador']) ?></code></td>
                                    <td><?= e($fVal['nombre_completo']) ?></td>
                                    <td><?= e($fVal['correo_institucional']) ?></td>
                                    <td><?= e($fVal['telefono']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if (!empty($vistaPreviaDocentes['errores'])): ?>
                <details class="ad-import-errors-details" style="margin-top: 1rem;">
                    <summary style="cursor: pointer; font-weight: 600; color: #991b1b;">
                        Ver detalle de filas con error rechazadas (<?= $totalErrores ?>)
                    </summary>
                    <ul class="ad-import-errors-list" style="margin-top: 0.5rem;">
                        <?php foreach ($vistaPreviaDocentes['errores'] as $errFila): ?>
                            <li><?= e($errFila) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 1rem;">
                <form method="post" action="AltaDocentes.php" style="display: inline-flex; gap: 1rem; width: 100%; justify-content: flex-end;">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" name="accion_cancelar_importacion_docentes" class="ad-btn ad-btn-secondary">
                        Descartar y subir otro archivo
                    </button>
                    <?php if ($totalValidas > 0): ?>
                        <input type="hidden" name="token_confirmacion" value="<?= e($tokenConfirm) ?>">
                        <button type="submit" name="accion_confirmar_importacion_docentes" class="ad-btn ad-btn-primary">
                            Confirmar e Importar <?= $totalValidas ?> Docentes
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <section class="ad-form-card" aria-labelledby="tituloImportacion">
        <header class="ad-form-header">
            <span class="ad-form-header-badge">Modalidad por Archivo</span>
            <h2 id="tituloImportacion">Subir lista de profesores</h2>
            <p>Seleccione o arrastre su archivo con los datos del personal docente para cargarlos en bloque.</p>
        </header>

        <form method="post" action="AltaDocentes.php" enctype="multipart/form-data" id="formImportacionDocentes">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="accion_importar" value="1">

            <div class="ad-dropzone" id="dropzoneDocentes" tabindex="0" role="button" aria-label="Zona de carga de archivo">
                <input type="file" id="inputArchivoDocentes" name="archivo_docentes" class="ad-file-input"
                    accept=".csv,.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" aria-describedby="archivoDocentesError" required>

                <div class="ad-dropzone-empty" id="dropzoneEmpty">
                    <div class="ad-dropzone-icon">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                    </div>
                    <h3>Arrastre su archivo aquí o haga clic para examinar</h3>
                    <p>Formatos permitidos: <strong>Excel (.xlsx)</strong> o <strong>CSV</strong> &bull; Máx. 8 MB</p>
                </div>

                <div class="ad-dropzone-preview" id="dropzonePreview" style="display: none;">
                    <div class="ad-preview-info">
                        <div class="ad-file-icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                            </svg>
                        </div>
                        <div>
                            <p class="ad-file-name" id="selectedFileName">archivo.csv</p>
                            <span class="ad-file-size" id="selectedFileSize">0 KB</span>
                        </div>
                    </div>
                    <button type="button" class="ad-remove-file-btn" id="removeFileBtn" title="Quitar archivo">&times;</button>
                </div>
            </div>
            <p class="ad-error" id="archivoDocentesError" role="alert" aria-live="polite"></p>

            <div class="ad-import-guidelines">
                <div class="ad-guide-header">
                    <h4>Columnas requeridas para el archivo</h4>
                    <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                        <a href="AltaDocentes.php?plantilla=xlsx" class="ad-btn-template xlsx" title="Descargar plantilla oficial en Microsoft Excel (.xlsx)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="8" y1="13" x2="16" y2="17"></line>
                                <line x1="16" y1="13" x2="8" y2="17"></line>
                            </svg>
                            <span>Plantilla Excel (.xlsx)</span>
                        </a>
                        <a href="AltaDocentes.php?plantilla=csv" class="ad-btn-template csv" title="Descargar plantilla oficial en CSV">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            <span>Plantilla CSV (.csv)</span>
                        </a>
                    </div>
                </div>

                <div class="ad-columns-table-wrap">
                    <table class="ad-columns-table">
                        <thead>
                            <tr>
                                <th>Encabezado</th>
                                <th>Estado</th>
                                <th>Descripción / Formato</th>
                                <th>Ejemplo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>Numero Docente</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Identificador único del profesor</td>
                                <td>DOC001</td>
                            </tr>
                            <tr>
                                <td><code>Nombre(s)</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Nombre o nombres del docente</td>
                                <td>Juan Carlos</td>
                            </tr>
                            <tr>
                                <td><code>Apellido Paterno</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Primer apellido</td>
                                <td>Pérez</td>
                            </tr>
                            <tr>
                                <td><code>Apellido Materno</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Segundo apellido</td>
                                <td>Gómez</td>
                            </tr>
                            <tr>
                                <td><code>Correo institucional</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Correo institucional del docente</td>
                                <td>juan.perez@itsjc.edu.mx</td>
                            </tr>
                            <tr>
                                <td><code>Telefono</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Número celular de contacto de 10 dígitos</td>
                                <td>6241234567</td>
                            </tr>
                            <tr>
                                <td><code>Contraseña</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Contraseña de acceso inicial (mínimo 6 caracteres)</td>
                                <td>Docente2026*</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="ad-form-actions">
                <a href="../PanelCoordinador.php" class="ad-btn ad-btn-secondary">Cancelar</a>
                <button type="submit" class="ad-btn ad-btn-primary" id="btnProcesarImportacion" disabled>
                    Procesar importación de docentes
                </button>
            </div>
        </form>
    </section>
</div>
