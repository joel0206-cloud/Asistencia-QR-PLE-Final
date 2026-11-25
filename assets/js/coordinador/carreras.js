/**
 * ASISTENCIA QR - Módulo de Carreras y Grupos Académicos
 * Archivo: assets/js/coordinador/carreras.js
 * Responsabilidad: Interacción del usuario, modales accesibles, contador de caracteres, filtrado dinámico, cálculo de códigos en vivo y confirmación de estado.
 */

document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // Búsqueda automática estandarizada en Carreras
  if (typeof iniciarBusquedaAutomatica === 'function') {
    iniciarBusquedaAutomatica({
      input: '#searchCarreraInput',
      form: '#filterFormCarreras',
      btnLimpiar: '#btnLimpiarCarreras',
      filtros: ['#filterEstadoCarreraSelect'],
      debounceMs: 300,
      paramBusqueda: 'busqueda',
      paramPagina: 'pagina',
      selectorTbody: '#carrerasTableBody',
      selectorPaginacion: '.paginacion-tabla',
      selectorFooter: '.table-footer'
    });
  }

  // 1. Elementos de los Modales de Carreras
  var modalCrear = document.getElementById('modalCrearCarrera');
  var modalEditar = document.getElementById('modalEditarCarrera');
  var modalConfirmar = document.getElementById('modalConfirmarEstadoCarrera');
  var btnOpenNew = document.getElementById('btnOpenNewCarreraModal');

  var inputCrearNombre = document.getElementById('crearNombreCarrera');
  var inputCrearTerminacion = document.getElementById('crearCodigoTerminacion');
  var charCounterCrear = document.getElementById('charCountCrearCarrera');

  var inputEditarId = document.getElementById('editarIdCarrera');
  var inputEditarNombre = document.getElementById('editarNombreCarrera');
  var inputEditarTerminacion = document.getElementById('editarCodigoTerminacion');
  var alertaTermBloqueada = document.getElementById('alertaTerminacionBloqueada');
  var charCounterEditar = document.getElementById('charCountEditarCarrera');

  // Elementos de Grupos Académicos
  var modalCrearGA = document.getElementById('modalCrearGrupoAcademico');
  var btnOpenNewGA = document.getElementById('btnOpenNewGAModal');
  var selectGACarrera = document.getElementById('gaCarreraSelect');
  var selectGASemestre = document.getElementById('gaSemestreSelect');
  var selectGASede = document.getElementById('gaSedeSelect');
  var previewCodigoValor = document.getElementById('previewCodigoValor');
  var inputGANombreDesc = document.getElementById('gaNombreDescriptivo');

  var modalConfirmarGA = document.getElementById('modalConfirmarEstadoGrupoAcad');
  var inputConfirmarIdGA = document.getElementById('confirmarIdGrupoAcad');
  var textoConfirmarGA = document.getElementById('confirmarTextoEstadoGA');
  var detalleBoxGA = document.getElementById('confirmarDetalleBoxGA');
  var detalleTextoGA = document.getElementById('confirmarDetalleAlumnosGA');
  var btnSubmitConfirmarGA = document.getElementById('btnSubmitCambioEstadoGA');
  var tituloModalConfirmarGA = document.getElementById('textoTituloModalConfirmarGA');
  var iconoModalConfirmarGA = document.getElementById('iconoModalConfirmarGA');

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

  // Apertura modal crear carrera
  if (btnOpenNew) {
    btnOpenNew.addEventListener('click', function () {
      if (inputCrearNombre) {
        inputCrearNombre.value = '';
        updateCharCount(inputCrearNombre, charCounterCrear);
      }
      if (inputCrearTerminacion) {
        inputCrearTerminacion.value = '';
      }
      openModal(modalCrear, inputCrearNombre);
    });
  }

  // Apertura modal editar carrera desde botones de la tabla
  document.addEventListener('click', function (e) {
    var btnEdit = e.target.closest('.btn-edit-carrera');
    if (!btnEdit) return;

    var id = btnEdit.getAttribute('data-id') || '';
    var nombre = btnEdit.getAttribute('data-nombre') || '';
    var terminacion = btnEdit.getAttribute('data-terminacion') || '';
    var grupos = parseInt(btnEdit.getAttribute('data-grupos') || '0', 10);

    if (inputEditarId) inputEditarId.value = id;
    if (inputEditarNombre) {
      inputEditarNombre.value = nombre;
      updateCharCount(inputEditarNombre, charCounterEditar);
    }
    if (inputEditarTerminacion) {
      inputEditarTerminacion.value = terminacion;
      if (grupos > 0) {
        inputEditarTerminacion.readOnly = true;
        inputEditarTerminacion.style.backgroundColor = 'var(--bg-hover, #f1f5f9)';
        inputEditarTerminacion.style.cursor = 'not-allowed';
        if (alertaTermBloqueada) alertaTermBloqueada.style.display = 'block';
      } else {
        inputEditarTerminacion.readOnly = false;
        inputEditarTerminacion.style.backgroundColor = '';
        inputEditarTerminacion.style.cursor = '';
        if (alertaTermBloqueada) alertaTermBloqueada.style.display = 'none';
      }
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

  // Validación de dígitos para terminación institucional (solo números)
  [inputCrearTerminacion, inputEditarTerminacion].forEach(function (inp) {
    if (!inp) return;
    inp.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 2);
    });
  });

  // ---------------------------------------------------------------------------
  // GRUPOS ACADÉMICOS: Apertura de Modal y Cálculo de Código Canónico
  // ---------------------------------------------------------------------------
  function actualizarPreviewCodigoGA() {
    if (!previewCodigoValor) return;
    var optCarrera = selectGACarrera ? selectGACarrera.options[selectGACarrera.selectedIndex] : null;
    var term = optCarrera ? (optCarrera.getAttribute('data-terminacion') || '') : '';
    var sem = selectGASemestre ? selectGASemestre.value : '';
    var sede = selectGASede ? selectGASede.value : '';

    if (term && sem && sede) {
      var codGenerado = sem + term + '-' + sede;
      previewCodigoValor.textContent = codGenerado;
      previewCodigoValor.style.color = '#10b981';
      if (inputGANombreDesc && inputGANombreDesc.value === '') {
        var nombreCarTxt = optCarrera.text.split('(')[0].trim();
        inputGANombreDesc.placeholder = codGenerado + ' ' + nombreCarTxt;
      }
    } else {
      previewCodigoValor.textContent = '---';
      previewCodigoValor.style.color = 'var(--text-muted, #94a3b8)';
    }
  }

  if (btnOpenNewGA) {
    btnOpenNewGA.addEventListener('click', function () {
      if (selectGACarrera) selectGACarrera.value = '';
      if (selectGASemestre) selectGASemestre.value = '';
      if (selectGASede) selectGASede.value = '';
      if (inputGANombreDesc) inputGANombreDesc.value = '';
      actualizarPreviewCodigoGA();
      openModal(modalCrearGA, selectGACarrera);
    });
  }

  if (selectGACarrera) selectGACarrera.addEventListener('change', actualizarPreviewCodigoGA);
  if (selectGASemestre) selectGASemestre.addEventListener('change', actualizarPreviewCodigoGA);
  if (selectGASede) selectGASede.addEventListener('change', actualizarPreviewCodigoGA);

  // ---------------------------------------------------------------------------
  // Confirmación accesible: Cambio de Estado de Grupo Académico
  // ---------------------------------------------------------------------------
  document.addEventListener('click', function (e) {
    var btnToggleGA = e.target.closest('.btn-toggle-estado-ga');
    if (!btnToggleGA) return;

    var idGA = btnToggleGA.getAttribute('data-id') || '';
    var codigoGA = btnToggleGA.getAttribute('data-codigo') || '';
    var estadoGA = btnToggleGA.getAttribute('data-estado') || 'Activo';
    var alumnosGA = parseInt(btnToggleGA.getAttribute('data-alumnos') || '0', 10);
    if (isNaN(alumnosGA) || alumnosGA < 0) alumnosGA = 0;

    if (inputConfirmarIdGA) inputConfirmarIdGA.value = idGA;

    var esDesactivar = estadoGA === 'Activo';
    var accionTexto = esDesactivar ? 'desactivar' : 'activar';
    var accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    if (tituloModalConfirmarGA) {
      tituloModalConfirmarGA.textContent = 'Confirmar ' + accionCap + ' Grupo Académico';
    }
    if (iconoModalConfirmarGA) {
      iconoModalConfirmarGA.style.color = esDesactivar ? '#dc2626' : '#059669';
    }

    if (textoConfirmarGA) {
      textoConfirmarGA.textContent = '';
      textoConfirmarGA.appendChild(
        document.createTextNode('¿Está seguro de que desea ' + accionTexto + ' el grupo institucional «')
      );
      var strongCod = document.createElement('strong');
      strongCod.textContent = codigoGA;
      textoConfirmarGA.appendChild(strongCod);
      textoConfirmarGA.appendChild(document.createTextNode('»?'));
    }

    if (detalleBoxGA && detalleTextoGA) {
      detalleBoxGA.style.display = 'block';
      if (esDesactivar) {
        detalleTextoGA.textContent =
          'Este grupo tiene actualmente ' + alumnosGA + ' alumno(s) vinculado(s). Al desactivarlo, no podrá seleccionarse para nuevos registros de alumnos, pero toda la información histórica se conservará intacta.';
      } else {
        detalleTextoGA.textContent =
          'Al reactivar el grupo ' + codigoGA + ', volverá a estar disponible de inmediato para selección en altas y ediciones de alumnos.';
      }
    }

    if (btnSubmitConfirmarGA) {
      btnSubmitConfirmarGA.textContent = 'Sí, ' + accionCap + ' Grupo';
      btnSubmitConfirmarGA.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
    }

    openModal(modalConfirmarGA, btnSubmitConfirmarGA);
  });

  // ---------------------------------------------------------------------------
  // Confirmación accesible: Cambio de Estado de Carrera
  // ---------------------------------------------------------------------------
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
    if (isNaN(totalAlumnos) || totalAlumnos < 0) totalAlumnos = 0;

    if (inputConfirmarId) inputConfirmarId.value = idCarrera;

    var esDesactivar = estadoActual === 'Activo';
    var accionTexto = esDesactivar ? 'desactivar' : 'activar';
    var accionCap = esDesactivar ? 'Desactivar' : 'Activar';

    if (tituloModalConfirmar) tituloModalConfirmar.textContent = 'Confirmar ' + accionCap + ' Carrera';
    if (iconoModalConfirmar) iconoModalConfirmar.style.color = esDesactivar ? '#dc2626' : '#059669';

    if (textoConfirmar) {
      textoConfirmar.textContent = '';
      textoConfirmar.appendChild(document.createTextNode('¿Está seguro de que desea ' + accionTexto + ' la carrera «'));
      var strongNombre = document.createElement('strong');
      strongNombre.textContent = nombreCarrera;
      textoConfirmar.appendChild(strongNombre);
      textoConfirmar.appendChild(document.createTextNode('»?'));
    }

    var textoCantidad = totalAlumnos === 1 ? '1 alumno asociado' : totalAlumnos + ' alumnos asociados';

    if (detalleBox && detalleTexto) {
      detalleBox.style.display = 'block';
      detalleBox.className = 'confirmar-detalle-box ' + (esDesactivar ? 'warning-info' : 'success-info');
      if (esDesactivar) {
        detalleTexto.textContent =
          'Esta carrera tiene actualmente ' + textoCantidad + '. Al desactivarla, cambiará su estado a Inactivo y no podrá seleccionarse para nuevos alumnos, pero todos sus alumnos y registros históricos se conservarán intactos.';
      } else {
        detalleTexto.textContent =
          'Esta carrera tiene actualmente ' + textoCantidad + '. Al reactivarla, actualizará su mismo registro al estado Activo sin duplicar datos y volverá a estar disponible para nuevos alumnos.';
      }
    }

    if (btnSubmitConfirmar) {
      btnSubmitConfirmar.textContent = 'Sí, ' + accionCap + ' Carrera';
      btnSubmitConfirmar.className = esDesactivar ? 'btn-danger' : 'btn-success-confirm';
    }

    openModal(modalConfirmar, btnSubmitConfirmar);
  });

  // Cierre universal de modales (botones data-close-modal, clic fuera y Escape)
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

  var todosModales = [modalCrear, modalEditar, modalConfirmar, modalCrearGA, modalConfirmarGA];
  todosModales.forEach(function (m) {
    if (!m) return;
    m.addEventListener('click', function (e) {
      if (e.target === m) closeModal(m);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      todosModales.forEach(closeModal);
    }
  });

});
