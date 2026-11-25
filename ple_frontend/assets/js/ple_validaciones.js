/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/assets/js/ple_validaciones.js
 *
 * Responsabilidad: Motor global DRY de validación de formularios mediante
 * "Inline Errors" (.ple-error-msg y .ple-input-invalid) para el Portal Docente
 * y el Portal Alumno de la PLE.
 */

(function () {
    'use strict';

    /**
     * Localiza el contenedor .ple-error-msg asociado a un campo dentro de su .ple-form-group
     * o inmediatamente adyacente en el DOM.
     *
     * @param {HTMLElement} campo
     * @returns {HTMLElement|null}
     */
    function obtenerContenedorError(campo) {
        if (!campo) return null;

        const grupo = campo.closest('.ple-form-group');
        if (grupo) {
            const errorEnGrupo = grupo.querySelector('.ple-error-msg');
            if (errorEnGrupo) return errorEnGrupo;
        }

        if (campo.nextElementSibling && campo.nextElementSibling.classList.contains('ple-error-msg')) {
            return campo.nextElementSibling;
        }

        const dropzone = campo.closest('.ple-file-dropzone');
        if (dropzone && dropzone.nextElementSibling && dropzone.nextElementSibling.classList.contains('ple-error-msg')) {
            return dropzone.nextElementSibling;
        }

        return null;
    }

    /**
     * Limpia todos los mensajes de error (.ple-error-msg) y estados inválidos (.ple-input-invalid)
     * dentro de un formulario específico.
     *
     * @param {HTMLFormElement} formulario
     */
    function limpiarErroresFormularioPle(formulario) {
        if (!formulario) return;

        formulario.querySelectorAll('.ple-input-invalid').forEach((el) => {
            el.classList.remove('ple-input-invalid');
        });

        formulario.querySelectorAll('.ple-error-msg').forEach((msg) => {
            msg.textContent = '';
            msg.style.display = 'none';
        });
    }

    /**
     * Activa visualmente el error en un campo y muestra el texto en su .ple-error-msg.
     *
     * @param {HTMLElement} campo
     * @param {string} mensaje
     */
    function marcarErrorCampoPle(campo, mensaje) {
        if (!campo) return;

        const dropzone = campo.closest('.ple-file-dropzone');
        if (dropzone) {
            dropzone.classList.add('ple-input-invalid');
        } else {
            campo.classList.add('ple-input-invalid');
            if (campo._flatpickr && campo._flatpickr.altInput) {
                campo._flatpickr.altInput.classList.add('ple-input-invalid');
            }
        }

        const contenedorError = obtenerContenedorError(campo);
        if (contenedorError) {
            contenedorError.textContent = mensaje;
            contenedorError.style.display = 'block';
        }
    }

    /**
     * Función genérica de validación para cualquier formulario de la PLE.
     *
     * @param {SubmitEvent} evento
     */
    function validarFormularioGlobal(evento) {
        evento.preventDefault();

        const formulario = evento.currentTarget || evento.target;
        if (!formulario || !(formulario instanceof HTMLFormElement)) return;

        limpiarErroresFormularioPle(formulario);

        let tieneErrores = false;
        const camposValidables = formulario.querySelectorAll('[data-validar]');

        camposValidables.forEach((campo) => {
            const reglas = (campo.getAttribute('data-validar') || '').toLowerCase().split('|');
            const esArchivo = campo.type === 'file';
            const valor = (campo.value || '').trim();

            // 1. Regla: requerido
            if (reglas.includes('requerido')) {
                if (esArchivo) {
                    const cantidadArchivos = campo.files ? campo.files.length : 0;
                    if (cantidadArchivos === 0) {
                        marcarErrorCampoPle(campo, 'Este campo es obligatorio');
                        tieneErrores = true;
                        return;
                    }
                } else if (valor === '') {
                    marcarErrorCampoPle(campo, 'Este campo es obligatorio');
                    tieneErrores = true;
                    return;
                }
            }

            // 2. Validación de ponderación disponible (si el campo tiene data-disponible)
            if (valor !== '' && campo.hasAttribute('data-disponible')) {
                const disponible = parseFloat(campo.getAttribute('data-disponible') || '100');
                const actualUnidad = parseFloat(campo.getAttribute('data-ponderacion-actual') || '0');
                const valorNum = parseFloat(valor);

                if (isNaN(valorNum) || valorNum <= 0) {
                    marcarErrorCampoPle(
                        campo,
                        'La ponderación debe ser mayor a 0%. Disponible: ' + disponible + '%.'
                    );
                    tieneErrores = true;
                    return;
                }

                if (valorNum > disponible) {
                    const msgExceso = campo.hasAttribute('data-ponderacion-actual')
                        ? 'La ponderación total (' + (actualUnidad + valorNum) + '%) excede el 100% permitido. Disponible: ' + disponible + '%.'
                        : 'La ponderación ingresada (' + valorNum + '%) supera el máximo disponible para esta tarea (' + disponible + '%).';
                    marcarErrorCampoPle(campo, msgExceso);
                    tieneErrores = true;
                    return;
                }
            }

            // 3. Validación numérica de min / max estándar (ej. Calificación 0 - 100)
            if (valor !== '' && campo.type === 'number') {
                const num = parseFloat(valor);
                const minAttr = campo.getAttribute('min');
                const maxAttr = campo.getAttribute('max');

                if (isNaN(num)) {
                    marcarErrorCampoPle(campo, 'Ingresa un valor numérico válido');
                    tieneErrores = true;
                    return;
                }
                if (minAttr !== null && minAttr !== '' && num < parseFloat(minAttr)) {
                    marcarErrorCampoPle(campo, 'El valor mínimo permitido es ' + minAttr);
                    tieneErrores = true;
                    return;
                }
                if (maxAttr !== null && maxAttr !== '' && num > parseFloat(maxAttr)) {
                    marcarErrorCampoPle(campo, 'El valor máximo permitido es ' + maxAttr);
                    tieneErrores = true;
                    return;
                }
            }
        });

        if (!tieneErrores) {
            HTMLFormElement.prototype.submit.call(formulario);
        }
    }

    // Conectar automáticamente todos los formularios marcados con data-validar-ple
    function inicializarValidacionFormulariosPle() {
        document.querySelectorAll('form[data-validar-ple]').forEach((formulario) => {
            if (formulario.dataset.pleValidacionActiva === 'true') return;
            formulario.dataset.pleValidacionActiva = 'true';
            formulario.addEventListener('submit', validarFormularioGlobal);

            // Limpiar error individual cuando el usuario corrige el campo (soporta inputs normales y Flatpickr)
            formulario.querySelectorAll('[data-validar]').forEach((campo) => {
                const limpiarEstadoCampo = () => {
                    const dropzone = campo.closest('.ple-file-dropzone');
                    if (dropzone) {
                        dropzone.classList.remove('ple-input-invalid');
                    } else {
                        campo.classList.remove('ple-input-invalid');
                        if (campo._flatpickr && campo._flatpickr.altInput) {
                            campo._flatpickr.altInput.classList.remove('ple-input-invalid');
                        }
                    }
                    const contenedorError = obtenerContenedorError(campo);
                    if (contenedorError) {
                        contenedorError.textContent = '';
                        contenedorError.style.display = 'none';
                    }
                };

                campo.addEventListener('input', limpiarEstadoCampo);
                campo.addEventListener('change', limpiarEstadoCampo);
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializarValidacionFormulariosPle);
    } else {
        inicializarValidacionFormulariosPle();
    }

    // Exponer API en window para uso desde otros scripts modales
    window.validarFormularioGlobal = validarFormularioGlobal;
    window.limpiarErroresFormularioPle = limpiarErroresFormularioPle;
})();
