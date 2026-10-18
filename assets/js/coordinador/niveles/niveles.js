/**
 * ASISTENCIA QR - Módulo de Niveles
 * Archivo: assets/js/coordinador/niveles/niveles.js
 * Responsabilidad: Interacción del usuario, modales accesibles, filtrado dinámico y confirmaciones.
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // 1. Elementos del Modal
  var modal = document.getElementById('nivelModal');
  var modalForm = document.getElementById('nivelModalForm');
  var modalTitle = document.getElementById('modalTitleText');
  var inputId = document.getElementById('modalIdNivel');
  var inputCodigo = document.getElementById('modalNombreLevel');
  var charCounter = document.getElementById('charCount');
  var modalActionInput = document.getElementById('modalActionInput');
  var btnOpenNew = document.getElementById('btnOpenNewModal');
  var btnCloseModal = document.getElementById('btnCloseModal');
  var btnCancelModal = document.getElementById('btnCancelModal');

  // Función para abrir el modal
  function openModal(mode, data) {
    if (!modal) return;

    if (mode === 'crear') {
      if (modalTitle) modalTitle.textContent = 'Registrar Nuevo Nivel';
      if (modalActionInput) modalActionInput.name = 'accion_alta_nivel';
      if (inputId) inputId.value = '';
      if (inputCodigo) {
        inputCodigo.value = '';
        inputCodigo.readOnly = false;
      }
    } else if (mode === 'editar') {
      if (modalTitle) modalTitle.textContent = 'Editar Código de Nivel';
      if (modalActionInput) modalActionInput.name = 'accion_editar_nivel';
      if (inputId) inputId.value = data.id || '';
      if (inputCodigo) {
        inputCodigo.value = data.codigo || '';
        inputCodigo.readOnly = false;
      }
    }

    updateCharCount();
    modal.classList.add('active');
    modal.setAttribute('aria-hidden', 'false');

    // Foco accesible al campo
    setTimeout(function () {
      if (inputCodigo) {
        inputCodigo.focus();
        inputCodigo.select();
      }
    }, 150);
  }

  // Función para cerrar el modal
  function closeModal() {
    if (!modal) return;
    modal.classList.remove('active');
    modal.setAttribute('aria-hidden', 'true');
    if (btnOpenNew) btnOpenNew.focus();
  }

  // Actualizar contador de caracteres
  function updateCharCount() {
    if (!inputCodigo || !charCounter) return;
    var len = inputCodigo.value.length;
    charCounter.textContent = len + ' / 10';
    if (len > 10) {
      charCounter.style.color = '#ef4444';
    } else {
      charCounter.style.color = '';
    }
  }

  // Eventos de apertura
  if (btnOpenNew) {
    btnOpenNew.addEventListener('click', function () {
      openModal('crear', {});
    });
  }

  // Botones de editar en la tabla
  var editButtons = document.querySelectorAll('.btn-edit-nivel');
  editButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = this.getAttribute('data-id');
      var codigo = this.getAttribute('data-codigo');
      openModal('editar', { id: id, codigo: codigo });
    });
  });

  // Eventos de cierre
  if (btnCloseModal) btnCloseModal.addEventListener('click', closeModal);
  if (btnCancelModal) btnCancelModal.addEventListener('click', closeModal);

  // Cerrar al presionar Escape o clic fuera
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal && modal.classList.contains('active')) {
      closeModal();
    }
  });

  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        closeModal();
      }
    });
  }

  // Auto-uppercase y contador en el input del modal
  if (inputCodigo) {
    inputCodigo.addEventListener('input', function () {
      this.value = this.value.toUpperCase();
      updateCharCount();
    });
  }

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

  // Delegación de clics en botones de toggle de nivel (robusto ante filtros y clicks en svg/span)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.btn-toggle-estado-nivel');
    if (!btn) return;

    var idNivel = btn.getAttribute('data-id');
    var codigo = btn.getAttribute('data-codigo') || 'este nivel';
    var estadoActual = btn.getAttribute('data-estado');
    var grupos = parseInt(btn.getAttribute('data-grupos') || '0', 10);

    if (inputConfirmarId) inputConfirmarId.value = idNivel;

    var accion = (estadoActual === 'Activo') ? 'desactivar' : 'activar';
    var accionCap = (estadoActual === 'Activo') ? 'Desactivar' : 'Activar';

    var advertencia = '¿Está seguro de que desea ' + accion + ' el nivel «<strong>' + codigo + '</strong>»?';
    if (estadoActual === 'Activo' && grupos > 0) {
      advertencia += '<br><br><span style="color: #b91c1c; font-size: 0.88rem;">Nota importante: Este nivel cuenta con ' + grupos + ' grupo(s) asociado(s). Si existen grupos activos, el sistema protegerá la integridad académica impidiendo su desactivación.</span>';
    }

    if (textoConfirmar) {
      textoConfirmar.innerHTML = advertencia;
    }

    if (btnSubmitConfirmar) {
      btnSubmitConfirmar.textContent = 'Sí, ' + accionCap + ' Nivel';
      if (estadoActual === 'Activo') {
        btnSubmitConfirmar.className = 'btn-danger';
      } else {
        btnSubmitConfirmar.className = 'btn-success';
      }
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
