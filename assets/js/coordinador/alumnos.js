/**
 * alumnos.js - ASISTENCIA QR
 * Módulo de Alumnos (Coordinador) - Etapa 1
 *
 * Control de modales accesibles, filtrado dinámico en cliente y sincronización de exportaciones.
 */

document.addEventListener('DOMContentLoaded', function () {
    // -------------------------------------------------------------
    // 1. Elementos del DOM
    // -------------------------------------------------------------
    const inputBusqueda = document.getElementById('inputBusqueda');
    const selectFiltroCarrera = document.getElementById('selectFiltroCarrera');
    const selectFiltroEstado = document.getElementById('selectFiltroEstado');
    const btnLimpiarFiltros = document.getElementById('btnLimpiarFiltros');
    // Botones de exportación
    const btnExportarCsv = document.getElementById('btnExportarCsv');
    const btnExportarXlsx = document.getElementById('btnExportarXlsx');
    const btnExportarPdf = document.getElementById('btnExportarPdf');

    // Modales
    const modalCrear = document.getElementById('modalCrearAlumno');
    const modalEditar = document.getElementById('modalEditarAlumno');
    const modalToggle = document.getElementById('modalToggleEstadoAlumno');
    const modalBaja = document.getElementById('modalBajaAlumno');

    const btnAbrirCrear = document.getElementById('btnAbrirModalCrear');

    // Formularios
    const formCrear = document.getElementById('formCrearAlumno');
    const formEditar = document.getElementById('formEditarAlumno');
    const formToggle = document.getElementById('formToggleEstadoAlumno');
    const formBaja = document.getElementById('formBajaAlumno');

    if (window.ValidacionQR) {
        if (formCrear) window.ValidacionQR.vincular(formCrear);
        if (formEditar) window.ValidacionQR.vincular(formEditar);
    }

    // -------------------------------------------------------------
    // 2. Control de Modales Accesibles
    // -------------------------------------------------------------
    function abrirModal(modal) {
        if (!modal) return;
        const formInterno = modal.querySelector('form');
        if (formInterno && window.ValidacionQR) {
            window.ValidacionQR.limpiarErroresFormulario(formInterno);
        }
        modal.classList.add('activo');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        // Foco al primer input editable o botón
        const primerInput = modal.querySelector('input:not([type="hidden"]):not([readonly]):not([disabled]), select:not([disabled]), button:not([disabled])');
        if (primerInput) {
            setTimeout(() => primerInput.focus(), 50);
        }
    }

    function cerrarModal(modal) {
        if (!modal) return;
        const formInterno = modal.querySelector('form');
        if (formInterno && window.ValidacionQR) {
            window.ValidacionQR.limpiarErroresFormulario(formInterno);
        }
        modal.classList.remove('activo');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    // Cerrar con botones data-dismiss / data-cerrar-modal
    document.querySelectorAll('[data-cerrar-modal]').forEach(btn => {
        btn.addEventListener('click', function () {
            const modal = this.closest('.modal-alumnos');
            cerrarModal(modal);
        });
    });

    // Cerrar al hacer clic en el backdrop / overlay exterior
    document.querySelectorAll('.modal-alumnos').forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === this) {
                cerrarModal(this);
            }
        });
    });

    // Cerrar con tecla ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modalAbierto = document.querySelector('.modal-alumnos.activo');
            if (modalAbierto) {
                cerrarModal(modalAbierto);
            }
        }
    });

    // Abrir modal de creación
    if (btnAbrirCrear) {
        btnAbrirCrear.addEventListener('click', function () {
            abrirModal(modalCrear);
        });
    }

    // -------------------------------------------------------------
    // 3. Delegación de Eventos para Modales de Fila (Persisten en búsquedas dinámicas)
    // -------------------------------------------------------------
    document.addEventListener('click', function (e) {
        // 3.1. Editar Alumno
        const btnEditar = e.target.closest('.btn-editar-alumno');
        if (btnEditar) {
            const matricula = btnEditar.getAttribute('data-matricula') || '';
            const nombre = btnEditar.getAttribute('data-nombre') || '';
            const apPaterno = btnEditar.getAttribute('data-ap-paterno') || '';
            const apMaterno = btnEditar.getAttribute('data-ap-materno') || '';
            const correo = btnEditar.getAttribute('data-correo') || '';
            const telefono = btnEditar.getAttribute('data-telefono') || '';
            const idCarrera = btnEditar.getAttribute('data-carrera') || '';
            const semestre = btnEditar.getAttribute('data-semestre') || '1';
            const grupo = btnEditar.getAttribute('data-grupo') || '';
            const sede = btnEditar.getAttribute('data-sede') || 'Presencial';

            if (formEditar) {
                const inputMatricula = formEditar.querySelector('#edit_matricula');
                const textMatriculaBadge = formEditar.querySelector('#edit_matricula_badge');
                const inputNombre = formEditar.querySelector('#edit_nombre');
                const inputApPaterno = formEditar.querySelector('#edit_apellido_paterno');
                const inputApMaterno = formEditar.querySelector('#edit_apellido_materno');
                const inputCorreo = formEditar.querySelector('#edit_correo_institucional');
                const inputTelefono = formEditar.querySelector('#edit_telefono');
                const selectCarrera = formEditar.querySelector('#edit_id_carrera');
                const inputSemestre = formEditar.querySelector('#edit_semestre_actual');
                const inputGrupo = formEditar.querySelector('#edit_grupo_academico');
                const selectSede = formEditar.querySelector('#edit_sede_modalidad');

                if (inputMatricula) inputMatricula.value = matricula;
                if (textMatriculaBadge) textMatriculaBadge.textContent = matricula;
                if (inputNombre) inputNombre.value = nombre;
                if (inputApPaterno) inputApPaterno.value = apPaterno;
                if (inputApMaterno) inputApMaterno.value = apMaterno;
                if (inputCorreo) inputCorreo.value = correo;
                if (inputTelefono) inputTelefono.value = telefono;
                if (selectCarrera) {
                    selectCarrera.querySelectorAll('option[data-estado-carrera="Inactivo"]').forEach(opt => {
                        if (opt.value === idCarrera) {
                            opt.hidden = false;
                            opt.disabled = false;
                        } else {
                            opt.hidden = true;
                            opt.disabled = true;
                        }
                    });
                    selectCarrera.value = idCarrera;
                }
                if (inputSemestre) inputSemestre.value = semestre;
                if (inputGrupo) inputGrupo.value = grupo;
                if (selectSede) selectSede.value = sede;
            }

            abrirModal(modalEditar);
            return;
        }

        // 3.2. Toggle Estado Alumno (Activar / Desactivar)
        const btnToggle = e.target.closest('.btn-toggle-estado');
        if (btnToggle) {
            const matricula = btnToggle.getAttribute('data-matricula') || '';
            const nombreCompleto = btnToggle.getAttribute('data-nombre-completo') || '';
            const estadoActual = btnToggle.getAttribute('data-estado-actual') || 'Activo';

            if (formToggle) {
                const inputMatricula = formToggle.querySelector('#toggle_matricula');
                const btnSubmit = formToggle.querySelector('#btnSubmitToggle');
                const textoConfirmar = formToggle.querySelector('#confirmarTextoEstadoAlumno');
                const detalleBox = formToggle.querySelector('#confirmarDetalleBoxAlumno');
                const detalleTexto = formToggle.querySelector('#confirmarDetalleTextoAlumno');
                const iconoModal = document.getElementById('iconoModalToggleAlumno');
                const tituloModal = document.getElementById('textoTituloModalToggleAlumno');

                if (inputMatricula) inputMatricula.value = matricula;

                const esDesactivar = estadoActual === 'Activo';
                const accionTexto = esDesactivar ? 'desactivar' : 'activar';
                const accionCap = esDesactivar ? 'Desactivar' : 'Activar';

                if (tituloModal) {
                    tituloModal.textContent = 'Confirmar ' + accionCap + ' Alumno';
                }

                if (iconoModal) {
                    iconoModal.style.color = esDesactivar ? '#dc2626' : '#059669';
                }

                if (textoConfirmar) {
                    textoConfirmar.textContent = '';
                    textoConfirmar.appendChild(
                        document.createTextNode('¿Está seguro de que desea ' + accionTexto + ' al alumno «')
                    );
                    const strongNombre = document.createElement('strong');
                    strongNombre.textContent = nombreCompleto;
                    textoConfirmar.appendChild(strongNombre);
                    textoConfirmar.appendChild(document.createTextNode('»?'));
                }

                if (detalleBox && detalleTexto) {
                    detalleBox.className = 'confirmar-detalle-box ' + (esDesactivar ? 'warning-info' : 'success-info');
                    if (esDesactivar) {
                        detalleTexto.textContent =
                            'El alumno con matrícula ' +
                            matricula +
                            ' cambiará su estado a Inactivo y no podrá ser seleccionado en nuevas asistencias o grupos activos mientras permanezca inactivo, pero todos sus registros y asistencias históricas se conservarán intactos.';
                    } else {
                        detalleTexto.textContent =
                            'El alumno con matrícula ' +
                            matricula +
                            ' actualizará su estado a Activo y volverá a estar disponible para participar en nuevas asignaciones y asistencias escolares.';
                    }
                }

                if (btnSubmit) {
                    btnSubmit.textContent = 'Sí, ' + accionCap + ' Alumno';
                    btnSubmit.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
                }
            }

            abrirModal(modalToggle);
            return;
        }

        // 3.3. Baja de Alumno
        const btnBaja = e.target.closest('.btn-baja-alumno');
        if (btnBaja) {
            const matricula = btnBaja.getAttribute('data-matricula') || '';
            const nombreCompleto = btnBaja.getAttribute('data-nombre-completo') || '';
            const grupoIngles = btnBaja.getAttribute('data-grupo-ingles') || '';
            const tieneAsignacion = btnBaja.getAttribute('data-tiene-asignacion') === '1';

            if (formBaja) {
                const inputMatricula = formBaja.querySelector('#baja_matricula');
                const textoConfirmar = formBaja.querySelector('#confirmarTextoBajaAlumno');
                const detalleTexto = formBaja.querySelector('#confirmarDetalleTextoBaja');

                if (inputMatricula) inputMatricula.value = matricula;

                if (textoConfirmar) {
                    textoConfirmar.textContent = '';
                    textoConfirmar.appendChild(
                        document.createTextNode('¿Está seguro de que desea dar de baja al alumno «')
                    );
                    const strongNombre = document.createElement('strong');
                    strongNombre.textContent = nombreCompleto;
                    textoConfirmar.appendChild(strongNombre);
                    textoConfirmar.appendChild(document.createTextNode('»?'));
                }

                if (detalleTexto) {
                    let advertencia = '';
                    if (tieneAsignacion && grupoIngles) {
                        advertencia = 'El alumno será desvinculado de su grupo actual de inglés (' + grupoIngles + '). Si da de baja a este alumno, tendrá que volver a reinscribirlo posteriormente en el módulo de Asignaciones para que vuelva a integrarse a un grupo escolar. Todo su historial de asistencias y registros se conservará intacto.';
                    } else {
                        advertencia = 'Si da de baja a este alumno, cualquier asignación activa quedará cancelada. Para que vuelva a cursar inglés, tendrá que volver a reinscribir al alumno en el módulo de Asignaciones. Todo su historial de asistencias previas se conservará intacto.';
                    }
                    detalleTexto.textContent = advertencia;
                }
            }

            abrirModal(modalBaja);
            return;
        }
    });

    // -------------------------------------------------------------
    // 5. Búsqueda y Filtrado Asíncrono en Tiempo Real (Sin recargar la página ni perder foco)
    // -------------------------------------------------------------
    if (typeof iniciarBusquedaAutomatica === 'function') {
        iniciarBusquedaAutomatica({
            input: '#inputBusqueda',
            filtros: ['#selectFiltroCarrera', '#selectFiltroEstado'],
            btnLimpiar: '#btnLimpiarFiltros',
            selectorTbody: '#tablaAlumnos tbody',
            selectorPaginacion: '.paginacion-tabla',
            selectorFooter: '.table-footer',
            debounceMs: 300,
            paramBusqueda: 'busqueda',
            paramPagina: 'pagina'
        });
    }
});
