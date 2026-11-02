/**
 * ASISTENCIA QR - Módulo de Niveles
 * Archivo: assets/js/coordinador/niveles.js
 * Responsabilidad: Interacción del usuario, modales accesibles, filtrado dinámico y confirmaciones.
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // 1. Elementos de los Modales de Crear y Editar Nivel
  var modalCrear = document.getElementById('modalCrearNivel');
  var modalEditar = document.getElementById('modalEditarNivel');
  var btnOpenNew = document.getElementById('btnOpenNewModal');

  var inputCrearCodigo = document.getElementById('crearNombreLevel');
  var charCounterCrear = document.getElementById('charCountCrear');

  var inputEditarId = document.getElementById('editarIdNivel');
  var inputEditarCodigo = document.getElementById('editarNombreLevel');
  var charCounterEditar = document.getElementById('charCountEditar');

  function openModal(m, inputFocus) {
    if (!m) return;
    var formInterno = m.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    m.classList.add('active');
    m.setAttribute('aria-hidden', 'false');
    setTimeout(function () {
      if (inputFocus) {
        inputFocus.focus();
        inputFocus.select();
      }
    }, 150);
  }

  function closeModal(m) {
    if (!m) return;
    var formInterno = m.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    m.classList.remove('active');
    m.setAttribute('aria-hidden', 'true');
  }

  function updateCharCount(input, counter) {
    if (!input || !counter) return;
    var len = input.value.length;
    counter.textContent = len + ' / 10';
    if (len > 10) {
      counter.style.color = '#ef4444';
    } else {
      counter.style.color = '';
    }
  }

  // Apertura modal crear
  if (btnOpenNew) {
    btnOpenNew.addEventListener('click', function () {
      if (inputCrearCodigo) {
        inputCrearCodigo.value = '';
        updateCharCount(inputCrearCodigo, charCounterCrear);
      }
      openModal(modalCrear, inputCrearCodigo);
    });
  }

  // Apertura modal editar desde botones de la tabla
  var editButtons = document.querySelectorAll('.btn-edit-nivel');
  editButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = this.getAttribute('data-id');
      var codigo = this.getAttribute('data-codigo');
      if (inputEditarId) inputEditarId.value = id || '';
      if (inputEditarCodigo) {
        inputEditarCodigo.value = codigo || '';
        updateCharCount(inputEditarCodigo, charCounterEditar);
      }
      openModal(modalEditar, inputEditarCodigo);
    });
  });

  // Cierre mediante botones data-close-modal o backdrop
  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      var m = e.target.closest('.modal-overlay, .modal-backdrop');
      if (m) {
        m.classList.remove('active');
        m.classList.remove('open');
        m.setAttribute('aria-hidden', 'true');
      }
    });
  });

  [modalCrear, modalEditar].forEach(function (m) {
    if (m) {
      m.addEventListener('click', function (e) {
        if (e.target === m) closeModal(m);
      });
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      [modalCrear, modalEditar].forEach(closeModal);
    }
  });

  // Auto-uppercase y contador en los inputs de código de nivel
  document.querySelectorAll('.input-nivel-codigo').forEach(function (inp) {
    inp.addEventListener('input', function () {
      this.value = this.value.toUpperCase();
      if (this === inputCrearCodigo) {
        updateCharCount(this, charCounterCrear);
      } else if (this === inputEditarCodigo) {
        updateCharCount(this, charCounterEditar);
      }
    });
  });

  // 2. Confirmación accesible mediante Modal Estilizado antes de alternar estado
  var modalConfirmarNivel = document.getElementById('modalConfirmarEstadoNivel');
  var inputConfirmarId = document.getElementById('confirmarIdNivel');
  var textoConfirmar = document.getElementById('confirmarTextoEstadoNivel');
  var btnSubmitConfirmar = document.getElementById('btnSubmitCambioEstadoNivel');

  function openConfirmarModal(modal) {
    if (!modal) return;
    modal.classList.add('open');
    modal.setAttribute('aria-hidden', 'false');
    var btn = modal.querySelector('button[type="submit"]');
    if (btn) btn.focus();
  }

  function closeConfirmarModal(modal) {
    if (!modal) return;
    modal.classList.remove('open');
    modal.setAttribute('aria-hidden', 'true');
  }

  // Delegación de clics en botones de toggle de nivel (Estandarizado según Carreras)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-toggle-estado-nivel');
    if (!btn) return;

    var idNivel = btn.getAttribute('data-id');
    var codigo = btn.getAttribute('data-codigo') || 'este nivel';
    var estadoActual = btn.getAttribute('data-estado');
    var grupos = parseInt(btn.getAttribute('data-grupos') || '0', 10);
    if (isNaN(grupos) || grupos < 0) grupos = 0;

    if (inputConfirmarId) inputConfirmarId.value = idNivel;

    var esDesactivar = (estadoActual === 'Activo');
    var accion = esDesactivar ? 'desactivar' : 'activar';
    var accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    var tituloModal = document.getElementById('textoTituloModalConfirmarNivel');
    var iconoModal = document.getElementById('iconoModalConfirmarNivel');
    var detalleBox = document.getElementById('confirmarDetalleBoxNivel');
    var detalleTexto = document.getElementById('confirmarDetalleTextoNivel');

    if (tituloModal) {
      tituloModal.textContent = 'Confirmar ' + accionCap + ' Nivel';
    }

    if (iconoModal) {
      iconoModal.style.color = esDesactivar ? '#dc2626' : '#059669';
    }

    if (textoConfirmar) {
      textoConfirmar.textContent = '';
      textoConfirmar.appendChild(
        document.createTextNode('¿Está seguro de que desea ' + accion + ' el nivel «')
      );
      var strongCodigo = document.createElement('strong');
      strongCodigo.textContent = codigo;
      textoConfirmar.appendChild(strongCodigo);
      textoConfirmar.appendChild(document.createTextNode('»?'));
    }

    var textoGrupos = (grupos === 1) ? '1 grupo asociado' : grupos + ' grupos asociados';

    if (detalleBox && detalleTexto) {
      detalleBox.className = 'confirmar-detalle-box ' + (esDesactivar ? 'warning-info' : 'success-info');
      if (esDesactivar) {
        if (grupos > 0) {
          detalleTexto.textContent =
            'Este nivel cuenta actualmente con ' +
            textoGrupos +
            '. Si existen grupos activos, el sistema protegerá la integridad académica impidiendo su desactivación hasta que dichos grupos sean atendidos o reasignados.';
        } else {
          detalleTexto.textContent =
            'Este nivel no tiene grupos asociados actualmente. Al desactivarlo, cambiará a Inactivo y no se podrán aperturar nuevos grupos en este nivel.';
        }
      } else {
        detalleTexto.textContent =
          'Este nivel cuenta con ' +
          textoGrupos +
          '. Al reactivarlo, volverá al estado Activo y estará disponible inmediatamente para la asignación y creación de nuevos grupos.';
      }
    }

    if (btnSubmitConfirmar) {
      btnSubmitConfirmar.textContent = 'Sí, ' + accionCap + ' Nivel';
      btnSubmitConfirmar.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
    }

    openConfirmarModal(modalConfirmarNivel);
  });

  // Cierre de modalConfirmarNivel
  if (modalConfirmarNivel) {
    modalConfirmarNivel.querySelectorAll('[data-close-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        closeConfirmarModal(modalConfirmarNivel);
      });
    });

    modalConfirmarNivel.addEventListener('click', function (e) {
      if (e.target === modalConfirmarNivel) {
        closeConfirmarModal(modalConfirmarNivel);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modalConfirmarNivel.classList.contains('open')) {
        closeConfirmarModal(modalConfirmarNivel);
      }
    });
  }

  // 3. Filtrado dinámico en tiempo real en la tabla
  var searchInput = document.getElementById('searchNivelInput');
  var selectFilter = document.getElementById('filterEstadoSelect');
  var tableBody = document.getElementById('nivelesTableBody');
  var visibleCounter = document.getElementById('visibleRecordsCount');

  function applyClientFilter() {
    if (!tableBody) return;

    var query = searchInput ? searchInput.value.trim().toUpperCase() : '';
    var filterEstado = selectFilter ? selectFilter.value : '';
    var rows = tableBody.querySelectorAll('tr[data-codigo]');
    var visibleCount = 0;

    rows.forEach(function (row) {
      var rowCodigo = (row.getAttribute('data-codigo') || '').toUpperCase();
      var rowEstado = row.getAttribute('data-estado') || '';

      var matchQuery = query === '' || rowCodigo.indexOf(query) !== -1;
      var matchEstado = filterEstado === '' || rowEstado === filterEstado;

      if (matchQuery && matchEstado) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    if (visibleCounter) {
      visibleCounter.textContent = visibleCount;
    }

    var noResultsRow = document.getElementById('clientNoResultsRow');
    if (visibleCount === 0 && rows.length > 0) {
      if (!noResultsRow) {
        noResultsRow = document.createElement('tr');
        noResultsRow.id = 'clientNoResultsRow';
        noResultsRow.innerHTML = '<td colspan="5" class="empty-state" style="padding: 2rem;">' +
          '<p style="color: var(--text-muted); font-size: 0.95rem;">No se encontraron niveles que coincidan con los criterios de búsqueda.</p>' +
          '</td>';
        tableBody.appendChild(noResultsRow);
      }
      noResultsRow.style.display = '';
    } else if (noResultsRow) {
      noResultsRow.style.display = 'none';
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyClientFilter);
  }
  if (selectFilter) {
    selectFilter.addEventListener('change', applyClientFilter);
  }

  // 4. Descarte suave de alertas
  var alertCloseButtons = document.querySelectorAll('.alert-close-btn');
  alertCloseButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var alertBox = this.closest('.alert-box');
      if (alertBox) {
        alertBox.style.opacity = '0';
        alertBox.style.transform = 'translateY(-6px)';
        setTimeout(function () {
          alertBox.remove();
        }, 200);
      }
    });
  });
});
