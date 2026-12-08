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
    const selectFiltroGrupo = document.getElementById('selectFiltroGrupo');
    const selectFiltroInscripcion = document.getElementById('selectFiltroInscripcion');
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

    const btnAbrirCrear = document.getElementById('btnAbrirModalCrear');

    // Formularios
    const formCrear = document.getElementById('formCrearAlumno');
    const formEditar = document.getElementById('formEditarAlumno');
    const formToggle = document.getElementById('formToggleEstadoAlumno');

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
        if (formInterno) {
            if (modal === modalCrear) {
                formInterno.reset();
                const hiddenGpo = formInterno.querySelector('#crear_id_grupo_academico');
                if (hiddenGpo) hiddenGpo.value = '';
                const inputGpo = formInterno.querySelector('#crear_grupo_academico');
                if (inputGpo) inputGpo.value = '';
            }
            if (window.ValidacionQR) {
                window.ValidacionQR.limpiarErroresFormulario(formInterno);
            }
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

    // -------------------------------------------------------------
    // Cálculo Automático y Visual de Grupos Académicos Institucionales
    // -------------------------------------------------------------
    const gruposCatalogo = Array.isArray(window.gruposAcademicosCatalogo) ? window.gruposAcademicosCatalogo : [];

    const mapSedeLetra = {
        'Escolarizado': 'A',
        'Matías': 'E',
        'Matias': 'E',
        'Sayula': 'C'
    };

    function normalizarCodigoGrupo(codigo) {
        return String(codigo || '').replace(/\s*-\s*/g, '-').trim().toUpperCase();
    }

    function buscarGrupoEnCatalogo(idCarrera, semestre, letraSede) {
        if (!idCarrera || !semestre || !letraSede) return null;
        const sedeUpper = String(letraSede).toUpperCase();
        return gruposCatalogo.find(g =>
            parseInt(g.id_carrera, 10) === idCarrera &&
            parseInt(g.semestre, 10) === semestre &&
            String(g.sede || '').toUpperCase() === sedeUpper
        ) || null;
    }

    function sincronizarIdGrupoDesdeInput(tipo) {
        const form = tipo === 'crear' ? formCrear : formEditar;
        if (!form) return;

        const selectCarrera = form.querySelector(`#${tipo}_id_carrera`);
        const inputGrupo = form.querySelector(`#${tipo}_grupo_academico`);
        const hiddenIdGrupo = form.querySelector(`#${tipo}_id_grupo_academico`);
        if (!selectCarrera || !inputGrupo || !hiddenIdGrupo) return;

        const idCarrera = parseInt(selectCarrera.value, 10) || 0;
        const codigoNormalizado = normalizarCodigoGrupo(inputGrupo.value);
        if (!idCarrera || !codigoNormalizado) {
            hiddenIdGrupo.value = '';
            return;
        }

        const coincidencia = gruposCatalogo.find(g =>
            parseInt(g.id_carrera, 10) === idCarrera &&
            normalizarCodigoGrupo(g.codigo) === codigoNormalizado
        );
        hiddenIdGrupo.value = coincidencia ? String(coincidencia.id_grupo_academico) : '';
    }

    function calcularGrupoAcademico(tipo, idGrupoInicial = 0, grupoTextoInicial = '', esEventoCambio = false) {
        const form = tipo === 'crear' ? formCrear : formEditar;
        if (!form) return;

        const selectCarrera = form.querySelector(`#${tipo}_id_carrera`);
        const selectSemestre = form.querySelector(`#${tipo}_semestre_actual`);
        const selectModalidad = form.querySelector(`#${tipo}_sede_modalidad`);
        const inputGrupo = form.querySelector(`#${tipo}_grupo_academico`);
        const hiddenIdGrupo = form.querySelector(`#${tipo}_id_grupo_academico`);

        if (!selectCarrera || !selectSemestre || !selectModalidad || !inputGrupo || !hiddenIdGrupo) return;

        const idCarrera = parseInt(selectCarrera.value, 10) || 0;
        const semestre = parseInt(selectSemestre.value, 10) || 0;
        const modalidad = (selectModalidad.value || '').trim();
        const letraSede = mapSedeLetra[modalidad] || '';

        // Si es edición inicial y ya trae un grupo asignado, conservarlo y sincronizar ID si existe
        if (tipo === 'edit' && !esEventoCambio) {
            const grupoLimpio = (grupoTextoInicial || inputGrupo.value || '').replace(/\s*\(Dato heredado\)/gi, '').trim();
            if (grupoLimpio !== '') {
                inputGrupo.value = grupoLimpio;
                if (!idGrupoInicial) {
                    sincronizarIdGrupoDesdeInput('edit');
                }
                if (window.ValidacionQR) {
                    window.ValidacionQR.mostrarErrorCampo(inputGrupo, '');
                }
                return;
            }
        }

        // Si faltan parámetros clave
        if (!idCarrera || !semestre || !letraSede) {
            if (esEventoCambio || (tipo === 'crear' && !inputGrupo.value)) {
                inputGrupo.value = '';
            }
            hiddenIdGrupo.value = '';
            return;
        }

        const grupoEncontrado = buscarGrupoEnCatalogo(idCarrera, semestre, letraSede);
        if (grupoEncontrado) {
            hiddenIdGrupo.value = String(grupoEncontrado.id_grupo_academico);
            if (esEventoCambio || !inputGrupo.value || inputGrupo.value === '---') {
                inputGrupo.value = String(grupoEncontrado.codigo);
            }
        } else {
            hiddenIdGrupo.value = '';
            if (esEventoCambio) {
                inputGrupo.value = '';
            }
        }

        if (window.ValidacionQR && inputGrupo.value.trim() !== '') {
            window.ValidacionQR.mostrarErrorCampo(inputGrupo, '');
        }
    }

    function validarGrupoAcademicoSubmit(form, tipo) {
        const inputGrupo = form.querySelector(`#${tipo}_grupo_academico`);
        const selectCarrera = form.querySelector(`#${tipo}_id_carrera`);
        const selectSemestre = form.querySelector(`#${tipo}_semestre_actual`);
        const selectModalidad = form.querySelector(`#${tipo}_sede_modalidad`);

        if (!inputGrupo) return true;

        const val = (inputGrupo.value || '').replace(/\s*\(Dato heredado\)/gi, '').trim();
        inputGrupo.value = val;

        let mensajeError = '';
        const idCarrera = selectCarrera ? parseInt(selectCarrera.value, 10) || 0 : 0;
        const semestre = selectSemestre ? parseInt(selectSemestre.value, 10) || 0 : 0;
        const modalidad = selectModalidad ? (selectModalidad.value || '').trim() : '';

        if (!idCarrera) {
            mensajeError = 'Debe seleccionar la carrera académica.';
        } else if (!semestre) {
            mensajeError = 'Debe seleccionar el semestre del alumno.';
        } else if (!modalidad) {
            mensajeError = 'Debe seleccionar la modalidad del alumno.';
        } else if (val === '' || val === '---') {
            mensajeError = 'Debe ingresar el grupo académico del alumno.';
        } else if (val.length > 30) {
            mensajeError = 'El grupo académico no puede superar 30 caracteres.';
        }

        if (mensajeError) {
            if (window.ValidacionQR) {
                window.ValidacionQR.mostrarErrorCampo(inputGrupo, mensajeError);
            }
            inputGrupo.focus();
            return false;
        }

        if (window.ValidacionQR) {
            window.ValidacionQR.mostrarErrorCampo(inputGrupo, '');
        }
        return true;
    }

    if (formCrear) {
        ['crear_id_carrera', 'crear_semestre_actual', 'crear_sede_modalidad'].forEach(id => {
            const el = formCrear.querySelector('#' + id);
            if (el) el.addEventListener('change', () => calcularGrupoAcademico('crear', 0, '', true));
        });

        const inputGrupoCrear = formCrear.querySelector('#crear_grupo_academico');
        if (inputGrupoCrear) {
            inputGrupoCrear.addEventListener('input', () => sincronizarIdGrupoDesdeInput('crear'));
        }

        formCrear.addEventListener('submit', function (e) {
            sincronizarIdGrupoDesdeInput('crear');
            if (!validarGrupoAcademicoSubmit(formCrear, 'crear')) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });
    }

    if (formEditar) {
        ['edit_id_carrera', 'edit_semestre_actual', 'edit_sede_modalidad'].forEach(id => {
            const el = formEditar.querySelector('#' + id);
            if (el) el.addEventListener('change', () => calcularGrupoAcademico('edit', 0, '', true));
        });

        const inputGrupoEdit = formEditar.querySelector('#edit_grupo_academico');
        if (inputGrupoEdit) {
            inputGrupoEdit.addEventListener('input', () => sincronizarIdGrupoDesdeInput('edit'));
        }

        formEditar.addEventListener('submit', function (e) {
            sincronizarIdGrupoDesdeInput('edit');
            if (!validarGrupoAcademicoSubmit(formEditar, 'edit')) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });
    }

    // Abrir modal de creación
    if (btnAbrirCrear) {
        btnAbrirCrear.addEventListener('click', function () {
            calcularGrupoAcademico('crear');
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
            const idGrupoAcademico = btnEditar.getAttribute('data-id-grupo-academico') || '0';
            const sede = btnEditar.getAttribute('data-sede') || 'Escolarizado';

            if (formEditar) {
                const inputMatricula = formEditar.querySelector('#edit_matricula');
                const textMatriculaBadge = formEditar.querySelector('#edit_matricula_badge');
                const inputNombre = formEditar.querySelector('#edit_nombre');
                const inputApPaterno = formEditar.querySelector('#edit_apellido_paterno');
                const inputApMaterno = formEditar.querySelector('#edit_apellido_materno');
                const inputCorreo = formEditar.querySelector('#edit_correo_institucional');
                const inputTelefono = formEditar.querySelector('#edit_telefono');
                const selectCarrera = formEditar.querySelector('#edit_id_carrera');
                const selectSemestre = formEditar.querySelector('#edit_semestre_actual');
                const inputGrupo = formEditar.querySelector('#edit_grupo_academico');
                const hiddenIdGrupo = formEditar.querySelector('#edit_id_grupo_academico');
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
                if (selectSemestre) selectSemestre.value = semestre;
                if (selectSede) {
                    if (!['Escolarizado', 'Matías', 'Sayula'].includes(sede) && sede !== '') {
                        let optHeredada = selectSede.querySelector(`option[value="${sede}"]`);
                        if (!optHeredada) {
                            optHeredada = document.createElement('option');
                            optHeredada.value = sede;
                            optHeredada.textContent = `${sede} (Heredado)`;
                            selectSede.appendChild(optHeredada);
                        }
                        optHeredada.style.display = '';
                    }
                    selectSede.value = sede;
                }

                const grupoLimpio = (grupo || '').replace(/\s*\(Dato heredado\)/gi, '').trim();
                if (inputGrupo) inputGrupo.value = grupoLimpio;
                if (hiddenIdGrupo) hiddenIdGrupo.value = idGrupoAcademico || '';

                calcularGrupoAcademico('edit', parseInt(idGrupoAcademico, 10), grupoLimpio, false);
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
    });

    // -------------------------------------------------------------
    // 5. Búsqueda y Filtrado Asíncrono en Tiempo Real (Sin recargar la página ni perder foco)
    // -------------------------------------------------------------
    if (typeof iniciarBusquedaAutomatica === 'function') {
        iniciarBusquedaAutomatica({
            input: '#inputBusqueda',
            filtros: ['#selectFiltroCarrera', '#selectFiltroGrupo', '#selectFiltroInscripcion', '#selectFiltroEstado'],
            btnLimpiar: '#btnLimpiarFiltros',
            selectorTbody: '#tablaAlumnos tbody',
            selectorPaginacion: '.paginacion-tabla',
            selectorFooter: '.table-footer',
            debounceMs: 300,
            paramBusqueda: 'busqueda',
            paramPagina: 'pagina'
        });
    }

    // -------------------------------------------------------------
    // 6. Modal de Gestión de Contraseña de Alumno y Banner Efímero
    // -------------------------------------------------------------
    const modalContrasena = document.getElementById('modalContrasenaAlumno');
    const btnCerrarContrasena = document.getElementById('btnCerrarContrasenaAlumno');
    const btnCancelarContrasena = document.getElementById('btnCancelarContrasenaAlumno');
    const formContrasena = document.getElementById('formContrasenaAlumno');
    const btnGenerarProv = document.getElementById('btnGenerarPassProvisionalAlumno');
    const errorPassModal = document.getElementById('passErrorModalAlumno');

    const cerrarModalPass = () => {
        if (!modalContrasena) return;
        if (formContrasena) formContrasena.reset();
        if (errorPassModal) {
            errorPassModal.textContent = '';
            errorPassModal.style.display = 'none';
        }
        ['pass_actual_alumno', 'pass_nueva_alumno', 'pass_confirm_alumno'].forEach((idInp) => {
            const inp = document.getElementById(idInp);
            if (inp) inp.type = 'password';
        });
        cerrarModal(modalContrasena);
    };

    if (btnCerrarContrasena) btnCerrarContrasena.addEventListener('click', cerrarModalPass);
    if (btnCancelarContrasena) btnCancelarContrasena.addEventListener('click', cerrarModalPass);

    if (btnGenerarProv) {
        btnGenerarProv.addEventListener('click', () => {
            const inp1 = document.getElementById('pass_nueva_alumno');
            const inp2 = document.getElementById('pass_confirm_alumno');
            if (inp1) {
                inp1.value = '123456789';
                inp1.type = 'text';
            }
            if (inp2) {
                inp2.value = '123456789';
                inp2.type = 'text';
            }
            if (errorPassModal) {
                errorPassModal.textContent = '';
                errorPassModal.style.display = 'none';
            }
        });
    }

    if (formContrasena) {
        formContrasena.addEventListener('submit', (e) => {
            const p1 = (document.getElementById('pass_nueva_alumno')?.value || '');
            const p2 = (document.getElementById('pass_confirm_alumno')?.value || '');
            let err = '';
            if (p1.length < 6) {
                err = 'La nueva contraseña debe tener al menos 6 caracteres.';
            } else if (p1 !== p2) {
                err = 'La confirmación no coincide con la nueva contraseña.';
            }
            if (err !== '') {
                e.preventDefault();
                if (errorPassModal) {
                    errorPassModal.textContent = err;
                    errorPassModal.style.display = 'block';
                }
            }
        });
    }

    document.addEventListener('click', (e) => {
        const btnTogglePass = e.target.closest('.js-toggle-pass-input');
        if (btnTogglePass) {
            const targetId = btnTogglePass.getAttribute('data-target');
            const inp = targetId ? document.getElementById(targetId) : null;
            if (inp) inp.type = inp.type === 'password' ? 'text' : 'password';
            return;
        }

        const btnKey = e.target.closest('.btn-contrasena-alumno');
        if (btnKey && modalContrasena) {
            const mat = btnKey.getAttribute('data-matricula') || '';
            const nom = btnKey.getAttribute('data-nombre') || '';
            const cor = btnKey.getAttribute('data-correo') || '';
            const passVis = btnKey.getAttribute('data-pass-visible') || '';
            const tieneCuenta = btnKey.getAttribute('data-tiene-cuenta') === '1';

            const inpMat = document.getElementById('pass_matricula_alumno');
            const lblNom = document.getElementById('passNombreAlumnoModal');
            const lblCor = document.getElementById('passCorreoAlumnoModal');
            const badgeEst = document.getElementById('passEstadoCuentaBadge');
            const inpActual = document.getElementById('pass_actual_alumno');
            const hintActual = document.getElementById('passActualHintModal');
            const inp1 = document.getElementById('pass_nueva_alumno');
            const inp2 = document.getElementById('pass_confirm_alumno');

            if (inpMat) inpMat.value = mat;
            if (lblNom) lblNom.textContent = `${nom} (${mat})`;
            if (lblCor) lblCor.textContent = cor;
            if (inp1) { inp1.value = ''; inp1.type = 'password'; }
            if (inp2) { inp2.value = ''; inp2.type = 'password'; }
            if (errorPassModal) { errorPassModal.textContent = ''; errorPassModal.style.display = 'none'; }

            if (badgeEst) {
                badgeEst.textContent = tieneCuenta ? 'Cuenta activada' : 'Pendiente de activar';
                badgeEst.className = 'status-badge ' + (tieneCuenta ? 'activo' : 'inactivo');
            }

            if (inpActual) {
                inpActual.type = 'password';
                if (passVis !== '') {
                    inpActual.value = passVis;
                    if (hintActual) hintActual.textContent = 'Puedes visualizar la contraseña actual o asignarle una nueva abajo.';
                } else if (tieneCuenta) {
                    inpActual.value = '';
                    inpActual.placeholder = 'Cifrada (asigna una nueva para visualizarla)';
                    if (hintActual) hintActual.textContent = 'Cuenta activada previamente sin registro visible. Puedes asignarle una nueva contraseña.';
                } else {
                    inpActual.value = '';
                    inpActual.placeholder = 'El alumno aún no activa su cuenta';
                    if (hintActual) hintActual.textContent = 'Si le asignas una contraseña aquí, su acceso quedará activado de inmediato.';
                }
            }

            abrirModal(modalContrasena);
        }
    });

    const btnCopiarBanner = document.getElementById('btnCopiarPassAlumnoBanner');
    if (btnCopiarBanner) {
        btnCopiarBanner.addEventListener('click', () => {
            const txt = document.getElementById('codigoPassAlumnoActualizada')?.textContent || '';
            if (txt && navigator.clipboard) {
                navigator.clipboard.writeText(txt);
                btnCopiarBanner.textContent = '¡Copiado!';
                setTimeout(() => { btnCopiarBanner.textContent = 'Copiar'; }, 1500);
            }
        });
    }

    window.addEventListener('pageshow', (e) => {
        if (e.persisted) {
            document.getElementById('alertaPassAlumnoActualizada')?.remove();
        }
    });
});
