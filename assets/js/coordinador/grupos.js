/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: assets/js/coordinador/grupos.js
 * Responsabilidad: Filtros en tiempo real, sincronización de exportaciones y control de modales accesibles.
 */

document.addEventListener('DOMContentLoaded', () => {
  /* ==========================================================================
     1. Buscador y Filtros en Tiempo Real en la Tabla de Grupos
     ========================================================================== */
  const buscarInput = document.getElementById('buscarGrupoInput');
  const filtroNivel = document.getElementById('filtroNivelSelect');
  const filtroEstado = document.getElementById('filtroEstadoSelect');
  const tablaGrupos = document.getElementById('tablaGrupos');
  const contadorGrupos = document.getElementById('contadorGrupos');
  const sinResultados = document.getElementById('sinResultadosFiltro');

  const btnExportExcel = document.getElementById('btnExportExcel');
  const btnExportPdf = document.getElementById('btnExportPdf');
  const btnExportCsv = document.getElementById('btnExportCsv');

  const normalizar = (texto) => (texto || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();

  const actualizarExportaciones = (termino, nivel, estado) => {
    const params = new URLSearchParams();
    if (termino) params.set('busqueda', termino);
    if (nivel && nivel !== 'todos') params.set('nivel', nivel);
    if (estado && estado !== 'todos') params.set('estado', estado);

    const baseParams = params.toString();

    if (btnExportExcel) {
      btnExportExcel.href = 'Index.php?exportar=xlsx' + (baseParams ? '&' + baseParams : '');
    }
    if (btnExportPdf) {
      btnExportPdf.href = 'Index.php?exportar=pdf' + (baseParams ? '&' + baseParams : '');
    }
    if (btnExportCsv) {
      btnExportCsv.href = 'Index.php?exportar=csv' + (baseParams ? '&' + baseParams : '');
    }
  };

  const filtrarTabla = () => {
    if (!tablaGrupos) return;
    const filas = tablaGrupos.querySelectorAll('tbody tr.fila-grupo');
    const termino = normalizar(buscarInput ? buscarInput.value : '');
    const nivelSeleccionado = filtroNivel ? filtroNivel.value : 'todos';
    const estadoSeleccionado = filtroEstado ? filtroEstado.value.toLowerCase() : 'todos';

    let visibles = 0;
    const total = filas.length;

    filas.forEach((fila) => {
      const nom = normalizar(fila.getAttribute('data-nombre') || '');
      const nivId = fila.getAttribute('data-id-nivel') || '';
      const nivNom = normalizar(fila.getAttribute('data-nombre-nivel') || '');
      const est = (fila.getAttribute('data-estado') || '').toLowerCase();

      const coincideTexto = termino === '' || nom.includes(termino) || nivNom.includes(termino);
      const coincideNivel = nivelSeleccionado === 'todos' || nivId === nivelSeleccionado;
      const coincideEstado = estadoSeleccionado === 'todos' || est === estadoSeleccionado;

      if (coincideTexto && coincideNivel && coincideEstado) {
        fila.style.display = '';
        visibles++;
      } else {
        fila.style.display = 'none';
      }
    });

    if (contadorGrupos) {
      contadorGrupos.innerHTML = `Mostrando <strong id="visibleRecordsCount">${visibles}</strong> de ${total} grupo${total === 1 ? '' : 's'} en catálogo`;
    }

    if (sinResultados) {
      if (visibles === 0 && total > 0) {
        sinResultados.style.display = '';
      } else {
        sinResultados.style.display = 'none';
      }
    }

    // Actualizar dinámicamente las rutas de descarga
    actualizarExportaciones(
      buscarInput ? buscarInput.value.trim() : '',
      nivelSeleccionado,
      filtroEstado ? filtroEstado.value : ''
    );
  };

  if (buscarInput) {
    buscarInput.addEventListener('input', filtrarTabla);
  }
  if (filtroNivel) {
    filtroNivel.addEventListener('change', filtrarTabla);
  }
  if (filtroEstado) {
    filtroEstado.addEventListener('change', filtrarTabla);
  }

  // Inicializar enlaces de exportación
  filtrarTabla();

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
  const btnAbrirCrear = document.getElementById('btnAbrirCrearGrupo');
  const btnAbrirCrearVacio = document.getElementById('btnAbrirCrearGrupoVacio');

  if (btnAbrirCrear) {
    btnAbrirCrear.addEventListener('click', () => abrirModal(modalCrear));
  }
  if (btnAbrirCrearVacio) {
    btnAbrirCrearVacio.addEventListener('click', () => abrirModal(modalCrear));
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
  document.querySelectorAll('.btn-editar-grupo').forEach((btn) => {
    btn.addEventListener('click', () => {
      const idGrupo = btn.getAttribute('data-id');
      const idNivel = btn.getAttribute('data-id-nivel');
      const nombreGrupo = btn.getAttribute('data-nombre');

      const inputId = document.getElementById('editarIdGrupo');
      const selectNivel = document.getElementById('editarIdNivel');
      const inputNombre = document.getElementById('editarNombreGrupo');

      if (inputId) inputId.value = idGrupo;
      if (selectNivel) selectNivel.value = idNivel;
      if (inputNombre) inputNombre.value = nombreGrupo;

      abrirModal(modalEditar);
    });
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
