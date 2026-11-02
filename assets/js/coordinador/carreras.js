/**
 * ASISTENCIA QR - Módulo de Carreras
 * Archivo: assets/js/coordinador/carreras.js
 * Responsabilidad: Interacción del usuario, modales accesibles, contador de caracteres, filtrado dinámico y confirmación de estado.
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // 1. Elementos de los Modales de Crear y Editar Carrera
  var modalCrear = document.getElementById('modalCrearCarrera');
  var modalEditar = document.getElementById('modalEditarCarrera');
  var modalConfirmar = document.getElementById('modalConfirmarEstadoCarrera');
  var btnOpenNew = document.getElementById('btnOpenNewCarreraModal');

  var inputCrearNombre = document.getElementById('crearNombreCarrera');
  var charCounterCrear = document.getElementById('charCountCrearCarrera');

  var inputEditarId = document.getElementById('editarIdCarrera');
  var inputEditarNombre = document.getElementById('editarNombreCarrera');
  var charCounterEditar = document.getElementById('charCountEditarCarrera');

  function openModal(m, inputFocus) {
    if (!m) return;
    var formInterno = m.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    m.classList.add('active');
    m.classList.add('open');
    m.setAttribute('aria-hidden', 'false');
    setTimeout(function () {
      if (inputFocus) {
        inputFocus.focus();
        if (typeof inputFocus.select === 'function') {
          inputFocus.select();
        }
      }
    }, 120);
  }

  function closeModal(m) {
    if (!m) return;
    var formInterno = m.querySelector('form');
    if (formInterno && window.ValidacionQR) {
      window.ValidacionQR.limpiarErroresFormulario(formInterno);
    }
    m.classList.remove('active');
    m.classList.remove('open');
    m.setAttribute('aria-hidden', 'true');
  }

  function updateCharCount(input, counter) {
    if (!input || !counter) return;
    var len = Array.from(input.value || '').length;
    counter.textContent = len + ' / 120';
    if (len > 120) {
      counter.style.color = '#ef4444';
    } else {
      counter.style.color = '';
    }
  }

  // Apertura modal crear
  if (btnOpenNew) {
    btnOpenNew.addEventListener('click', function () {
      if (inputCrearNombre) {
        inputCrearNombre.value = '';
        updateCharCount(inputCrearNombre, charCounterCrear);
      }
      openModal(modalCrear, inputCrearNombre);
    });
  }

  // Apertura modal editar desde botones de la tabla
  document.addEventListener('click', function (e) {
    var btnEdit = e.target.closest('.btn-edit-carrera');
    if (!btnEdit) return;

    var id = btnEdit.getAttribute('data-id') || '';
    var nombre = btnEdit.getAttribute('data-nombre') || '';

    if (inputEditarId) inputEditarId.value = id;
    if (inputEditarNombre) {
      inputEditarNombre.value = nombre;
      updateCharCount(inputEditarNombre, charCounterEditar);
    }
    openModal(modalEditar, inputEditarNombre);
  });

  // Contadores de caracteres en tiempo real
  if (inputCrearNombre) {
    inputCrearNombre.addEventListener('input', function () {
      updateCharCount(this, charCounterCrear);
    });
  }

  if (inputEditarNombre) {
    inputEditarNombre.addEventListener('input', function () {
      updateCharCount(this, charCounterEditar);
    });
  }

  // 2. Confirmación accesible mediante Modal Estilizado antes de alternar estado
  var inputConfirmarId = document.getElementById('confirmarIdCarrera');
  var textoConfirmar = document.getElementById('confirmarTextoEstadoCarrera');
  var detalleBox = document.getElementById('confirmarDetalleBoxCarrera');
  var detalleTexto = document.getElementById('confirmarDetalleAlumnosCarrera');
  var btnSubmitConfirmar = document.getElementById('btnSubmitCambioEstadoCarrera');
  var iconoModalConfirmar = document.getElementById('iconoModalConfirmarCarrera');
  var tituloModalConfirmar = document.getElementById('textoTituloModalConfirmarCarrera');

  document.addEventListener('click', function (e) {
    var btnToggle = e.target.closest('.btn-toggle-estado-carrera');
    if (!btnToggle) return;

    var idCarrera = btnToggle.getAttribute('data-id') || '';
    var nombreCarrera = btnToggle.getAttribute('data-nombre') || 'esta carrera';
    var estadoActual = btnToggle.getAttribute('data-estado') || 'Activo';
    var totalAlumnos = parseInt(btnToggle.getAttribute('data-alumnos') || '0', 10);
    if (isNaN(totalAlumnos) || totalAlumnos < 0) {
      totalAlumnos = 0;
    }

    if (inputConfirmarId) {
      inputConfirmarId.value = idCarrera;
    }

    var esDesactivar = estadoActual === 'Activo';
    var accionTexto = esDesactivar ? 'desactivar' : 'activar';
    var accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    if (tituloModalConfirmar) {
      tituloModalConfirmar.textContent = 'Confirmar ' + accionCap + ' Carrera';
    }

    if (iconoModalConfirmar) {
      iconoModalConfirmar.style.color = esDesactivar ? '#dc2626' : '#059669';
    }

    // Construcción segura sin innerHTML de texto de usuario
    if (textoConfirmar) {
      textoConfirmar.textContent = '';
      textoConfirmar.appendChild(
        document.createTextNode('¿Está seguro de que desea ' + accionTexto + ' la carrera «')
      );
      var strongNombre = document.createElement('strong');
      strongNombre.textContent = nombreCarrera;
      textoConfirmar.appendChild(strongNombre);
      textoConfirmar.appendChild(document.createTextNode('»?'));
    }

    var textoCantidad =
      totalAlumnos === 1
        ? '1 alumno asociado'
        : totalAlumnos + ' alumnos asociados';

    if (detalleBox && detalleTexto) {
      detalleBox.className = 'confirmar-detalle-box ' + (esDesactivar ? 'warning-info' : 'success-info');
      if (esDesactivar) {
        detalleTexto.textContent =
          'Esta carrera tiene actualmente ' +
          textoCantidad +
          '. Al desactivarla, cambiará su estado a Inactivo y no podrá seleccionarse para nuevos alumnos, pero todos sus alumnos y registros históricos se conservarán intactos.';
      } else {
        detalleTexto.textContent =
          'Esta carrera tiene actualmente ' +
          textoCantidad +
          '. Al reactivarla, actualizará su mismo registro al estado Activo sin duplicar datos y volverá a estar disponible para nuevos alumnos.';
      }
    }

    if (btnSubmitConfirmar) {
      btnSubmitConfirmar.textContent = 'Sí, ' + accionCap + ' Carrera';
      btnSubmitConfirmar.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
    }

    openModal(modalConfirmar, btnSubmitConfirmar);
  });

  // Cierre universal de los 3 modales (botones data-close-modal, clic fuera y tecla Escape)
  document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
    btn.addEventListener('mousedown', function (e) {
      var m = e.target.closest('.modal-overlay, .modal-backdrop');
      if (m) closeModal(m);
    });
    btn.addEventListener('click', function (e) {
      var m = e.target.closest('.modal-overlay, .modal-backdrop');
      if (m) closeModal(m);
    });
  });

  [modalCrear, modalEditar, modalConfirmar].forEach(function (m) {
    if (!m) return;
    m.addEventListener('click', function (e) {
      if (e.target === m) closeModal(m);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      [modalCrear, modalEditar, modalConfirmar].forEach(closeModal);
    }
  });

  // 3. Filtrado dinámico en tiempo real en la tabla por nombre real y estado
  var searchInput = document.getElementById('searchCarreraInput');
  var selectFilter = document.getElementById('filterEstadoCarreraSelect');
  var tableBody = document.getElementById('carrerasTableBody');
  var visibleCounter = document.getElementById('visibleRecordsCount');

  function normalizarBusqueda(str) {
    return String(str || '')
      .trim()
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');
  }

  function applyClientFilter() {
    if (!tableBody) return;

    var query = normalizarBusqueda(searchInput ? searchInput.value : '');
    var filterEstado = selectFilter ? selectFilter.value : '';
    var rows = tableBody.querySelectorAll('tr[data-nombre]');
    var visibleCount = 0;

    rows.forEach(function (row) {
      var rowNombre = normalizarBusqueda(row.getAttribute('data-nombre') || '');
      var rowEstado = row.getAttribute('data-estado') || '';

      var matchQuery = query === '' || rowNombre.indexOf(query) !== -1;
      var matchEstado = filterEstado === '' || rowEstado === filterEstado;

      if (matchQuery && matchEstado) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    if (visibleCounter && rows.length > 0) {
      visibleCounter.textContent = String(visibleCount);
    }

    var noResultsRow = document.getElementById('clientNoResultsRowCarreras');
    if (visibleCount === 0 && rows.length > 0) {
      if (!noResultsRow) {
        noResultsRow = document.createElement('tr');
        noResultsRow.id = 'clientNoResultsRowCarreras';
        var td = document.createElement('td');
        td.colSpan = 5;
        td.className = 'empty-state';
        td.style.padding = '2rem';
        var p = document.createElement('p');
        p.style.color = 'var(--text-muted)';
        p.style.fontSize = '0.95rem';
        p.textContent = 'No se encontraron carreras que coincidan con el nombre buscado.';
        td.appendChild(p);
        noResultsRow.appendChild(td);
        tableBody.appendChild(noResultsRow);
      }
      noResultsRow.style.display = '';
    } else if (noResultsRow) {
      noResultsRow.style.display = 'none';
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyClientFilter);
    searchInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        var form = document.getElementById('filterFormCarreras');
        if (form) form.submit();
      }
    });
  }
});

