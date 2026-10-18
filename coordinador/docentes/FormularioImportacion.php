<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: FormularioImportacion.php
 * Responsabilidad: Vista de la opción 2 (Importación de docentes por CSV, Excel o PDF).
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';
?>
<!-- ==============================================================
     OPCIÓN 3: IMPORTAR DOCENTES (CARGA MASIVA CSV)
     ============================================================== -->
<div id="panelMasivo" role="tabpanel" aria-labelledby="navTabMasivo"
    style="<?= (($tabActivo ?? 'directorio') === 'masivo') ? '' : 'display: none;' ?>">

    <?php if ($resultadoImportacion !== null): ?>
        <?php if ($resultadoImportacion['tipo'] === 'exito'): ?>
            <section class="ad-alert ad-alert-success" role="status" aria-live="polite">
                <div class="ad-alert-head">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <h2>Importación completada con éxito</h2>
                </div>
                <p>Archivo procesado: <strong><?= e($resultadoImportacion['archivo']) ?></strong></p>

                <div class="ad-import-stats">
                    <div class="ad-stat-box success">
                        <span class="ad-stat-num"><?= e((string)$resultadoImportacion['exitosos']) ?></span>
                        <span class="ad-stat-lbl">Docentes registrados</span>
                    </div>
                    <div class="ad-stat-box warning">
                        <span class="ad-stat-num"><?= e((string)$resultadoImportacion['duplicados']) ?></span>
                        <span class="ad-stat-lbl">Omitidos (Ya existían)</span>
                    </div>
                    <div class="ad-stat-box">
                        <span class="ad-stat-num"><?= e((string)count($resultadoImportacion['errores'])) ?></span>
                        <span class="ad-stat-lbl">Filas con error</span>
                    </div>
                </div>

                <?php if (!empty($resultadoImportacion['docentes'])): ?>
                    <h4 style="margin: 1rem 0 0.5rem; font-size: 0.95rem; color: #065f46;">Credenciales provisionales generadas:</h4>
                    <div class="ad-columns-table-wrap" style="max-height: 260px; overflow-y: auto;">
                        <table class="ad-columns-table">
                            <thead>
                                <tr>
                                    <th>Clave</th>
                                    <th>Docente</th>
                                    <th>Correo de acceso</th>
                                    <th>Contraseña provisional</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($resultadoImportacion['docentes'] as $docImp): ?>
                                    <tr>
                                        <td><code><?= e($docImp['numero_docente']) ?></code></td>
                                        <td><strong><?= e($docImp['nombre_completo']) ?></strong></td>
                                        <td><?= e($docImp['correo']) ?></td>
                                        <td class="ad-password-cell">
                                            <code><?= e($docImp['contrasena']) ?></code>
                                        </td>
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
        <?php elseif ($resultadoImportacion['tipo'] === 'aviso'): ?>
            <div class="ad-alert ad-alert-warning" role="alert">
                <div class="ad-alert-head">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                    <h2>Formato de archivo detectado</h2>
                </div>
                <p><?= e($resultadoImportacion['mensaje']) ?></p>
            </div>
        <?php else: ?>
            <div class="ad-alert ad-alert-error" role="alert">
                <div class="ad-alert-head">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <h2>No fue posible procesar la importación</h2>
                </div>
                <p><?= e($resultadoImportacion['mensaje']) ?></p>
            </div>
        <?php endif; ?>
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
                    accept=".csv, .txt, .xlsx, .xls, .pdf, text/csv, text/plain, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel, application/pdf" required>
                
                <div class="ad-dropzone-empty" id="dropzoneEmpty">
                    <div class="ad-dropzone-icon">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                    </div>
                    <h3>Arrastre su archivo aquí o haga clic para examinar</h3>
                    <p>Formatos permitidos: <strong>CSV</strong> (recomendado), <strong>Excel (.xlsx)</strong> o <strong>PDF</strong> &bull; Máx. 5 MB</p>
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

            <div class="ad-import-guidelines">
                <div class="ad-guide-header">
                    <h4>Columnas requeridas para el archivo</h4>
                    <a href="AltaDocentes.php?plantilla=csv" class="ad-btn-template" title="Descargar archivo modelo con ejemplos">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <span>Descargar plantilla oficial CSV</span>
                    </a>
                </div>

                <div class="ad-columns-table-wrap">
                    <table class="ad-columns-table">
                        <thead>
                            <tr>
                                <th>Columna</th>
                                <th>Estado</th>
                                <th>Descripción / Formato</th>
                                <th>Ejemplo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>numero_docente</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Identificador único del profesor (3-30 caracteres)</td>
                                <td>DOC001</td>
                            </tr>
                            <tr>
                                <td><code>nombre</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Nombre o nombres de pila</td>
                                <td>Juan Carlos</td>
                            </tr>
                            <tr>
                                <td><code>apellido_paterno</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Primer apellido</td>
                                <td>Pérez</td>
                            </tr>
                            <tr>
                                <td><code>apellido_materno</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Segundo apellido</td>
                                <td>Gómez</td>
                            </tr>
                            <tr>
                                <td><code>correo_institucional</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Correo institucional del docente</td>
                                <td>juan.perez@itsjc.edu.mx</td>
                            </tr>
                            <tr>
                                <td><code>telefono</code></td>
                                <td><span class="req-badge">Obligatorio</span></td>
                                <td>Número celular de contacto (7 a 20 caracteres)</td>
                                <td>6241234567</td>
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
