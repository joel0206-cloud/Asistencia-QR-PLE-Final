<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/aula_scripts.php
 *
 * Responsabilidad: Centralizar la lógica Vanilla JS de `aula.php` (control de Sidebar,
 * Kebab Menus, Modales de Tema/Tarea/Material/Clonación/Calificación/Extensión y
 * navegación de Pestañas y Pills de filtro).
 */
?>
<script src="../assets/vendor/flatpickr/flatpickr.min.js"></script>
<script src="../assets/vendor/flatpickr/es.js"></script>
<script src="../assets/js/ple_validaciones.js"></script>
<script>
// =========================================================================
// 0. Inicialización Local de Flatpickr en Español para Modales del Docente
// =========================================================================
const configFlatpickrDocente = {
    locale: 'es',
    enableTime: true,
    time_24hr: false,
    dateFormat: 'Y-m-d H:i',
    altInput: true,
    altFormat: 'd/m/Y h:i K',
    allowInput: false
};

const fpCrearTarea = typeof flatpickr === 'function' && document.getElementById('fecha_limite')
    ? flatpickr('#fecha_limite', configFlatpickrDocente)
    : null;

const fpEditarTarea = typeof flatpickr === 'function' && document.getElementById('edit_fecha_limite')
    ? flatpickr('#edit_fecha_limite', configFlatpickrDocente)
    : null;

const fpExtenderTiempo = typeof flatpickr === 'function' && document.getElementById('nueva_fecha_limite')
    ? flatpickr('#nueva_fecha_limite', configFlatpickrDocente)
    : null;

const menuBtn = document.querySelector('.ple-menu-btn');
const sidebar = document.querySelector('.ple-sidebar');
const overlay = document.getElementById('pleOverlay');
const body = document.body;

function toggleMenu() {
    if (window.innerWidth <= 992) {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('open');
    } else {
        body.classList.toggle('sidebar-collapsed');
    }
}

if (menuBtn) {
    menuBtn.addEventListener('click', toggleMenu);
}
if (overlay && sidebar) {
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
    });
}

// Helper genérico para cerrar un modal al hacer clic en su fondo oscuro
function configurarCierreOverlay(modalElemento) {
    if (!modalElemento) return;
    modalElemento.addEventListener('click', (e) => {
        if (e.target === modalElemento) modalElemento.classList.remove('active');
    });
}

// =========================================================================
// 1. Menú Contextual (Kebab Menu &#8942;) con Event Delegation
// =========================================================================
document.addEventListener('click', (e) => {
    const botonKebab = e.target.closest('.ple-kebab-btn');

    if (botonKebab) {
        e.stopPropagation();
        const contenedor = botonKebab.closest('.ple-kebab-container');
        const dropdownActual = contenedor ? contenedor.querySelector('.ple-kebab-dropdown') : null;
        const estabaAbierto = dropdownActual && dropdownActual.classList.contains('open');

        document.querySelectorAll('.ple-kebab-dropdown.open').forEach((menu) => {
            menu.classList.remove('open');
        });
        document.querySelectorAll('.ple-kebab-btn.active').forEach((btn) => {
            btn.classList.remove('active');
        });

        if (dropdownActual && !estabaAbierto) {
            dropdownActual.classList.add('open');
            botonKebab.classList.add('active');
        }
        return;
    }

    document.querySelectorAll('.ple-kebab-dropdown.open').forEach((menu) => {
        menu.classList.remove('open');
    });
    document.querySelectorAll('.ple-kebab-btn.active').forEach((btn) => {
        btn.classList.remove('active');
    });
});

// =========================================================================
// 2. Modales de Tema, Tarea y Material Didáctico
// =========================================================================

// Modal 1: Crear Tema
const btnCrearTema = document.getElementById('btnCrearTema');
const modalTema = document.getElementById('modalTema');
const formCrearTema = document.getElementById('formCrearTema');
const btnCerrarModal = document.getElementById('btnCerrarModal');

if (btnCrearTema && modalTema && btnCerrarModal) {
    btnCrearTema.addEventListener('click', () => {
        if (formCrearTema) {
            formCrearTema.reset();
            window.limpiarErroresFormularioPle?.(formCrearTema);
        }
        modalTema.classList.add('active');
    });
    btnCerrarModal.addEventListener('click', () => {
        window.limpiarErroresFormularioPle?.(formCrearTema);
        modalTema.classList.remove('active');
    });
    configurarCierreOverlay(modalTema);
}

// Modal 2: Crear Tarea
const botonesCrearTarea = document.querySelectorAll('.btn-crear-tarea');
const modalTarea = document.getElementById('modalTarea');
const formCrearTarea = document.getElementById('formCrearTarea');
const btnCerrarModalTarea = document.getElementById('btnCerrarModalTarea');
const inputPonderacionTarea = document.getElementById('ponderacion');
const infoPonderacionTarea = document.getElementById('infoPonderacionTarea');

if (modalTarea && formCrearTarea && btnCerrarModalTarea) {
    botonesCrearTarea.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const idTema = btn.getAttribute('data-id-tema') || '';
            const ponderacionUnidadActual = parseFloat(btn.getAttribute('data-ponderacion-actual') || '0') || 0;
            const disponible = Math.max(0, 100 - ponderacionUnidadActual);

            formCrearTarea.reset();
            if (fpCrearTarea) {
                fpCrearTarea.clear();
            }
            window.limpiarErroresFormularioPle?.(formCrearTarea);

            if (infoPonderacionTarea) {
                infoPonderacionTarea.textContent =
                    'Ponderación actual: ' + ponderacionUnidadActual + '% (Disponible: ' + disponible + '%)';
            }
            if (inputPonderacionTarea) {
                inputPonderacionTarea.value = disponible > 0 ? String(Math.min(15, disponible)) : '0';
                inputPonderacionTarea.setAttribute('data-disponible', String(disponible));
                inputPonderacionTarea.setAttribute('data-ponderacion-actual', String(ponderacionUnidadActual));
            }

            formCrearTarea.action =
                '../../ple_backend/controladores/ActividadControlador.php?id_tema=' + encodeURIComponent(idTema);
            modalTarea.classList.add('active');
        });
    });

    btnCerrarModalTarea.addEventListener('click', () => {
        window.limpiarErroresFormularioPle?.(formCrearTarea);
        modalTarea.classList.remove('active');
    });
    configurarCierreOverlay(modalTarea);
}

// Modal 3: Subir Material Didáctico (Bulk Upload)
const botonesSubirMaterial = document.querySelectorAll('.btn-subir-material');
const modalMaterial = document.getElementById('modalMaterial');
const formSubirMaterial = document.getElementById('formSubirMaterial');
const btnCerrarModalMaterial = document.getElementById('btnCerrarModalMaterial');
const inputArchivoMaterial = document.getElementById('archivo_material');
const labelTextoArchivosMaterial = document.getElementById('labelTextoArchivosMaterial');

if (modalMaterial && formSubirMaterial && btnCerrarModalMaterial) {
    if (inputArchivoMaterial && labelTextoArchivosMaterial) {
        inputArchivoMaterial.addEventListener('change', () => {
            const cantidad = inputArchivoMaterial.files ? inputArchivoMaterial.files.length : 0;
            if (cantidad === 0) {
                labelTextoArchivosMaterial.textContent = 'Seleccionar archivos de apoyo';
            } else if (cantidad === 1) {
                labelTextoArchivosMaterial.textContent = inputArchivoMaterial.files[0].name;
            } else {
                labelTextoArchivosMaterial.textContent = cantidad + ' archivos seleccionados';
            }
        });
    }

    botonesSubirMaterial.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idActividad = btn.getAttribute('data-id-actividad') || '';
            formSubirMaterial.reset();
            window.limpiarErroresFormularioPle?.(formSubirMaterial);
            if (labelTextoArchivosMaterial) {
                labelTextoArchivosMaterial.textContent = 'Seleccionar archivos de apoyo';
            }
            formSubirMaterial.action =
                '../../ple_backend/controladores/MaterialControlador.php?id_actividad=' +
                encodeURIComponent(idActividad);
            modalMaterial.classList.add('active');
        });
    });

    btnCerrarModalMaterial.addEventListener('click', () => {
        modalMaterial.classList.remove('active');
        formSubirMaterial.reset();
        window.limpiarErroresFormularioPle?.(formSubirMaterial);
        if (labelTextoArchivosMaterial) {
            labelTextoArchivosMaterial.textContent = 'Seleccionar archivos de apoyo';
        }
    });
    configurarCierreOverlay(modalMaterial);
}

// Modal 4: Editar Tema
const botonesEditarTema = document.querySelectorAll('.btn-editar-tema');
const modalEditarTema = document.getElementById('modalEditarTema');
const formEditarTema = document.getElementById('formEditarTema');
const btnCerrarModalEditarTema = document.getElementById('btnCerrarModalEditarTema');
const inputEditTituloTema = document.getElementById('edit_titulo_tema');
const inputEditDescTema = document.getElementById('edit_descripcion_tema');
const inputEditOrdenTema = document.getElementById('edit_orden_tema');

if (modalEditarTema && formEditarTema && btnCerrarModalEditarTema) {
    botonesEditarTema.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idTema = btn.getAttribute('data-id') || '';
            window.limpiarErroresFormularioPle?.(formEditarTema);
            formEditarTema.action =
                '../../ple_backend/controladores/TemaControlador.php?accion=editar&id_tema=' +
                encodeURIComponent(idTema);
            if (inputEditTituloTema) inputEditTituloTema.value = btn.getAttribute('data-titulo') || '';
            if (inputEditDescTema) inputEditDescTema.value = btn.getAttribute('data-descripcion') || '';
            if (inputEditOrdenTema) inputEditOrdenTema.value = btn.getAttribute('data-orden') || '1';
            modalEditarTema.classList.add('active');
        });
    });

    btnCerrarModalEditarTema.addEventListener('click', () => {
        window.limpiarErroresFormularioPle?.(formEditarTema);
        modalEditarTema.classList.remove('active');
    });
    configurarCierreOverlay(modalEditarTema);
}

// Modal 5: Editar Tarea
const botonesEditarTarea = document.querySelectorAll('.btn-editar-tarea');
const modalEditarTarea = document.getElementById('modalEditarTarea');
const formEditarTarea = document.getElementById('formEditarTarea');
const btnCerrarModalEditarTarea = document.getElementById('btnCerrarModalEditarTarea');
const inputEditTituloTarea = document.getElementById('edit_titulo_tarea');
const inputEditDescTarea = document.getElementById('edit_descripcion_tarea');
const inputEditFechaLimite = document.getElementById('edit_fecha_limite');
const inputEditPonderacion = document.getElementById('edit_ponderacion');
const chkEditPermiteTardia = document.getElementById('edit_permite_entrega_tardia');
const infoEditPonderacionTarea = document.getElementById('infoEditPonderacionTarea');

if (modalEditarTarea && formEditarTarea && btnCerrarModalEditarTarea) {
    botonesEditarTarea.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idActividad = btn.getAttribute('data-id') || '';
            const ponderacionPropia = parseFloat(btn.getAttribute('data-ponderacion-propia') || '0') || 0;
            const ponderacionTotal = parseFloat(btn.getAttribute('data-ponderacion-total') || '0') || 0;
            const disponibleEdicionTarea = Math.max(0, 100 - (ponderacionTotal - ponderacionPropia));
            const permiteTardia = btn.getAttribute('data-permite-tardia') === '1';

            window.limpiarErroresFormularioPle?.(formEditarTarea);

            if (infoEditPonderacionTarea) {
                infoEditPonderacionTarea.textContent =
                    'Ponderación actual de la unidad: ' + ponderacionTotal +
                    '% (Disponible para esta tarea: ' + disponibleEdicionTarea + '%)';
            }

            formEditarTarea.action =
                '../../ple_backend/controladores/ActividadControlador.php?accion=editar&id_actividad=' +
                encodeURIComponent(idActividad);
            if (inputEditTituloTarea) inputEditTituloTarea.value = btn.getAttribute('data-titulo') || '';
            if (inputEditDescTarea) inputEditDescTarea.value = btn.getAttribute('data-descripcion') || '';
            const fechaExistenteRaw = (btn.getAttribute('data-fecha-limite') || '').replace('T', ' ').trim();
            if (fpEditarTarea) {
                if (fechaExistenteRaw !== '') {
                    fpEditarTarea.setDate(fechaExistenteRaw, true, 'Y-m-d H:i');
                } else {
                    fpEditarTarea.clear();
                }
            } else if (inputEditFechaLimite) {
                inputEditFechaLimite.value = fechaExistenteRaw;
            }
            if (inputEditPonderacion) {
                inputEditPonderacion.value = btn.getAttribute('data-ponderacion') || '15';
                inputEditPonderacion.setAttribute('data-disponible', String(disponibleEdicionTarea));
            }
            if (chkEditPermiteTardia) {
                chkEditPermiteTardia.checked = permiteTardia;
            }
            modalEditarTarea.classList.add('active');
        });
    });

    btnCerrarModalEditarTarea.addEventListener('click', () => {
        window.limpiarErroresFormularioPle?.(formEditarTarea);
        modalEditarTarea.classList.remove('active');
    });
    configurarCierreOverlay(modalEditarTarea);
}

// Modal 6: Confirmación de Eliminación Lógica
const botonesEliminarElemento = document.querySelectorAll('.btn-eliminar-elemento');
const modalConfirmarEliminar = document.getElementById('modalConfirmarEliminar');
const formConfirmarEliminar = document.getElementById('formConfirmarEliminar');
const btnCancelarEliminar = document.getElementById('btnCancelarEliminar');

if (modalConfirmarEliminar && formConfirmarEliminar && btnCancelarEliminar) {
    botonesEliminarElemento.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idElemento = btn.getAttribute('data-id') || '';
            const tipo = btn.getAttribute('data-tipo') || '';

            if (tipo === 'tema') {
                formConfirmarEliminar.action =
                    '../../ple_backend/controladores/TemaControlador.php?accion=eliminar&id_tema=' +
                    encodeURIComponent(idElemento);
            } else if (tipo === 'actividad') {
                formConfirmarEliminar.action =
                    '../../ple_backend/controladores/ActividadControlador.php?accion=eliminar&id_actividad=' +
                    encodeURIComponent(idElemento);
            } else if (tipo === 'material') {
                const idMaterial = btn.getAttribute('data-material-id') || idElemento;
                formConfirmarEliminar.action =
                    '../../ple_backend/controladores/MaterialControlador.php?accion=eliminar&id_material=' +
                    encodeURIComponent(idMaterial);
            }

            modalConfirmarEliminar.classList.add('active');
        });
    });

    btnCancelarEliminar.addEventListener('click', () => modalConfirmarEliminar.classList.remove('active'));
    configurarCierreOverlay(modalConfirmarEliminar);
}

// Modal: Editar Material Didáctico (Split View)
const botonesEditarMaterial = document.querySelectorAll('.btn-editar-material');
const modalEditarMaterial = document.getElementById('modalEditarMaterial');
const formEditarMaterial = document.getElementById('formEditarMaterial');
const btnCerrarModalEditarMaterial = document.getElementById('btnCerrarModalEditarMaterial');
const inputEditNombreMaterial = document.getElementById('edit_nombre_material');
const inputEditComentarioMaterial = document.getElementById('edit_comentario_material');
const iframePreviewMaterial = document.getElementById('iframePreviewMaterial');
const boxDescargaMaterial = document.getElementById('boxDescargaMaterial');
const msgDescargaMaterial = document.getElementById('msgDescargaMaterial');
const btnDescargarArchivoMaterial = document.getElementById('btnDescargarArchivoMaterial');

if (modalEditarMaterial && formEditarMaterial && btnCerrarModalEditarMaterial) {
    function configurarVisorMaterial(archivoRuta) {
        const ruta = (archivoRuta || '').trim();
        const tieneArchivo = ruta !== '' && ruta !== '../../' && ruta !== '#' && ruta !== 'about:blank';
        const esPrevisualizable = tieneArchivo && /\.(pdf|png|jpe?g|gif|webp|txt)$/i.test(ruta);

        if (esPrevisualizable) {
            if (boxDescargaMaterial) boxDescargaMaterial.style.display = 'none';
            if (iframePreviewMaterial) {
                iframePreviewMaterial.style.display = 'block';
                iframePreviewMaterial.src = ruta;
            }
        } else if (tieneArchivo) {
            if (iframePreviewMaterial) {
                iframePreviewMaterial.style.display = 'none';
                iframePreviewMaterial.src = 'about:blank';
            }
            if (boxDescargaMaterial) {
                boxDescargaMaterial.style.display = 'flex';
                if (msgDescargaMaterial) {
                    msgDescargaMaterial.textContent =
                        'Formato de descarga directa (no previsualizable en navegador)';
                }
                if (btnDescargarArchivoMaterial) {
                    btnDescargarArchivoMaterial.style.display = 'inline-flex';
                    btnDescargarArchivoMaterial.href = ruta;
                }
            }
        } else {
            if (iframePreviewMaterial) {
                iframePreviewMaterial.style.display = 'none';
                iframePreviewMaterial.src = 'about:blank';
            }
            if (boxDescargaMaterial) {
                boxDescargaMaterial.style.display = 'flex';
                if (msgDescargaMaterial) {
                    msgDescargaMaterial.textContent = 'No se encontró un archivo válido para previsualizar.';
                }
                if (btnDescargarArchivoMaterial) {
                    btnDescargarArchivoMaterial.style.display = 'none';
                    btnDescargarArchivoMaterial.href = '#';
                }
            }
        }
    }

    function cerrarModalEditarMaterial() {
        modalEditarMaterial.classList.remove('active');
        if (iframePreviewMaterial) {
            iframePreviewMaterial.style.display = 'none';
            iframePreviewMaterial.src = 'about:blank';
        }
        if (boxDescargaMaterial) {
            boxDescargaMaterial.style.display = 'none';
        }
    }

    botonesEditarMaterial.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idMaterial = btn.getAttribute('data-material-id') || '';
            const archivoRuta = btn.getAttribute('data-archivo-ruta') || '';

            formEditarMaterial.action =
                '../../ple_backend/controladores/MaterialControlador.php?accion=editar&id_material=' +
                encodeURIComponent(idMaterial);

            if (inputEditNombreMaterial) {
                inputEditNombreMaterial.value = btn.getAttribute('data-nombre') || '';
            }
            if (inputEditComentarioMaterial) {
                inputEditComentarioMaterial.value = btn.getAttribute('data-comentario') || '';
            }

            configurarVisorMaterial(archivoRuta);
            modalEditarMaterial.classList.add('active');
        });
    });

    btnCerrarModalEditarMaterial.addEventListener('click', cerrarModalEditarMaterial);
    modalEditarMaterial.addEventListener('click', (e) => {
        if (e.target === modalEditarMaterial) {
            cerrarModalEditarMaterial();
        }
    });
}

// Modal 7: Clonar Temario
const btnClonarTemario = document.getElementById('btnClonarTemario');
const modalClonarTemario = document.getElementById('modalClonarTemario');
const botonesCerrarClonar = document.querySelectorAll('.btn-cerrar-clonar');

if (btnClonarTemario && modalClonarTemario) {
    btnClonarTemario.addEventListener('click', () => modalClonarTemario.classList.add('active'));
    botonesCerrarClonar.forEach((btn) => {
        btn.addEventListener('click', () => modalClonarTemario.classList.remove('active'));
    });
    configurarCierreOverlay(modalClonarTemario);
}

// Modal 7.1: Ver Temas Desactivados
const btnTemasDesactivados = document.getElementById('btnTemasDesactivados');
const modalTemasDesactivados = document.getElementById('modalTemasDesactivados');
const btnCerrarTemasDesactivados = document.getElementById('btnCerrarTemasDesactivados');

if (btnTemasDesactivados && modalTemasDesactivados && btnCerrarTemasDesactivados) {
    btnTemasDesactivados.addEventListener('click', () => modalTemasDesactivados.classList.add('active'));
    btnCerrarTemasDesactivados.addEventListener('click', () => modalTemasDesactivados.classList.remove('active'));
    configurarCierreOverlay(modalTemasDesactivados);
}

// Modal 7.2: Ver Tareas Desactivadas por Unidad
const botonesVerTareasInactivas = document.querySelectorAll('[data-action="ver-tareas-inactivas"]');
const modalTareasDesactivadas = document.getElementById('modalTareasDesactivadas');
const btnCerrarTareasDesactivadas = document.getElementById('btnCerrarTareasDesactivadas');
const listasTareasInactivasUnidad = document.querySelectorAll('.ple-lista-tareas-inactivas-unidad');

if (modalTareasDesactivadas && btnCerrarTareasDesactivadas) {
    botonesVerTareasInactivas.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const idTema = btn.getAttribute('data-id-tema') || '';
            listasTareasInactivasUnidad.forEach((lista) => {
                lista.style.display = lista.getAttribute('data-tema-id') === idTema ? '' : 'none';
            });
            modalTareasDesactivadas.classList.add('active');
        });
    });

    btnCerrarTareasDesactivadas.addEventListener('click', () => modalTareasDesactivadas.classList.remove('active'));
    configurarCierreOverlay(modalTareasDesactivadas);
}

// =========================================================================
// 3. Navegación de Pestañas ("Trabajo de clase" / "Por Calificar" / "Calificados") y FAB Móvil
// =========================================================================
const botonesTab = document.querySelectorAll('.ple-tab-btn');
const panelesTab = document.querySelectorAll('.ple-tab-panel');
const accionesTrabajoClase = document.getElementById('accionesTrabajoClase');
const fabTrabajoClase = document.getElementById('fabTrabajoClase');
const btnFabTrabajoClase = document.getElementById('btnFabTrabajoClase');

function cerrarMenuFabTrabajoClase() {
    if (!fabTrabajoClase || !btnFabTrabajoClase) return;
    fabTrabajoClase.classList.remove('open');
    btnFabTrabajoClase.setAttribute('aria-expanded', 'false');
}

if (fabTrabajoClase && btnFabTrabajoClase) {
    btnFabTrabajoClase.addEventListener('click', (e) => {
        e.stopPropagation();
        const abierto = fabTrabajoClase.classList.toggle('open');
        btnFabTrabajoClase.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    });

    fabTrabajoClase.addEventListener('click', (e) => {
        const opcionFab = e.target.closest('.ple-fab-item[data-fab-trigger]');
        if (!opcionFab) return;
        e.stopPropagation();
        const idBotonOriginal = opcionFab.getAttribute('data-fab-trigger') || '';
        cerrarMenuFabTrabajoClase();
        if (idBotonOriginal) {
            const btnOriginal = document.getElementById(idBotonOriginal);
            if (btnOriginal) {
                btnOriginal.click();
            }
        }
    });

    document.addEventListener('click', (e) => {
        if (fabTrabajoClase.classList.contains('open') && !fabTrabajoClase.contains(e.target)) {
            cerrarMenuFabTrabajoClase();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && fabTrabajoClase.classList.contains('open')) {
            cerrarMenuFabTrabajoClase();
        }
    });
}

botonesTab.forEach((tabBtn) => {
    tabBtn.addEventListener('click', () => {
        const targetId = tabBtn.getAttribute('data-tab-target') || '';

        botonesTab.forEach((b) => b.classList.remove('active'));
        panelesTab.forEach((p) => p.classList.remove('active'));

        tabBtn.classList.add('active');
        const panelDestino = document.getElementById(targetId);
        if (panelDestino) {
            panelDestino.classList.add('active');
        }

        const esTrabajoClase = targetId === 'seccionTrabajoClase';

        if (accionesTrabajoClase) {
            accionesTrabajoClase.style.display = esTrabajoClase ? '' : 'none';
        }

        if (fabTrabajoClase) {
            cerrarMenuFabTrabajoClase();
            fabTrabajoClase.classList.toggle('is-hidden-tab', !esTrabajoClase);
        }
    });
});

// =========================================================================
// 4. Modal de Calificación (#modalCalificar)
// =========================================================================
const botonesRevisarEntrega = document.querySelectorAll('.btn-revisar-entrega');
const modalCalificar = document.getElementById('modalCalificar');
const formCalificarEntrega = document.getElementById('formCalificarEntrega');
const btnCerrarModalCalificar = document.getElementById('btnCerrarModalCalificar');
const calificarTituloActividad = document.getElementById('calificarTituloActividad');
const calificarNombreAlumno = document.getElementById('calificarNombreAlumno');
const calificarBadgeEstado = document.getElementById('calificarBadgeEstado');
const iframePreviewEntrega = document.getElementById('iframePreviewEntrega');
const boxDescargaEntrega = document.getElementById('boxDescargaEntrega');
const msgDescargaEntrega = document.getElementById('msgDescargaEntrega');
const btnDescargarArchivoEntrega = document.getElementById('btnDescargarArchivoEntrega');
const inputNotaCalificacion = document.getElementById('nota_calificacion');
const inputComentarioCalificacion = document.getElementById('comentario_calificacion');

if (modalCalificar && formCalificarEntrega && btnCerrarModalCalificar) {
    function configurarVisorEntrega(archivoRuta) {
        const ruta = (archivoRuta || '').trim();
        const tieneArchivo = ruta !== '' && ruta !== '../../' && ruta !== '#' && ruta !== 'about:blank';
        const esPrevisualizable = tieneArchivo && /\.(pdf|png|jpe?g|gif|webp|txt)$/i.test(ruta);

        if (esPrevisualizable) {
            if (boxDescargaEntrega) boxDescargaEntrega.style.display = 'none';
            if (iframePreviewEntrega) {
                iframePreviewEntrega.style.display = 'block';
                iframePreviewEntrega.src = ruta;
            }
        } else if (tieneArchivo) {
            if (iframePreviewEntrega) {
                iframePreviewEntrega.style.display = 'none';
                iframePreviewEntrega.src = 'about:blank';
            }
            if (boxDescargaEntrega) {
                boxDescargaEntrega.style.display = 'flex';
                if (msgDescargaEntrega) {
                    msgDescargaEntrega.textContent = 'Archivo comprimido (ZIP) o formato de descarga directa';
                }
                if (btnDescargarArchivoEntrega) {
                    btnDescargarArchivoEntrega.style.display = 'inline-flex';
                    btnDescargarArchivoEntrega.href = ruta;
                }
            }
        } else {
            if (iframePreviewEntrega) {
                iframePreviewEntrega.style.display = 'none';
                iframePreviewEntrega.src = 'about:blank';
            }
            if (boxDescargaEntrega) {
                boxDescargaEntrega.style.display = 'flex';
                if (msgDescargaEntrega) {
                    msgDescargaEntrega.textContent = 'El alumno no adjuntó un archivo válido para previsualizar.';
                }
                if (btnDescargarArchivoEntrega) {
                    btnDescargarArchivoEntrega.style.display = 'none';
                    btnDescargarArchivoEntrega.href = '#';
                }
            }
        }
    }

    function cerrarModalCalificar() {
        modalCalificar.classList.remove('active');
        if (iframePreviewEntrega) {
            iframePreviewEntrega.style.display = 'none';
            iframePreviewEntrega.src = 'about:blank';
        }
        if (boxDescargaEntrega) {
            boxDescargaEntrega.style.display = 'none';
        }
    }

    botonesRevisarEntrega.forEach((btn) => {
        btn.addEventListener('click', () => {
            const entregaId = btn.getAttribute('data-entrega-id') || '';
            const alumnoNombre = btn.getAttribute('data-alumno') || '';
            const actividadTitulo = btn.getAttribute('data-actividad') || 'Revisar Entrega';
            const archivoRuta = btn.getAttribute('data-archivo-ruta') || '';
            const esTardio = btn.getAttribute('data-tardio') === '1';

            formCalificarEntrega.action =
                '../../ple_backend/controladores/CalificacionControlador.php?accion=asentar&id_entrega=' +
                encodeURIComponent(entregaId);

            if (calificarTituloActividad) calificarTituloActividad.textContent = actividadTitulo;
            if (calificarNombreAlumno) calificarNombreAlumno.textContent = alumnoNombre;

            if (calificarBadgeEstado) {
                calificarBadgeEstado.textContent = esTardio ? 'Con retraso' : 'En tiempo';
                calificarBadgeEstado.className = 'ple-badge-entrega ' + (esTardio ? 'con-retraso' : 'en-tiempo');
            }

            configurarVisorEntrega(archivoRuta);

            if (inputNotaCalificacion) inputNotaCalificacion.value = '';
            if (inputComentarioCalificacion) inputComentarioCalificacion.value = '';

            const btnSubmitCalificar = formCalificarEntrega.querySelector('button[type="submit"]');
            if (btnSubmitCalificar) {
                btnSubmitCalificar.textContent = 'Asentar Calificación';
            }

            modalCalificar.classList.add('active');
        });
    });

    const botonesEditarNota = document.querySelectorAll('.btn-editar-nota');
    botonesEditarNota.forEach((btn) => {
        btn.addEventListener('click', () => {
            const calificacionId = btn.getAttribute('data-calificacion-id') || '';
            const entregaId = btn.getAttribute('data-entrega-id') || '';
            const nota = btn.getAttribute('data-nota') || '';
            const comentario = btn.getAttribute('data-comentario') || '';
            const alumnoNombre = btn.getAttribute('data-alumno') || '';
            const actividadTitulo = btn.getAttribute('data-actividad') || 'Revisar Entrega';
            const archivoRuta = btn.getAttribute('data-archivo-ruta') || '';
            const esTardio = btn.getAttribute('data-tardio') === '1';

            formCalificarEntrega.action =
                '../../ple_backend/controladores/CalificacionControlador.php?accion=asentar&id_entrega=' +
                encodeURIComponent(entregaId) +
                '&id_calificacion=' +
                encodeURIComponent(calificacionId);

            if (calificarTituloActividad) {
                calificarTituloActividad.textContent = 'Editar Calificación — ' + actividadTitulo;
            }
            if (calificarNombreAlumno) {
                calificarNombreAlumno.textContent = alumnoNombre;
            }

            if (calificarBadgeEstado) {
                calificarBadgeEstado.textContent = esTardio ? 'Con retraso' : 'En tiempo';
                calificarBadgeEstado.className = 'ple-badge-entrega ' + (esTardio ? 'con-retraso' : 'en-tiempo');
            }

            configurarVisorEntrega(archivoRuta);

            if (inputNotaCalificacion) inputNotaCalificacion.value = nota;
            if (inputComentarioCalificacion) inputComentarioCalificacion.value = comentario;

            const btnSubmitCalificar = formCalificarEntrega.querySelector('button[type="submit"]');
            if (btnSubmitCalificar) {
                btnSubmitCalificar.textContent = 'Actualizar Calificación';
            }

            modalCalificar.classList.add('active');
        });
    });

    btnCerrarModalCalificar.addEventListener('click', cerrarModalCalificar);
    modalCalificar.addEventListener('click', (e) => {
        if (e.target === modalCalificar) {
            cerrarModalCalificar();
        }
    });
}

// =========================================================================
// 5. Pills de Filtro ("Ver Evaluados" / "Ver Sin Entregar") y Prórrogas por Lote
// =========================================================================
const botonesFiltroCalificados = document.querySelectorAll('.btn-filtro-calificados');

botonesFiltroCalificados.forEach((btnFiltro) => {
    btnFiltro.addEventListener('click', () => {
        const idTarea = btnFiltro.getAttribute('data-target-tarea') || '';
        const vistaSeleccionada = btnFiltro.getAttribute('data-filtro') || 'evaluados';
        const contenedorTarea = btnFiltro.closest('[data-tarea-box="' + idTarea + '"]') || document;

        const pillsHermanas = contenedorTarea.querySelectorAll('.btn-filtro-calificados[data-target-tarea="' + idTarea + '"]');
        pillsHermanas.forEach((pill) => {
            const esActiva = pill === btnFiltro;
            pill.classList.toggle('active', esActiva);
            pill.classList.toggle('ple-btn-aula', esActiva);
            pill.classList.toggle('ple-btn-secundario', !esActiva);
        });

        const panelesVista = contenedorTarea.querySelectorAll('.panel-vista-calificados[data-tarea-id="' + idTarea + '"]');
        panelesVista.forEach((panel) => {
            panel.style.display = panel.getAttribute('data-vista') === vistaSeleccionada ? '' : 'none';
        });
    });
});

// Selección múltiple con checkboxes para Prórrogas por Lote
function actualizarEstadoSeleccionLote(idTarea) {
    const checkboxesTarea = Array.from(document.querySelectorAll('.chk-alumno-prorroga[data-tarea-id="' + idTarea + '"]'));
    const seleccionados = checkboxesTarea.filter((chk) => chk.checked);
    const total = checkboxesTarea.length;
    const cantidad = seleccionados.length;

    const chkMaestro = document.querySelector('.chk-maestro-prorroga[data-tarea-id="' + idTarea + '"]');
    if (chkMaestro) {
        chkMaestro.checked = total > 0 && cantidad === total;
        chkMaestro.indeterminate = cantidad > 0 && cantidad < total;
    }

    const spanContador = document.querySelector('.contador-seleccionados-lote[data-contador-tarea="' + idTarea + '"]');
    if (spanContador) {
        spanContador.textContent = String(cantidad);
    }

    const btnLote = document.querySelector('.btn-prorroga-lote[data-tarea-id="' + idTarea + '"]');
    if (btnLote) {
        btnLote.disabled = cantidad === 0;
        btnLote.style.opacity = cantidad === 0 ? '0.5' : '1';
        btnLote.style.cursor = cantidad === 0 ? 'not-allowed' : 'pointer';
    }
}

document.querySelectorAll('.chk-maestro-prorroga').forEach((chkMaestro) => {
    chkMaestro.addEventListener('change', () => {
        const idTarea = chkMaestro.getAttribute('data-tarea-id') || '';
        const marcarTodos = chkMaestro.checked;
        document.querySelectorAll('.chk-alumno-prorroga[data-tarea-id="' + idTarea + '"]').forEach((chk) => {
            chk.checked = marcarTodos;
        });
        actualizarEstadoSeleccionLote(idTarea);
    });
});

document.querySelectorAll('.chk-alumno-prorroga').forEach((chkAlumno) => {
    chkAlumno.addEventListener('change', () => {
        const idTarea = chkAlumno.getAttribute('data-tarea-id') || '';
        actualizarEstadoSeleccionLote(idTarea);
    });
});

const botonesProrrogaLote = document.querySelectorAll('.btn-prorroga-lote');
const modalExtenderTiempo = document.getElementById('modalExtenderTiempo');
const formExtenderTiempo = document.getElementById('formExtenderTiempo');
const btnCerrarModalExtender = document.getElementById('btnCerrarModalExtender');
const extenderNombreAlumno = document.getElementById('extenderNombreAlumno');
const extenderTituloTarea = document.getElementById('extenderTituloTarea');
const extenderResumenAlumnos = document.getElementById('extenderResumenAlumnos');
const contenedorMatriculasLote = document.getElementById('contenedorMatriculasLote');
const inputNuevaFechaLimite = document.getElementById('nueva_fecha_limite');

if (modalExtenderTiempo && formExtenderTiempo && btnCerrarModalExtender) {
    function abrirModalProrrogaLote(idTarea, tituloTarea, listaAlumnos, fechaSugerida) {
        if (!idTarea || !Array.isArray(listaAlumnos) || listaAlumnos.length === 0) return;

        window.limpiarErroresFormularioPle?.(formExtenderTiempo);

        if (extenderTituloTarea) {
            extenderTituloTarea.textContent = tituloTarea;
        }

        if (extenderNombreAlumno) {
            extenderNombreAlumno.textContent = listaAlumnos.length === 1
                ? (listaAlumnos[0].nombre + ' (' + listaAlumnos[0].matricula + ')')
                : (listaAlumnos.length + ' alumnos seleccionados');
        }

        if (extenderResumenAlumnos) {
            extenderResumenAlumnos.textContent = listaAlumnos.length > 1
                ? listaAlumnos.map((a) => a.nombre + ' (' + a.matricula + ')').join(' • ')
                : '';
        }

        if (contenedorMatriculasLote) {
            contenedorMatriculasLote.innerHTML = '';
            listaAlumnos.forEach((alumno) => {
                const chkOculto = document.createElement('input');
                chkOculto.type = 'checkbox';
                chkOculto.name = 'matriculas[]';
                chkOculto.value = alumno.matricula;
                chkOculto.checked = true;
                contenedorMatriculasLote.appendChild(chkOculto);
            });
        }

        const fechaNormalizada = (fechaSugerida || '').replace('T', ' ').trim();
        if (fpExtenderTiempo) {
            if (fechaNormalizada !== '') {
                fpExtenderTiempo.setDate(fechaNormalizada, true, 'Y-m-d H:i');
            } else {
                fpExtenderTiempo.clear();
            }
        } else if (inputNuevaFechaLimite) {
            inputNuevaFechaLimite.value = fechaNormalizada;
        }

        formExtenderTiempo.action =
            '../../ple_backend/controladores/EntregaControlador.php?accion=otorgar_prorroga_lote&id_actividad=' +
            encodeURIComponent(idTarea);

        modalExtenderTiempo.classList.add('active');
    }

    // Apertura por lote desde el botón superior "Otorgar prórroga a seleccionados (N)"
    botonesProrrogaLote.forEach((btnLote) => {
        btnLote.addEventListener('click', () => {
            const idTarea = btnLote.getAttribute('data-tarea-id') || '';
            const tituloTarea = btnLote.getAttribute('data-tarea-titulo') || '';
            const fechaBase = btnLote.getAttribute('data-fecha-base') || '';

            const checkboxesMarcados = Array.from(
                document.querySelectorAll('.chk-alumno-prorroga[data-tarea-id="' + idTarea + '"]:checked')
            );

            const seleccionados = checkboxesMarcados.map((chk) => ({
                matricula: chk.getAttribute('data-matricula') || chk.value || '',
                nombre: chk.getAttribute('data-alumno') || 'Alumno',
                fechaActual: chk.getAttribute('data-fecha-actual') || ''
            })).filter((item) => item.matricula !== '');

            const fechaInicialModal = (seleccionados.length === 1 && seleccionados[0].fechaActual !== '')
                ? seleccionados[0].fechaActual
                : fechaBase;

            abrirModalProrrogaLote(idTarea, tituloTarea, seleccionados, fechaInicialModal);
        });
    });

    btnCerrarModalExtender.addEventListener('click', () => {
        window.limpiarErroresFormularioPle?.(formExtenderTiempo);
        modalExtenderTiempo.classList.remove('active');
    });
    configurarCierreOverlay(modalExtenderTiempo);
}

// Si la URL incluye ?tab=calificados (retorno tras otorgar prórroga por lote), activar pestaña "Calificados"
(function activarTabDesdeUrl() {
    const params = new URLSearchParams(window.location.search);
    if (params.get('tab') === 'calificados') {
        const btnTabCalificados = document.querySelector('.ple-tab-btn[data-tab-target="seccionCalificados"]');
        if (btnTabCalificados) {
            btnTabCalificados.click();
        }
    }
})();
</script>
