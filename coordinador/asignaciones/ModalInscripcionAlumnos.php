<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: ModalInscripcionAlumnos.php
 * Responsabilidad: Componente visual reutilizable del modal «Gestión de Alumnos del Grupo».
 *                  Incluye la lista de alumnos inscritos y las dos sub-pestañas: Inscripción Manual y Carga Masiva CSV.
 *                  Utilizado tanto en coordinador/asignaciones/Index.php como en coordinador/docentes/SeccionAsignaciones.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

$csrfTokenAsignacionesModal = $csrfTokenAsignaciones ?? (isset($_SESSION['csrf_token_asignaciones']) ? (string) $_SESSION['csrf_token_asignaciones'] : '');
$origenVista = $origenVista ?? (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/docentes/') ? 'docentes' : 'asignaciones');
?>

<!-- Modal: Gestión de Alumnos del Grupo (Modular) -->
<div class="modal-overlay" id="modalAlumnos" role="dialog" aria-modal="true" aria-labelledby="tituloModalAlumnos" aria-hidden="true">
    <div class="modal-card modal-wide modal-alumnos-card">
        <div class="modal-header">
            <div class="alumnos-header-title-wrap">
                <h3 id="tituloModalAlumnos">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    Gestión de Alumnos del Grupo
                </h3>
                <div class="alumnos-header-meta" aria-live="polite">
                    <span id="headerGrupoNombreModal" class="alumnos-header-group-pill" hidden></span>
                    <span id="headerTotalInscritosModal" class="alumnos-count-badge" hidden></span>
                </div>
            </div>
            <button type="button" class="modal-close-btn" data-cerrar aria-label="Cerrar modal">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <input type="hidden" id="modalAlumnosOrigen" value="<?= htmlspecialchars($origenVista, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="modalAlumnosCsrf" value="<?= htmlspecialchars($csrfTokenAsignacionesModal, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" id="modalAlumnosIdPeriodo" value="">
        <input type="hidden" id="modalAlumnosIdGrupo" value="">
        <input type="hidden" id="modalAlumnosIdAsignacion" value="">

        <div class="modal-body modal-alumnos-body">
            <!-- Alerta en línea accesible -->
            <div id="alertModalAlumnos" class="modal-inline-alert" hidden role="alert" tabindex="-1"></div>

            <!-- Resumen Informativo del Grupo y Docente -->
            <div id="resumenAlumnos" class="alumnos-group-summary" aria-live="polite"></div>

            <!-- SECCIÓN 1: Alumnos Actualmente Inscritos -->
            <div class="section-subtitle">
                <span>Alumnos Actualmente Inscritos en el Grupo</span>
            </div>
            <div id="listaInscritos" class="contenedor-lista-inscritos"></div>

            <!-- SECCIÓN 2: Inscribir Nuevos Alumnos con Sub-Pestañas -->
            <div class="section-subtitle" style="margin-top: 1.75rem;">
                <span>Inscribir Nuevos Alumnos al Grupo</span>
            </div>

            <div class="modal-subtabs-nav" role="tablist" aria-label="Modalidades de inscripción">
                <button type="button" class="modal-subtab-btn active" id="tabBtnManual" role="tab" aria-selected="true" aria-controls="panelInscripcionManual">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    Inscripción Manual
                </button>
                <button type="button" class="modal-subtab-btn" id="tabBtnCsv" role="tab" aria-selected="false" aria-controls="panelInscripcionCsv">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                    Importación Masiva
                </button>
            </div>

            <!-- PANEL 1: Inscripción Manual -->
            <div class="modal-subtab-panel active" id="panelInscripcionManual" role="tabpanel" aria-labelledby="tabBtnManual">
                <div class="manual-toolbar">
                    <div class="search-input-wrap">
                        <span class="search-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        </span>
                        <input type="search" id="busqAlumnoManual" class="form-input search-input-styled" placeholder="Buscar por matrícula, nombre, carrera o correo..." aria-label="Buscar alumno por matrícula, nombre, carrera, correo o grupo" maxlength="80" autocomplete="off">
                    </div>
                    <div class="carrera-filter-wrap">
                        <select id="filtroCarreraManual" class="carrera-filter-select" aria-label="Filtrar alumnos por carrera" title="Filtrar catálogo por carrera institucional">
                            <option value="">Todas las carreras</option>
                            <option value="ISC" title="Ingeniería en Sistemas Computacionales">ISC</option>
                            <option value="IGE" title="Ingeniería en Gestión Empresarial">IGE</option>
                            <option value="LMVZ" title="Licenciatura en Medicina Veterinaria y Zootecnia">LMVZ</option>
                            <option value="IGFO" title="Ingeniería Forestal">IGFO</option>
                            <option value="IAGRO" title="Ingeniería en Agronomía">IAGRO</option>
                        </select>
                    </div>
                    <div class="carrera-filter-wrap">
                        <select id="filtroSemestreManual" class="carrera-filter-select" aria-label="Filtrar alumnos por semestre" title="Filtrar catálogo por semestre">
                            <option value="">Todos los semestres</option>
                            <?php for ($semOpt = 1; $semOpt <= 9; $semOpt++): ?>
                                <option value="<?= $semOpt ?>"><?= $semOpt ?>° Semestre</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="carrera-filter-wrap">
                        <select id="filtroGrupoAcademicoManual" class="carrera-filter-select" aria-label="Filtrar alumnos por grupo académico" title="Filtrar catálogo por grupo académico">
                            <option value="">Todos los grupos</option>
                        </select>
                    </div>
                    <div class="manual-action-bar">
                        <span class="counter-badge" id="contadorSeleccionadosManual">0 alumno(s) seleccionado(s)</span>
                        <button type="button" class="btn-primary btn-inscribir-action" id="btnInscribirManual" disabled>
                            + Inscribir Alumnos Seleccionados
                        </button>
                    </div>
                </div>

                <div class="table-responsive-modal" style="max-height: 350px;">
                    <table class="tabla-alumnos-disponibles" id="tablaAlumnosDisponibles">
                        <colgroup>
                            <col class="col-chk" style="width: 48px;">
                            <col class="col-mat" style="width: 125px;">
                            <col class="col-nom" style="width: 240px;">
                            <col class="col-cor" style="width: 240px;">
                            <col class="col-car" style="width: 100px;">
                            <col class="col-grp" style="width: 100px;">
                            <col class="col-tel" style="width: 130px;">
                            <col class="col-est" style="width: 130px;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="th-chk text-center">
                                    <input type="checkbox" id="chkTodosDisponibles" title="Seleccionar todos los alumnos visibles" aria-label="Seleccionar todos los alumnos disponibles visibles">
                                </th>
                                <th class="th-mat text-center">Matrícula</th>
                                <th class="th-nom">Nombre completo</th>
                                <th class="th-cor">Correo institucional</th>
                                <th class="th-car text-center">Carrera</th>
                                <th class="th-grp text-center">Grupo</th>
                                <th class="th-tel text-center">Teléfono</th>
                                <th class="th-est text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyAlumnosDisponibles">
                            <tr>
                                <td colspan="8" class="text-center" style="padding: 1.5rem; color: var(--text-muted);">
                                    Cargando catálogo de alumnos disponibles...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación de Alumnos Disponibles (5 por página) -->
                <div id="paginacionAlumnosDisponibles" class="modal-paginacion-wrap"></div>
            </div>

            <!-- PANEL 2: Importación Masiva -->
            <div class="modal-subtab-panel" id="panelInscripcionCsv" role="tabpanel" aria-labelledby="tabBtnCsv" style="display: none;">
                <!-- Bloque de Descarga de Plantilla -->
                <div class="csv-info-card">
                    <div class="csv-info-text">
                        <h4>Plantilla Institucional para este Grupo</h4>
                        <p>Descargue la plantilla oficial en formato Excel (.xlsx) con los encabezados institucionales y los datos del grupo y docente asignado.</p>
                    </div>
                    <div>
                        <button type="button" class="btn-descargar-csv" id="btnDescargarPlantillaCsv" title="Descargar plantilla Excel oficial (.xlsx)">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                            Descargar plantilla Excel
                        </button>
                    </div>
                </div>

                <!-- Zona de Carga / Drag & Drop -->
                <div class="csv-dropzone" id="csvDropzone">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary, #be185d);">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <h4>Seleccione o arrastre el archivo completado (Excel o CSV)</h4>
                    <p>Formatos admitidos: <strong>.xlsx, .csv</strong> (hasta 2 MB)</p>
                    <input type="file" id="inputArchivoCsv" accept=".xlsx,.csv,text/csv,text/plain,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" style="display: none;">
                    <button type="button" class="btn-primary-action" id="btnExaminarCsv" style="margin-top: 0.5rem;">
                        Examinar Archivo
                    </button>
                    <div id="csvNombreArchivoSeleccionado" style="margin-top: 0.6rem; font-weight: 600; font-size: 0.88rem; color: var(--primary);"></div>
                </div>

                <!-- Indicador de Carga / Análisis -->
                <div id="csvCargando" style="display: none; text-align: center; padding: 2rem;">
                    <div class="spinner-inline" aria-hidden="true"></div>
                    <p style="margin-top: 0.75rem; color: var(--text-muted); font-size: 0.9rem;">Analizando estructura y validando matrículas contra la base de datos...</p>
                </div>

                <!-- Vista Previa de la Importación -->
                <div id="csvVistaPreviaContainer" style="display: none; margin-top: 1.5rem;">
                    <div id="csvAdvertenciaEncabezado" class="modal-inline-alert" style="display: none;" role="alert"></div>

                    <!-- Resumen Estadístico de Validación -->
                    <div class="csv-stats-grid" id="csvStatsGrid"></div>

                    <!-- Tabla de Vista Previa -->
                    <div class="table-responsive-modal" style="max-height: 280px; margin-top: 1rem;">
                        <table class="tabla-vista-previa-csv" id="tablaVistaPreviaCsv">
                            <thead>
                                <tr>
                                    <th style="width: 50px; text-align: center;">Fila</th>
                                    <th style="width: 110px; text-align: center;">Matrícula</th>
                                    <th style="text-align: left;">Nombre (CSV / BD)</th>
                                    <th style="width: 100px; text-align: center;">Grupo</th>
                                    <th style="width: 110px; text-align: center;">Teléfono</th>
                                    <th style="width: 150px; text-align: center;">Estado Validación</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyVistaPreviaCsv"></tbody>
                        </table>
                    </div>

                    <!-- Barra de Acciones de la Vista Previa -->
                    <div class="csv-preview-actions">
                        <button type="button" class="btn-secondary" id="btnCancelarCsv">
                            Cancelar Importación
                        </button>
                        <button type="button" class="btn-primary" id="btnConfirmarCsv" disabled>
                            Confirmar Inscripción de Alumnos Válidos
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn-primary-action btn-cerrar-modal" data-cerrar>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
                Cerrar Ventana
            </button>
        </div>
    </div>
</div>

<div class="modal-backdrop modal-confirmar-inscripcion" id="modalConfirmarInscripcion" role="dialog" aria-modal="true" aria-labelledby="tituloConfirmarInscripcion" aria-describedby="mensajeConfirmarInscripcion" aria-hidden="true">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="tituloConfirmarInscripcion">Confirmar inscripción de alumnos</h3>
            <button type="button" class="modal-close-btn" data-cancelar-inscripcion aria-label="Cerrar ventana">&times;</button>
        </div>
        <div class="modal-body">
            <p id="mensajeConfirmarInscripcion" class="confirmar-pregunta"></p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-secondary" data-cancelar-inscripcion>Cancelar</button>
            <button type="button" class="btn-primary" id="btnConfirmarInscripcion">Sí, inscribir alumnos</button>
        </div>
    </div>
</div>

