/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: assets/js/coordinador/grupos.js
 * Responsabilidad: Filtros en tiempo real, sincronización de exportaciones y control de modales accesibles.
 */

document.addEventListener('DOMContentLoaded', () => {
    // Inicialización de búsqueda automática estandarizada
    if (typeof iniciarBusquedaAutomatica === 'function') {
        iniciarBusquedaAutomatica({
            input: '#buscarGrupoInput',
            form: '#formFiltrosGrupos',
            btnLimpiar: '#btnLimpiarGrupos',
            filtros: ['#filtroNivelSelect', '#filtroEstadoSelect'],
            debounceMs: 300,
            paramBusqueda: 'busqueda',
            paramPagina: 'pagina',
            selectorTbody: '#tablaGrupos tbody',
            selectorPaginacion: '.paginacion-tabla',
            selectorFooter: '.table-footer'
        });
    }

  /* ==========================================================================
     2. Modales Accesibles (Crear, Editar y Confirmar Cambio de Estado)
     ========================================================================== */
  const modalCrear = document.getElementById('modalCrearGrupo');
  const modalEditar = document.getElementById('modalEditarGrupo');
  const modalConfirmar = document.getElementById('modalConfirmarEstado');

  const abrirModal = (modal) => {
    if (!modal) return;
    const formInterno = modal.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    const inputFocus = modal.querySelector('input:not([type="hidden"]), select, button[type="submit"]');
    if (inputFocus) inputFocus.focus();
  };

  const cerrarModal = (modal) => {
    if (!modal) return;
    const formInterno = modal.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  };

  // Botón para abrir modal de creación
  const btnAbrirCrear = document.getElementById('btnAbrirCrearGrupo') || document.getElementById('btnOpenNewGroupModal');
  const btnAbrirCrearVacio = document.getElementById('btnAbrirCrearGrupoVacio');

  /* ==========================================================================
     Sincronización de Prefijo de Nivel y Vista Previa en Modal de Grupos
     ========================================================================== */
  const vincularPrefijoNivel = (selectId, inputId, addonId, previewId) => {
    const select = document.getElementById(selectId);
    const input = document.getElementById(inputId);
    const addon = document.getElementById(addonId);
    const preview = document.getElementById(previewId);

    if (!select || !input || !addon) return null;

    const actualizar = () => {
      const opt = select.options[select.selectedIndex];
      const nivel = opt && opt.value ? (opt.getAttribute('data-nivel') || opt.textContent.replace('(Inactivo)', '').trim()) : '';
      const val = input.value.trim();

      if (nivel) {
        addon.textContent = nivel;
        if (preview) {
          if (val) {
            if (val.toLowerCase().startsWith(nivel.toLowerCase())) {
              preview.textContent = val;
            } else {
              preview.textContent = nivel + val;
            }
          } else {
            preview.textContent = nivel + '...';
          }
        }
      } else {
        addon.textContent = '--';
        if (preview) {
          preview.textContent = val || '--...';
        }
      }
    };

    select.addEventListener('change', actualizar);
    input.addEventListener('input', actualizar);
    return actualizar;
  };

  const syncCrear = vincularPrefijoNivel('crearIdNivel', 'crearNombreGrupo', 'addonNivelCrear', 'previewValorCrear');
  const syncEditar = vincularPrefijoNivel('editarIdNivel', 'editarNombreGrupo', 'addonNivelEditar', 'previewValorEditar');

  if (btnAbrirCrear) {
    btnAbrirCrear.addEventListener('click', () => {
      if (syncCrear) syncCrear();
      abrirModal(modalCrear);
    });
  }
  if (btnAbrirCrearVacio) {
    btnAbrirCrearVacio.addEventListener('click', () => {
      if (syncCrear) syncCrear();
      abrirModal(modalCrear);
    });
  }

  // Cierre genérico por botones con data-close-modal o clic en backdrop
  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      const modal = e.target.closest('.modal-backdrop');
      if (modal) cerrarModal(modal);
    });
  });

  [modalCrear, modalEditar, modalConfirmar].forEach((m) => {
    if (m) {
      m.addEventListener('click', (e) => {
        if (e.target === m) cerrarModal(m);
      });
    }
  });

  // Cerrar con Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      [modalCrear, modalEditar, modalConfirmar].forEach(cerrarModal);
    }
  });

  /* ==========================================================================
     3. Prellenado y Apertura del Modal de Edición
     ========================================================================== */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-editar-grupo');
    if (!btn) return;

    const idGrupo = btn.getAttribute('data-id');
    const idNivel = btn.getAttribute('data-id-nivel');
    const nombreGrupo = btn.getAttribute('data-nombre') || '';

    const inputId = document.getElementById('editarIdGrupo');
    const selectNivel = document.getElementById('editarIdNivel');
    const inputNombre = document.getElementById('editarNombreGrupo');

    if (inputId) inputId.value = idGrupo;
    if (selectNivel) selectNivel.value = idNivel;

    if (selectNivel && inputNombre) {
      const opt = selectNivel.querySelector(`option[value="${idNivel}"]`);
      const nivelNombre = opt ? (opt.getAttribute('data-nivel') || opt.textContent.replace('(Inactivo)', '').trim()) : '';
      if (nivelNombre && nombreGrupo.toLowerCase().startsWith(nivelNombre.toLowerCase())) {
        inputNombre.value = nombreGrupo.slice(nivelNombre.length);
      } else {
        inputNombre.value = nombreGrupo;
      }
    }

    if (syncEditar) syncEditar();
    abrirModal(modalEditar);
  });

  /* ==========================================================================
     4. Prellenado y Apertura del Modal de Confirmación de Estado
     ========================================================================== */
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-toggle-estado-grupo');
    if (!btn) return;

    const idGrupo = btn.getAttribute('data-id');
    const nombreGrupo = btn.getAttribute('data-nombre') || '';
    const estadoActual = btn.getAttribute('data-estado');
    const dependencias = parseInt(btn.getAttribute('data-dependencias') || '0', 10);

    const inputId = document.getElementById('confirmarIdGrupo');
    const textoMensaje = document.getElementById('confirmarTextoEstado');
    const btnSubmit = document.getElementById('btnSubmitCambioEstado');
    const iconoModal = document.getElementById('iconoModalConfirmarGrupo');
    const tituloModal = document.getElementById('textoTituloModalConfirmarGrupo');
    const detalleBox = document.getElementById('confirmarDetalleBoxGrupo');
    const detalleTexto = document.getElementById('confirmarDetalleTextoGrupo');

    if (inputId) inputId.value = idGrupo;

    const esDesactivar = (estadoActual === 'Activo');
    const accion = esDesactivar ? 'desactivar' : 'activar';
    const accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    if (tituloModal) {
      tituloModal.textContent = `Confirmar ${accionCap} Grupo`;
    }

    if (iconoModal) {
      iconoModal.style.color = esDesactivar ? '#dc2626' : '#059669';
    }

    if (textoMensaje) {
      textoMensaje.replaceChildren();
      textoMensaje.append(document.createTextNode(`¿Está seguro de que desea ${accion} el grupo «`));
      const nombreDestacado = document.createElement('strong');
      nombreDestacado.textContent = nombreGrupo;
      textoMensaje.append(nombreDestacado, document.createTextNode('»?'));
    }

    const textoDeps = (dependencias === 1) ? '1 asignación vinculada' : `${dependencias} asignaciones vinculadas`;

    if (detalleBox && detalleTexto) {
      detalleBox.className = 'confirmar-detalle-box ' + (esDesactivar ? 'warning-info' : 'success-info');
      if (esDesactivar) {
        if (dependencias > 0) {
          detalleTexto.textContent = `Este grupo cuenta con ${textoDeps}. Al desactivarlo no se borrará ningún dato ni historial de asistencias, pero cambiará a Inactivo y no admitirá nuevas asistencias.`;
        } else {
          detalleTexto.textContent = 'Este grupo no cuenta con asignaciones activas. Al desactivarlo, cambiará a Inactivo y no estará disponible para nuevas asignaciones.';
        }
      } else {
        detalleTexto.textContent = `Este grupo cuenta con ${textoDeps}. Al reactivarlo, volverá al estado Activo y estará listo para asignaciones y registro de asistencias.`;
      }
    }

    if (btnSubmit) {
      btnSubmit.textContent = `Sí, ${accionCap} Grupo`;
      btnSubmit.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
    }

    abrirModal(modalConfirmar);
  });

  /* ==========================================================================
     5. Notificación Toast Flotante Automática
     ========================================================================== */
  const toast = document.getElementById('actionToast');
  if (toast && toast.classList.contains('show')) {
    setTimeout(() => {
      toast.classList.remove('show');
    }, 4500);
  }
});
