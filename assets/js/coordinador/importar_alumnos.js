/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: assets/js/coordinador/importar_alumnos.js
 * Responsabilidad: Manejo de interfaz drag and drop, validación de extensión y tamaño de archivo cliente.
 */

document.addEventListener('DOMContentLoaded', () => {
  const dropzone = document.getElementById('dropzoneAlumnos');
  const archivoInput = document.getElementById('inputArchivoAlumnos');
  const dropzoneEmpty = document.getElementById('dropzoneEmpty');
  const dropzonePreview = document.getElementById('dropzonePreview');
  const fileNameDisplay = document.getElementById('selectedFileName');
  const fileSizeDisplay = document.getElementById('selectedFileSize');
  const removeFileBtn = document.getElementById('removeFileBtn');
  const errorMsg = document.getElementById('archivoAlumnosError');
  const submitBtn = document.getElementById('btnSubmitImportacion') || document.getElementById('btnProcesarImportacion');
  const formImportacion = document.getElementById('formImportarAlumnos');

  const MAX_SIZE_BYTES = 8 * 1024 * 1024; // 8 MB
  const EXTENSIONES_VALIDAS = ['csv', 'txt', 'xlsx', 'xls'];

  const formatearTamano = (bytes) => {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  };

  const mostrarError = (mensaje) => {
    if (!errorMsg) return;
    if (mensaje) {
      errorMsg.textContent = mensaje;
      errorMsg.style.display = 'block';
    } else {
      errorMsg.textContent = '';
      errorMsg.style.display = 'none';
    }
  };

  const obtenerErrorArchivo = (archivo) => {
    if (window.ValidacionQR && window.ValidacionQR.Reglas) {
      return window.ValidacionQR.Reglas.validarArchivo(archivo, {
        extensiones: EXTENSIONES_VALIDAS,
        maxMB: 8
      });
    }

    if (!archivo) {
      return 'Debe seleccionar un archivo para importar.';
    }

    const nombre = archivo.name || '';
    const extension = nombre.slice(((nombre.lastIndexOf('.') - 1) >>> 0) + 2).toLowerCase();

    if (!EXTENSIONES_VALIDAS.includes(extension)) {
      return `El formato ".${extension}" no es admitido. Seleccione un archivo CSV, XLSX o TXT delimitado.`;
    }

    if (archivo.size > MAX_SIZE_BYTES) {
      return 'El archivo supera el límite máximo permitido de 8 MB.';
    }

    return null;
  };

  const actualizarEstadoArchivo = (archivo) => {
    if (formImportacion) formImportacion.classList.toggle('ia-file-ready', Boolean(archivo));
    if (!archivo) {
      if (dropzoneEmpty) dropzoneEmpty.style.display = 'block';
      if (dropzonePreview) dropzonePreview.style.display = 'none';
      if (submitBtn) submitBtn.disabled = true;
      return;
    }

    if (fileNameDisplay) fileNameDisplay.textContent = archivo.name;
    if (fileSizeDisplay) fileSizeDisplay.textContent = formatearTamano(archivo.size);
    if (dropzoneEmpty) dropzoneEmpty.style.display = 'none';
    if (dropzonePreview) dropzonePreview.style.display = 'flex';
    if (submitBtn) submitBtn.disabled = false;
  };

  const procesarArchivo = (archivo) => {
    const error = obtenerErrorArchivo(archivo);
    if (error) {
      if (archivoInput) archivoInput.value = '';
      actualizarEstadoArchivo(null);
      mostrarError(error);
      return false;
    }

    mostrarError('');
    actualizarEstadoArchivo(archivo);
    return true;
  };

  if (archivoInput) {
    archivoInput.addEventListener('change', () => {
      const archivo = archivoInput.files && archivoInput.files[0];
      procesarArchivo(archivo);
    });
  }

  if (dropzone) {
    ['dragenter', 'dragover'].forEach((eventName) => {
      dropzone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('dragover');
      });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
      dropzone.addEventListener(eventName, (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('dragover');
      });
    });

    dropzone.addEventListener('drop', (e) => {
      const dt = e.dataTransfer;
      const archivos = dt ? dt.files : null;
      if (archivos && archivos.length > 0 && archivoInput) {
        if (archivos.length > 1) {
          archivoInput.value = '';
          actualizarEstadoArchivo(null);
          mostrarError('Seleccione un solo archivo (CSV o Excel) por importación.');
          return;
        }

        const archivo = archivos[0];
        const error = obtenerErrorArchivo(archivo);
        if (error) {
          archivoInput.value = '';
          actualizarEstadoArchivo(null);
          mostrarError(error);
          return;
        }

        try {
          archivoInput.files = archivos;
        } catch {
          archivoInput.value = '';
          actualizarEstadoArchivo(null);
          mostrarError('El navegador no pudo adjuntar el archivo arrastrado. Haga clic para seleccionarlo.');
          return;
        }

        procesarArchivo(archivoInput.files[0]);
      }
    });
  }

  if (removeFileBtn) {
    removeFileBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (archivoInput) archivoInput.value = '';
      actualizarEstadoArchivo(null);
      mostrarError('');
    });
  }

  if (formImportacion) {
    formImportacion.addEventListener('submit', (e) => {
      const archivo = archivoInput && archivoInput.files ? archivoInput.files[0] : null;
      const error = obtenerErrorArchivo(archivo);
      if (error) {
        e.preventDefault();
        actualizarEstadoArchivo(null);
        mostrarError(error);
        return;
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="spin">
            <circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle>
            <path d="M12 2a10 10 0 0 1 10 10"></path>
          </svg>
          <span>Procesando archivo...</span>
        `;
      }
    });
  }

  const limpiarResultadosTransitorios = () => {
    document.getElementById('alertaImportacionAlumnos')?.remove();
  };

  // Descarte manual de alertas de resultado post-importación
  document.addEventListener('click', (e) => {
    const btnDismiss = e.target.closest('[data-dismiss-alert]');
    if (!btnDismiss) return;
    const alertBox = btnDismiss.closest('.ia-alert');
    if (alertBox) {
      alertBox.remove();
    }
  });

  // Limpiar únicamente alertas sensibles post-importación al salir de la pestaña;
  // la vista previa (#vistaPreviaImportacionAlumnos) persiste hasta confirmar o descartar.
  window.addEventListener('pagehide', limpiarResultadosTransitorios);
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) limpiarResultadosTransitorios();
  });

  // Evitar que el historial del navegador restaure alertas ya vistas.
  window.addEventListener('pageshow', (event) => {
    if (event.persisted) limpiarResultadosTransitorios();
  });
});
