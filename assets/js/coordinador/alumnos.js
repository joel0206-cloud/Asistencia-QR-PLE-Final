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
    const tablaAlumnos = document.getElementById('tablaAlumnos');
    const filasAlumnos = tablaAlumnos ? tablaAlumnos.querySelectorAll('tbody tr:not(.fila-vacia)') : [];
    const filaVacia = document.getElementById('filaSinResultados');
    const badgeContadorVisible = document.getElementById('contadorFilasVisibles');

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
    // 3. Apertura y llenado de Modal Editar
    // -------------------------------------------------------------
    document.querySelectorAll('.btn-editar-alumno').forEach(btn => {
        btn.addEventListener('click', function () {
            const matricula = this.getAttribute('data-matricula') || '';
            const nombre = this.getAttribute('data-nombre') || '';
            const apPaterno = this.getAttribute('data-ap-paterno') || '';
            const apMaterno = this.getAttribute('data-ap-materno') || '';
            const correo = this.getAttribute('data-correo') || '';
            const telefono = this.getAttribute('data-telefono') || '';
            const idCarrera = this.getAttribute('data-carrera') || '';
            const semestre = this.getAttribute('data-semestre') || '1';
            const grupo = this.getAttribute('data-grupo') || '';
            const sede = this.getAttribute('data-sede') || 'Presencial';

            // Llenar campos en formEditar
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
        });
    });

    // -------------------------------------------------------------
    // 4. Apertura y llenado de Modal Toggle Estado (Estandarizado modelo Carreras)
    // -------------------------------------------------------------
    document.querySelectorAll('.btn-toggle-estado').forEach(btn => {
        btn.addEventListener('click', function () {
            const matricula = this.getAttribute('data-matricula') || '';
            const nombreCompleto = this.getAttribute('data-nombre-completo') || '';
            const estadoActual = this.getAttribute('data-estado-actual') || 'Activo';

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
        });
    });

    // -------------------------------------------------------------
    // 4.1. Apertura y llenado de Modal Baja de Alumno
    // -------------------------------------------------------------
    document.querySelectorAll('.btn-baja-alumno').forEach(btn => {
        btn.addEventListener('click', function () {
            const matricula = this.getAttribute('data-matricula') || '';
            const nombreCompleto = this.getAttribute('data-nombre-completo') || '';
            const grupoIngles = this.getAttribute('data-grupo-ingles') || '';
            const tieneAsignacion = this.getAttribute('data-tiene-asignacion') === '1';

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
        });
    });

    // -------------------------------------------------------------
    // 5. Filtrado Dinámico y Sincronización de Enlaces de Exportación
    // -------------------------------------------------------------
    function actualizarFiltros() {
        const query = (inputBusqueda ? inputBusqueda.value : '').trim().toLowerCase();
        const carreraId = selectFiltroCarrera ? selectFiltroCarrera.value : '';
        const estadoFiltro = selectFiltroEstado ? selectFiltroEstado.value : '';

        let visibles = 0;

        filasAlumnos.forEach(fila => {
            const fMatricula = (fila.getAttribute('data-matricula') || '').toLowerCase();
            const fNombre = (fila.getAttribute('data-nombre-completo') || '').toLowerCase();
            const fTelefono = (fila.getAttribute('data-telefono') || '').toLowerCase();
            const fCarrera = fila.getAttribute('data-id-carrera') || '';
            const fEstado = fila.getAttribute('data-estado') || '';

            const coincideBusqueda = query === '' || fMatricula.includes(query) || fNombre.includes(query) || fTelefono.includes(query);
            const coincideCarrera = carreraId === '' || fCarrera === carreraId;
            const coincideEstado = estadoFiltro === '' || fEstado.toLowerCase() === estadoFiltro.toLowerCase();

            if (coincideBusqueda && coincideCarrera && coincideEstado) {
                fila.style.display = '';
                visibles++;
            } else {
                fila.style.display = 'none';
            }
        });

        // Fila vacía cuando no hay coincidencias
        if (filaVacia) {
            filaVacia.style.display = (visibles === 0 && filasAlumnos.length > 0) ? '' : 'none';
        }

        // Contador visible
        if (badgeContadorVisible) {
            badgeContadorVisible.textContent = visibles;
        }

        // Actualizar parámetros en URLs de exportación
        actualizarUrlsExportacion(query, carreraId, estadoFiltro);
    }

    function actualizarUrlsExportacion(busqueda, carrera, estado) {
        const params = new URLSearchParams();
        if (busqueda) params.set('busqueda', busqueda);
        if (carrera) params.set('carrera', carrera);
        if (estado) params.set('estado', estado);

        const queryString = params.toString() ? '&' + params.toString() : '';

        if (btnExportarCsv) {
            btnExportarCsv.href = 'Index.php?exportar=csv' + queryString;
        }
        if (btnExportarXlsx) {
            btnExportarXlsx.href = 'Index.php?exportar=xlsx' + queryString;
        }
        if (btnExportarPdf) {
            btnExportarPdf.href = 'Index.php?exportar=pdf' + queryString;
        }
    }

    if (inputBusqueda) {
        inputBusqueda.addEventListener('input', actualizarFiltros);
    }
    if (selectFiltroCarrera) {
        selectFiltroCarrera.addEventListener('change', actualizarFiltros);
    }
    if (selectFiltroEstado) {
        selectFiltroEstado.addEventListener('change', actualizarFiltros);
    }

    if (btnLimpiarFiltros) {
        btnLimpiarFiltros.addEventListener('click', function (e) {
            e.preventDefault();
            if (inputBusqueda) inputBusqueda.value = '';
            if (selectFiltroCarrera) selectFiltroCarrera.value = '';
            if (selectFiltroEstado) selectFiltroEstado.value = '';
            actualizarFiltros();
        });
    }

    // Inicializar URLs con los valores cargados del servidor
    actualizarFiltros();
});
