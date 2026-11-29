/**
 * ASISTENCIA QR - Lector de Código QR Multiplataforma (PC, Tablet y Teléfono)
 * Archivo: assets/js/estudiante/lector_qr_alumno.js
 *
 * Soporta:
 *  1. Decodificación híbrida: BarcodeDetector nativo + fallback universal en Canvas 2D (jsQR)
 *     compatible con Windows, macOS, Linux, Android, iPadOS e iOS (Chrome, Edge, Firefox, Safari).
 *  2. Selección inteligente de cámara (webcam en PC/laptop, trasera/frontal en tablet y móvil)
 *     con botón para alternar cámara y selector cuando existen múltiples dispositivos de video.
 *  3. Escaneo alternativo desde archivo de imagen QR (selección, arrastrar y soltar o pegar Ctrl+V)
 *     para computadoras de escritorio sin webcam o cuando el QR está guardado en el mismo equipo.
 */
document.addEventListener('DOMContentLoaded', () => {
  'use strict';

  const btnIniciar = document.getElementById('btnIniciarCamara');
  const btnDetener = document.getElementById('btnDetenerCamara');
  const btnCambiarCamara = document.getElementById('btnCambiarCamara');
  const selectorCamara = document.getElementById('selectorCamara');
  const contenedorSelectorCamara = document.getElementById('contenedorSelectorCamara');
  const contenedorVideo = document.getElementById('contenedorVideo');
  const video = document.getElementById('videoScanner');
  const mensajeEstado = document.getElementById('mensajeEstadoScanner');
  const formAsistencia = document.getElementById('formAsistenciaEstudiante');
  const inputCodigo = document.getElementById('inputCodigoEscaneado');
  const btnSubirImagen = document.getElementById('btnSubirImagenQR');
  const inputArchivoQR = document.getElementById('inputArchivoQR');
  const zonaCargaQR = document.getElementById('zonaCargaQR');

  if (!btnIniciar || !btnDetener || !contenedorVideo || !video || !mensajeEstado || !formAsistencia || !inputCodigo) {
    return;
  }

  let stream = null;
  let detectorNativo = null;
  let soporteNativoVerificado = false;
  let escaneando = false;
  let procesandoEnvio = false;
  let temporizadorEscaneo = null;
  let camarasDisponibles = [];
  let indiceCamaraActual = 0;

  const canvasTrabajo = document.createElement('canvas');
  const contextoTrabajo = canvasTrabajo.getContext('2d', { willReadFrequently: true });
  const matriculaEsperada = String(window.MATRICULA_ALUMNO_SESION || '').trim();

  function actualizarMensaje(texto, tipo) {
    const colores = {
      error: '#f87171',
      exito: '#34d399',
      info: '#38bdf8',
      neutro: '#cbd5e1',
      apagado: '#9499ad'
    };
    mensajeEstado.style.color = colores[tipo] || colores.neutro;
    mensajeEstado.textContent = texto;
  }

  function esDispositivoMovilOTablet() {
    const ua = navigator.userAgent || '';
    if (/Android|iPhone|iPad|iPod|Mobile|Tablet/i.test(ua)) {
      return true;
    }
    // iPadOS 13+ reporta MacIntel pero cuenta con pantalla multitáctil
    if (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) {
      return true;
    }
    return window.matchMedia && window.matchMedia('(pointer: coarse)').matches && window.innerWidth <= 1024;
  }

  function extraerMatriculaDeQR(valorCrudo) {
    const limpio = String(valorCrudo || '').trim();
    if (!limpio) return '';

    // 1. Si el código QR contiene una URL con parámetro matricula, id o m
    if (/^https?:\/\//i.test(limpio)) {
      try {
        const url = new URL(limpio);
        const param = url.searchParams.get('matricula')
          || url.searchParams.get('id')
          || url.searchParams.get('m');
        if (param && param.trim() !== '') {
          return param.trim().toUpperCase();
        }
        const segmentos = url.pathname.split('/').filter(Boolean);
        if (segmentos.length > 0) {
          const ultimo = decodeURIComponent(segmentos[segmentos.length - 1]).trim();
          if (/^[A-Za-z0-9\-_]{4,30}$/.test(ultimo)) {
            return ultimo.toUpperCase();
          }
        }
      } catch (_) {
        // No era una URL válida; continuar con limpieza directa
      }
    }

    // 2. Prefijos comunes en credenciales institucionales (ej. "MATRICULA: 22300123")
    const coincidenciaPrefijo = limpio.match(/^(?:MATR[IÍ]CULA|ALUMNO|ID|CONTROL|NO\.?\s*CONTROL)\s*[:=\-]\s*([A-Za-z0-9\-_]+)$/i);
    if (coincidenciaPrefijo && coincidenciaPrefijo[1]) {
      return coincidenciaPrefijo[1].trim().toUpperCase();
    }

    return limpio.toUpperCase();
  }

  function reproducirBeepExito() {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const audioCtx = new AudioCtx();
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(880, audioCtx.currentTime);
      gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.2);
      osc.connect(gain);
      gain.connect(audioCtx.destination);
      osc.start();
      osc.stop(audioCtx.currentTime + 0.2);
    } catch (_) {
      // Audio bloqueado o no disponible en el dispositivo
    }
  }

  async function inicializarDecodificador() {
    if (!soporteNativoVerificado) {
      soporteNativoVerificado = true;
      if ('BarcodeDetector' in window) {
        try {
          if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
            const formatos = await window.BarcodeDetector.getSupportedFormats();
            if (Array.isArray(formatos) && formatos.includes('qr_code')) {
              detectorNativo = new window.BarcodeDetector({ formats: ['qr_code'] });
            }
          } else {
            detectorNativo = new window.BarcodeDetector({ formats: ['qr_code'] });
          }
        } catch (_) {
          detectorNativo = null;
        }
      }
    }

    return detectorNativo !== null || typeof window.jsQR === 'function';
  }

  function decodificarConCanvas(fuente, anchoOrigen, altoOrigen, conMargenBlanco = false) {
    if (typeof window.jsQR !== 'function' || !contextoTrabajo || anchoOrigen <= 0 || altoOrigen <= 0) {
      return '';
    }

    const maxDimension = 1000;
    let escala = 1;
    if (anchoOrigen > maxDimension || altoOrigen > maxDimension) {
      escala = Math.min(maxDimension / anchoOrigen, maxDimension / altoOrigen);
    }

    const anchoDibujo = Math.max(1, Math.round(anchoOrigen * escala));
    const altoDibujo = Math.max(1, Math.round(altoOrigen * escala));
    const margen = conMargenBlanco ? Math.round(Math.max(anchoDibujo, altoDibujo) * 0.08) : 0;

    canvasTrabajo.width = anchoDibujo + margen * 2;
    canvasTrabajo.height = altoDibujo + margen * 2;

    if (conMargenBlanco) {
      contextoTrabajo.fillStyle = '#FFFFFF';
      contextoTrabajo.fillRect(0, 0, canvasTrabajo.width, canvasTrabajo.height);
    }

    contextoTrabajo.drawImage(fuente, margen, margen, anchoDibujo, altoDibujo);
    const imageData = contextoTrabajo.getImageData(0, 0, canvasTrabajo.width, canvasTrabajo.height);
    const resultado = window.jsQR(imageData.data, imageData.width, imageData.height, {
      inversionAttempts: 'attemptBoth'
    });

    return resultado && resultado.data ? String(resultado.data).trim() : '';
  }

  async function detectarQRDeVideo() {
    if (video.readyState < HTMLMediaElement.HAVE_ENOUGH_DATA) {
      return '';
    }

    if (detectorNativo) {
      try {
        const codigos = await detectorNativo.detect(video);
        if (codigos && codigos.length > 0 && codigos[0].rawValue) {
          return String(codigos[0].rawValue).trim();
        }
      } catch (_) {
        // Si falla BarcodeDetector en escritorio/tablet, usar decodificador Canvas jsQR
      }
    }

    const ancho = video.videoWidth || 0;
    const alto = video.videoHeight || 0;
    if (ancho > 0 && alto > 0) {
      return decodificarConCanvas(video, ancho, alto, false);
    }

    return '';
  }

  async function detectarQRDeImagen(elementoImagen) {
    await inicializarDecodificador();

    if (detectorNativo) {
      try {
        const codigos = await detectorNativo.detect(elementoImagen);
        if (codigos && codigos.length > 0 && codigos[0].rawValue) {
          return String(codigos[0].rawValue).trim();
        }
      } catch (_) {
        // Continuar con jsQR en Canvas
      }
    }

    const ancho = elementoImagen.naturalWidth || elementoImagen.width || 0;
    const alto = elementoImagen.naturalHeight || elementoImagen.height || 0;
    if (ancho <= 0 || alto <= 0) return '';

    // Intento 1: Con margen blanco (quiet zone) para capturas recortadas al borde
    let hallado = decodificarConCanvas(elementoImagen, ancho, alto, true);
    if (hallado) return hallado;

    // Intento 2: Imagen directa sin margen adicional
    hallado = decodificarConCanvas(elementoImagen, ancho, alto, false);
    if (hallado) return hallado;

    // Intento 3: Escala compacta (útil en fotografías de muy alta resolución con ruido)
    if (typeof window.jsQR === 'function' && contextoTrabajo && (ancho > 600 || alto > 600)) {
      const escalaCompacta = Math.min(520 / ancho, 520 / alto);
      const w = Math.max(1, Math.round(ancho * escalaCompacta));
      const h = Math.max(1, Math.round(alto * escalaCompacta));
      const pad = 24;
      canvasTrabajo.width = w + pad * 2;
      canvasTrabajo.height = h + pad * 2;
      contextoTrabajo.fillStyle = '#FFFFFF';
      contextoTrabajo.fillRect(0, 0, canvasTrabajo.width, canvasTrabajo.height);
      contextoTrabajo.drawImage(elementoImagen, pad, pad, w, h);
      const imgData = contextoTrabajo.getImageData(0, 0, canvasTrabajo.width, canvasTrabajo.height);
      const res = window.jsQR(imgData.data, imgData.width, imgData.height, {
        inversionAttempts: 'attemptBoth'
      });
      if (res && res.data) {
        return String(res.data).trim();
      }
    }

    return '';
  }

  function detenerCamara() {
    escaneando = false;
    if (temporizadorEscaneo) {
      clearTimeout(temporizadorEscaneo);
      temporizadorEscaneo = null;
    }
    if (stream) {
      stream.getTracks().forEach((track) => track.stop());
      stream = null;
    }
    video.srcObject = null;
    contenedorVideo.style.display = 'none';
    btnDetener.style.display = 'none';
    if (btnCambiarCamara) {
      btnCambiarCamara.style.display = 'none';
    }
    btnIniciar.style.display = '';
  }

  function procesarValorDetectado(valorCrudo, desdeCamara) {
    if (procesandoEnvio) return true;

    const matriculaExtraida = extraerMatriculaDeQR(valorCrudo);
    if (!matriculaExtraida) return false;

    if (matriculaEsperada && matriculaExtraida !== matriculaEsperada.toUpperCase()) {
      actualizarMensaje(
        'El código QR leído no corresponde a tu matrícula institucional (' + matriculaEsperada + ').',
        'error'
      );
      if (desdeCamara) {
        temporizadorEscaneo = setTimeout(() => {
          if (escaneando) {
            actualizarMensaje('Coloca tu código QR o credencial frente a la cámara...', 'info');
            escanearFrame();
          }
        }, 2400);
      }
      return true;
    }

    procesandoEnvio = true;
    reproducirBeepExito();
    detenerCamara();
    actualizarMensaje('✓ Código QR verificado. Registrando tu asistencia...', 'exito');
    inputCodigo.value = matriculaExtraida;
    btnIniciar.disabled = true;
    if (btnSubirImagen) btnSubirImagen.disabled = true;
    formAsistencia.submit();
    return true;
  }

  async function escanearFrame() {
    if (!escaneando || procesandoEnvio) return;

    try {
      const valorDetectado = await detectarQRDeVideo();
      if (valorDetectado) {
        const atendido = procesarValorDetectado(valorDetectado, true);
        if (atendido) return;
      }
    } catch (_) {
      // Continuar con el siguiente fotograma
    }

    if (escaneando && !procesandoEnvio) {
      temporizadorEscaneo = setTimeout(escanearFrame, 160);
    }
  }

  async function actualizarListaCamaras() {
    if (!navigator.mediaDevices || typeof navigator.mediaDevices.enumerateDevices !== 'function') {
      return;
    }

    try {
      const dispositivos = await navigator.mediaDevices.enumerateDevices();
      camarasDisponibles = dispositivos.filter((d) => d.kind === 'videoinput');

      const pistaActiva = stream && stream.getVideoTracks()[0];
      const idActivo = pistaActiva && pistaActiva.getSettings ? pistaActiva.getSettings().deviceId : '';

      if (idActivo) {
        const idx = camarasDisponibles.findIndex((c) => c.deviceId === idActivo);
        if (idx >= 0) indiceCamaraActual = idx;
      }

      if (selectorCamara && contenedorSelectorCamara) {
        while (selectorCamara.firstChild) {
          selectorCamara.removeChild(selectorCamara.firstChild);
        }

        if (camarasDisponibles.length > 1) {
          camarasDisponibles.forEach((cam, i) => {
            const opt = document.createElement('option');
            opt.value = cam.deviceId;
            opt.textContent = cam.label || ('Cámara ' + (i + 1));
            if (i === indiceCamaraActual) {
              opt.selected = true;
            }
            selectorCamara.appendChild(opt);
          });
          contenedorSelectorCamara.style.display = '';
        } else {
          contenedorSelectorCamara.style.display = 'none';
        }
      }

      if (btnCambiarCamara) {
        btnCambiarCamara.style.display = (escaneando && camarasDisponibles.length > 1) ? '' : 'none';
      }
    } catch (_) {
      // Algunos navegadores restringen enumerateDevices; la cámara principal sigue operando
    }
  }

  async function abrirStreamCamara(deviceIdEspecifico) {
    const intentos = [];

    if (deviceIdEspecifico) {
      intentos.push({
        video: { deviceId: { exact: deviceIdEspecifico }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
      intentos.push({
        video: { deviceId: { exact: deviceIdEspecifico } },
        audio: false
      });
    } else if (esDispositivoMovilOTablet()) {
      // En teléfonos y tablets priorizar cámara trasera para enfocar credencial, con fallback a frontal
      intentos.push({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
      intentos.push({
        video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
      intentos.push({ video: true, audio: false });
    } else {
      // En computadoras de escritorio y laptops solicitar webcam en HD con fallback universal
      intentos.push({
        video: { width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
      intentos.push({ video: true, audio: false });
    }

    let ultimoError = null;
    for (const restriccion of intentos) {
      try {
        return await navigator.mediaDevices.getUserMedia(restriccion);
      } catch (err) {
        ultimoError = err;
      }
    }

    throw ultimoError || new Error('No se pudo abrir la cámara');
  }

  async function iniciarCamara(deviceIdEspecifico = '') {
    if (procesandoEnvio) return;

    actualizarMensaje('Preparando lector de código QR...', 'neutro');

    const listo = await inicializarDecodificador();
    if (!listo) {
      actualizarMensaje(
        'No se pudo inicializar el motor lector de QR. Recarga la página e inténtalo nuevamente.',
        'error'
      );
      return;
    }

    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
      const avisoContexto = !window.isSecureContext
        ? 'El navegador bloquea la cámara en conexiones no seguras (usa localhost o HTTPS), pero puedes seleccionar o pegar la imagen de tu código QR abajo.'
        : 'Este equipo no cuenta con acceso directo a cámara en el navegador. Puedes seleccionar la imagen de tu código QR abajo.';
      actualizarMensaje(avisoContexto, 'error');
      return;
    }

    try {
      if (stream) {
        stream.getTracks().forEach((track) => track.stop());
        stream = null;
      }

      stream = await abrirStreamCamara(deviceIdEspecifico);
      video.srcObject = stream;
      video.setAttribute('playsinline', 'true');
      await video.play();

      escaneando = true;
      contenedorVideo.style.display = '';
      btnIniciar.style.display = 'none';
      btnDetener.style.display = '';

      await actualizarListaCamaras();

      actualizarMensaje('Coloca tu código QR o credencial dentro del recuadro verde...', 'info');
      escanearFrame();
    } catch (error) {
      detenerCamara();
      const nombreErr = (error && error.name) ? error.name : '';
      if (nombreErr === 'NotAllowedError' || nombreErr === 'PermissionDeniedError') {
        actualizarMensaje(
          'Permiso de cámara denegado. Autoriza el acceso en la barra del navegador o usa la opción de subir imagen de tu QR.',
          'error'
        );
      } else if (nombreErr === 'NotFoundError' || nombreErr === 'DevicesNotFoundError') {
        actualizarMensaje(
          'No se detectó ninguna cámara conectada en este dispositivo. Usa el botón de abajo para subir la imagen de tu código QR.',
          'error'
        );
      } else if (nombreErr === 'NotReadableError' || nombreErr === 'TrackStartError') {
        actualizarMensaje(
          'La cámara está siendo utilizada por otra aplicación (Zoom, Teams, otra pestaña). Ciérrala o sube la imagen de tu QR.',
          'error'
        );
      } else {
        actualizarMensaje(
          'No se pudo abrir la cámara en este dispositivo. Puedes subir o pegar la imagen de tu código QR abajo.',
          'error'
        );
      }
    }
  }

  async function procesarArchivoImagenQR(archivo) {
    if (!archivo || procesandoEnvio) return;

    if (!archivo.type || !archivo.type.startsWith('image/')) {
      actualizarMensaje('Selecciona un archivo de imagen válido (PNG, JPG o WEBP) con tu código QR.', 'error');
      return;
    }

    if (archivo.size > 10 * 1024 * 1024) {
      actualizarMensaje('La imagen seleccionada supera el límite de 10 MB.', 'error');
      return;
    }

    actualizarMensaje('Analizando imagen del código QR...', 'neutro');

    const urlObjeto = URL.createObjectURL(archivo);
    try {
      const img = await new Promise((resolve, reject) => {
        const imagen = new Image();
        imagen.onload = () => resolve(imagen);
        imagen.onerror = () => reject(new Error('Imagen inválida'));
        imagen.src = urlObjeto;
      });

      const valorQR = await detectarQRDeImagen(img);
      if (!valorQR) {
        actualizarMensaje(
          'No se detectó ningún código QR legible en la imagen. Asegúrate de que el QR se vea completo y nítido.',
          'error'
        );
        return;
      }

      procesarValorDetectado(valorQR, false);
    } catch (_) {
      actualizarMensaje('No se pudo procesar la imagen seleccionada. Intenta con otra captura de tu QR.', 'error');
    } finally {
      URL.revokeObjectURL(urlObjeto);
      if (inputArchivoQR) {
        inputArchivoQR.value = '';
      }
    }
  }

  // Eventos de cámara
  btnIniciar.addEventListener('click', () => {
    const idSeleccionado = (selectorCamara && selectorCamara.value) ? selectorCamara.value : '';
    iniciarCamara(idSeleccionado);
  });

  btnDetener.addEventListener('click', () => {
    detenerCamara();
    actualizarMensaje('Cámara detenida.', 'apagado');
  });

  if (btnCambiarCamara) {
    btnCambiarCamara.addEventListener('click', () => {
      if (camarasDisponibles.length < 2) return;
      indiceCamaraActual = (indiceCamaraActual + 1) % camarasDisponibles.length;
      const siguienteCamara = camarasDisponibles[indiceCamaraActual];
      if (selectorCamara && siguienteCamara) {
        selectorCamara.value = siguienteCamara.deviceId;
      }
      if (siguienteCamara) {
        iniciarCamara(siguienteCamara.deviceId);
      }
    });
  }

  if (selectorCamara) {
    selectorCamara.addEventListener('change', () => {
      const id = selectorCamara.value;
      const idx = camarasDisponibles.findIndex((c) => c.deviceId === id);
      if (idx >= 0) indiceCamaraActual = idx;
      if (escaneando && id) {
        iniciarCamara(id);
      }
    });
  }

  // Eventos de carga, arrastrar y pegar imagen QR (PC, Tablet y Móvil)
  if (btnSubirImagen && inputArchivoQR) {
    btnSubirImagen.addEventListener('click', () => {
      if (!procesandoEnvio) inputArchivoQR.click();
    });

    inputArchivoQR.addEventListener('change', () => {
      const archivo = inputArchivoQR.files && inputArchivoQR.files[0];
      if (archivo) {
        procesarArchivoImagenQR(archivo);
      }
    });
  }

  if (zonaCargaQR) {
    ['dragenter', 'dragover'].forEach((evento) => {
      zonaCargaQR.addEventListener(evento, (e) => {
        e.preventDefault();
        e.stopPropagation();
        zonaCargaQR.classList.add('is-dragover');
      });
    });

    ['dragleave', 'drop'].forEach((evento) => {
      zonaCargaQR.addEventListener(evento, (e) => {
        e.preventDefault();
        e.stopPropagation();
        zonaCargaQR.classList.remove('is-dragover');
      });
    });

    zonaCargaQR.addEventListener('drop', (e) => {
      const archivo = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
      if (archivo) {
        procesarArchivoImagenQR(archivo);
      }
    });
  }

  // Soporte para pegar captura de QR directamente con Ctrl+V / Cmd+V en computadoras
  document.addEventListener('paste', (e) => {
    if (procesandoEnvio || !e.clipboardData || !e.clipboardData.items) return;
    for (const item of e.clipboardData.items) {
      if (item.type && item.type.startsWith('image/')) {
        const archivo = item.getAsFile();
        if (archivo) {
          e.preventDefault();
          procesarArchivoImagenQR(archivo);
          break;
        }
      }
    }
  });

  window.addEventListener('pagehide', detenerCamara);
});
