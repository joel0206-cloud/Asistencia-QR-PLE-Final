/**
 * ASISTENCIA QR - Lector Multiplataforma de Credencial ITSJC (QR 2D + Código de Barras 1D)
 * Archivo: assets/js/estudiante/lector_qr_alumno.js
 *
 * Soporta en cualquier navegador y dispositivo (Chrome, Safari iOS/iPhone, Firefox, Edge, Brave):
 *  1. Decodificación triple multiplataforma (para cámara en vivo e imágenes subidas):
 *     - Motor 1: @zxing/library (BrowserMultiFormatReader / MultiFormatReader) con formatos
 *       QR_CODE, CODE_128, CODE_39, EAN_13, CODABAR e ITF (funciona en Safari iOS, Firefox, Chrome, Edge).
 *     - Motor 2: BarcodeDetector nativo con formatos ['qr_code', 'code_128', 'code_39', 'ean_13', 'codabar', 'itf'].
 *     - Motor 3: jsQR en Canvas 2D con preprocesamiento de quiet-zone y escalas múltiples.
 *  2. Validación dual de credencial institucional ITSJC:
 *     - Prioridad 1 (Matrícula): Coincidencia con window.MATRICULA_ALUMNO_SESION (desde código de barras 1D o QR).
 *     - Prioridad 2 (QR 2D oficial ITSJC): Coincidencia con el nombre completo normalizado
 *       (window.NOMBRE_ALUMNO_SESION) acompañado de "TIPO DE SANGRE" o "NSS".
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
  let lectorZXing = null;
  let soporteVerificado = false;
  let escaneando = false;
  let procesandoEnvio = false;
  let temporizadorEscaneo = null;
  let camarasDisponibles = [];
  let indiceCamaraActual = 0;

  const canvasTrabajo = document.createElement('canvas');
  const contextoTrabajo = canvasTrabajo.getContext('2d', { willReadFrequently: true });

  const FORMATOS_NATIVOS_DESEADOS = ['qr_code', 'code_128', 'code_39', 'ean_13', 'codabar', 'itf'];

  function normalizarTexto(str) {
    return String(str || '')
      .replace(/[Ññ]/g, 'N')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toUpperCase()
      .replace(/\s+/g, ' ')
      .trim();
  }

  const matriculaEsperada = normalizarTexto(window.MATRICULA_ALUMNO_SESION || '');
  const nombreEsperado = normalizarTexto(window.NOMBRE_ALUMNO_SESION || '');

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
    if (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1) {
      return true;
    }
    return window.matchMedia && window.matchMedia('(pointer: coarse)').matches && window.innerWidth <= 1024;
  }

  function extraerMatriculaCandidata(valorCrudo) {
    const limpio = String(valorCrudo || '').trim();
    if (!limpio) return '';

    // 1. Si es una URL con parámetro matricula, id o m, o último segmento de ruta
    if (/^https?:\/\//i.test(limpio)) {
      try {
        const url = new URL(limpio);
        const param = url.searchParams.get('matricula')
          || url.searchParams.get('id')
          || url.searchParams.get('m');
        if (param && param.trim() !== '') {
          return normalizarTexto(param);
        }
        const segmentos = url.pathname.split('/').filter(Boolean);
        if (segmentos.length > 0) {
          const ultimo = decodeURIComponent(segmentos[segmentos.length - 1]).trim();
          if (/^[A-Za-z0-9\-_]{4,30}$/.test(ultimo)) {
            return normalizarTexto(ultimo);
          }
        }
      } catch (_) {
        // Continuar con evaluación de texto
      }
    }

    // 2. Etiqueta explícita (ej. "MATRICULA: 24180062" o "NO. CONTROL: 24180062" en cualquier parte del texto)
    const coincidenciaEtiqueta = limpio.match(/(?:MATR[IÍ]CULA|ALUMNO|ID|CONTROL|NO\.?\s*CONTROL)\s*[:=\-]\s*([A-Za-z0-9\-_]{4,30})/i);
    if (coincidenciaEtiqueta && coincidenciaEtiqueta[1]) {
      return normalizarTexto(coincidenciaEtiqueta[1]);
    }

    // 3. Si el código contiene directamente la matrícula esperada como token completo
    const textoNorm = normalizarTexto(limpio);
    if (matriculaEsperada && textoNorm === matriculaEsperada) {
      return matriculaEsperada;
    }
    if (matriculaEsperada && matriculaEsperada.length >= 4) {
      const patronMatricula = new RegExp('(?:^|[^A-Z0-9])' + matriculaEsperada.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?:$|[^A-Z0-9])');
      if (patronMatricula.test(textoNorm)) {
        return matriculaEsperada;
      }
    }

    return textoNorm;
  }

  function coincideNombrePorPalabras(textoQrCrudo, nombreSesionNorm) {
    const segmentoNombre = String(textoQrCrudo || '').split(',')[0] || '';
    const segmentoLimpio = normalizarTexto(segmentoNombre).replace(/[^A-Z0-9]+/g, ' ').trim();
    const nombreLimpio = normalizarTexto(nombreSesionNorm).replace(/[^A-Z0-9]+/g, ' ').trim();

    if (!segmentoLimpio || !nombreLimpio) {
      return false;
    }

    const palabrasQr = segmentoLimpio.split(/\s+/).filter(Boolean);
    const palabrasAlumno = nombreLimpio.split(/\s+/).filter(Boolean);

    if (palabrasQr.length === 0 || palabrasAlumno.length === 0) {
      return false;
    }

    const disponibles = palabrasQr.slice();
    for (const palabra of palabrasAlumno) {
      const idx = disponibles.indexOf(palabra);
      if (idx === -1) {
        return false;
      }
      disponibles.splice(idx, 1);
    }

    return true;
  }

  /**
   * Evalúa una lista de códigos crudos detectados en un mismo frame o imagen.
   * - Prioridad 1 (Matrícula): Coincidencia con la matrícula de sesión (código de barras 1D o QR con matrícula).
   * - Prioridad 2 (QR oficial ITSJC): El segmento inicial (antes de la primera coma) contiene todas las
   *   palabras del nombre del alumno en sesión sin depender del orden, junto con "TIPO DE SANGRE" o "NSS".
   *
   * Devuelve:
   * - { valido: true, valorEnviar: string } si alguno coincide.
   * - { valido: false, motivo: string } si se detectaron códigos pero ninguno pertenece al alumno.
   */
  function evaluarCodigosDetectados(listaValoresCrudos) {
    const valores = (Array.isArray(listaValoresCrudos) ? listaValoresCrudos : [listaValoresCrudos])
      .map((v) => String(v || '').trim())
      .filter(Boolean);

    if (valores.length === 0) {
      return null;
    }

    // Prioridad 1: Buscar coincidencia por Matrícula (1D Barcode o QR con matrícula)
    for (const crudo of valores) {
      const candidata = extraerMatriculaCandidata(crudo);
      if (matriculaEsperada && candidata === matriculaEsperada) {
        return {
          valido: true,
          valorEnviar: matriculaEsperada
        };
      }
    }

    // Prioridad 2: Buscar coincidencia por QR 2D oficial de la credencial ITSJC (Nombre por palabras + TIPO DE SANGRE / NSS)
    for (const crudo of valores) {
      const textoNorm = normalizarTexto(crudo);
      const tieneIndicadorCredencial = textoNorm.includes('TIPO DE SANGRE') || textoNorm.includes('NSS');
      if (nombreEsperado && tieneIndicadorCredencial && coincideNombrePorPalabras(crudo, nombreEsperado)) {
        return {
          valido: true,
          valorEnviar: crudo
        };
      }
    }

    return {
      valido: false,
      motivo: 'El código leído no corresponde a tu credencial institucional (' + (matriculaEsperada || 'tu cuenta') + ').'
    };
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
    } catch (_) {}
  }

  function crearLectorZXingMultiFormato() {
    if (!window.ZXing) return null;
    try {
      const ZX = window.ZXing;
      const hints = new Map();
      if (ZX.BarcodeFormat && ZX.DecodeHintType) {
        const formatos = [
          ZX.BarcodeFormat.QR_CODE,
          ZX.BarcodeFormat.CODE_128,
          ZX.BarcodeFormat.CODE_39,
          ZX.BarcodeFormat.EAN_13,
          ZX.BarcodeFormat.CODABAR,
          ZX.BarcodeFormat.ITF
        ].filter((f) => f !== undefined);
        if (formatos.length > 0) {
          hints.set(ZX.DecodeHintType.POSSIBLE_FORMATS, formatos);
        }
        hints.set(ZX.DecodeHintType.TRY_HARDER, true);
      }

      if (typeof ZX.BrowserMultiFormatReader === 'function') {
        return new ZX.BrowserMultiFormatReader(hints);
      }
      if (typeof ZX.MultiFormatReader === 'function') {
        const reader = new ZX.MultiFormatReader();
        reader.setHints(hints);
        return reader;
      }
    } catch (_) {}
    return null;
  }

  async function inicializarDecodificador() {
    if (!soporteVerificado) {
      soporteVerificado = true;

      // 1. Inicializar ZXing multiplataforma (1D + 2D en Safari iOS, Firefox, Chrome, Edge)
      lectorZXing = crearLectorZXingMultiFormato();

      // 2. Inicializar BarcodeDetector nativo con todos los formatos 1D y 2D soportados
      if ('BarcodeDetector' in window) {
        try {
          if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
            const soportados = await window.BarcodeDetector.getSupportedFormats();
            if (Array.isArray(soportados)) {
              const formatosActivos = FORMATOS_NATIVOS_DESEADOS.filter((f) => soportados.includes(f));
              if (formatosActivos.length > 0) {
                detectorNativo = new window.BarcodeDetector({ formats: formatosActivos });
              }
            }
          } else {
            detectorNativo = new window.BarcodeDetector({ formats: FORMATOS_NATIVOS_DESEADOS });
          }
        } catch (_) {
          try {
            detectorNativo = new window.BarcodeDetector({ formats: ['qr_code'] });
          } catch (__) {
            detectorNativo = null;
          }
        }
      }
    } else if (!lectorZXing && window.ZXing) {
      lectorZXing = crearLectorZXingMultiFormato();
    }

    return lectorZXing !== null || detectorNativo !== null || typeof window.jsQR === 'function';
  }

  function decodificarCanvasConZXing() {
    if (!lectorZXing || !window.ZXing || canvasTrabajo.width <= 0 || canvasTrabajo.height <= 0) {
      return '';
    }
    try {
      const ZX = window.ZXing;
      if (typeof ZX.HTMLCanvasElementLuminanceSource === 'function'
          && typeof ZX.BinaryBitmap === 'function'
          && typeof ZX.HybridBinarizer === 'function') {
        const luminance = new ZX.HTMLCanvasElementLuminanceSource(canvasTrabajo);
        const bitmap = new ZX.BinaryBitmap(new ZX.HybridBinarizer(luminance));
        const res = typeof lectorZXing.decodeBitmap === 'function'
          ? lectorZXing.decodeBitmap(bitmap)
          : (typeof lectorZXing.decode === 'function' ? lectorZXing.decode(bitmap) : null);
        if (res && typeof res.getText === 'function' && res.getText()) {
          return String(res.getText()).trim();
        }
        if (res && res.text) {
          return String(res.text).trim();
        }
      }
    } catch (_) {
      // No se encontró código en este pase de ZXing
    }
    return '';
  }

  function prepararCanvasConFuente(fuente, anchoOrigen, altoOrigen, maxDimension, conMargenBlanco) {
    if (!contextoTrabajo || anchoOrigen <= 0 || altoOrigen <= 0) {
      return false;
    }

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
    return true;
  }

  function prepararCanvasRotado(fuente, anchoOrigen, altoOrigen, anguloGrados, maxDimension) {
    if (!contextoTrabajo || anchoOrigen <= 0 || altoOrigen <= 0) {
      return false;
    }

    let escala = 1;
    if (anchoOrigen > maxDimension || altoOrigen > maxDimension) {
      escala = Math.min(maxDimension / anchoOrigen, maxDimension / altoOrigen);
    }

    const anchoDibujo = Math.max(1, Math.round(anchoOrigen * escala));
    const altoDibujo = Math.max(1, Math.round(altoOrigen * escala));
    const rad = (anguloGrados * Math.PI) / 180;
    const absCos = Math.abs(Math.cos(rad));
    const absSin = Math.abs(Math.sin(rad));

    const anchoRotado = Math.ceil(anchoDibujo * absCos + altoDibujo * absSin);
    const altoRotado = Math.ceil(anchoDibujo * absSin + altoDibujo * absCos);
    const margen = Math.round(Math.max(anchoRotado, altoRotado) * 0.06);

    canvasTrabajo.width = anchoRotado + margen * 2;
    canvasTrabajo.height = altoRotado + margen * 2;

    contextoTrabajo.fillStyle = '#FFFFFF';
    contextoTrabajo.fillRect(0, 0, canvasTrabajo.width, canvasTrabajo.height);

    contextoTrabajo.save();
    contextoTrabajo.translate(canvasTrabajo.width / 2, canvasTrabajo.height / 2);
    contextoTrabajo.rotate(rad);
    contextoTrabajo.drawImage(fuente, -anchoDibujo / 2, -altoDibujo / 2, anchoDibujo, altoDibujo);
    contextoTrabajo.restore();

    return true;
  }

  function decodificarCanvasActual() {
    const hallados = [];

    // 1. ZXing (soporta QR 2D + Code 128 / Code 39 / EAN-13 / Codabar / ITF 1D)
    const textoZXing = decodificarCanvasConZXing();
    if (textoZXing) {
      hallados.push(textoZXing);
    }

    // 2. jsQR (respaldo especializado en QR 2D)
    if (typeof window.jsQR === 'function' && contextoTrabajo && canvasTrabajo.width > 0 && canvasTrabajo.height > 0) {
      try {
        const imageData = contextoTrabajo.getImageData(0, 0, canvasTrabajo.width, canvasTrabajo.height);
        const resultado = window.jsQR(imageData.data, imageData.width, imageData.height, {
          inversionAttempts: 'attemptBoth'
        });
        if (resultado && resultado.data) {
          const textoQr = String(resultado.data).trim();
          if (textoQr && !hallados.includes(textoQr)) {
            hallados.push(textoQr);
          }
        }
      } catch (_) {}
    }

    return hallados;
  }

  async function detectarCodigosDeVideo() {
    if (video.readyState < HTMLMediaElement.HAVE_ENOUGH_DATA) {
      return [];
    }

    const detectados = [];

    // 1. BarcodeDetector nativo (puede detectar simultáneamente el 1D y el 2D de la credencial en un solo frame)
    if (detectorNativo) {
      try {
        const codigos = await detectorNativo.detect(video);
        if (Array.isArray(codigos)) {
          for (const item of codigos) {
            if (item && item.rawValue) {
              const val = String(item.rawValue).trim();
              if (val && !detectados.includes(val)) {
                detectados.push(val);
              }
            }
          }
        }
      } catch (_) {}
    }

    // 2. ZXing + jsQR sobre Canvas 2D (esencial para Safari iOS, Firefox y respaldo general)
    const ancho = video.videoWidth || 0;
    const alto = video.videoHeight || 0;
    if (ancho > 0 && alto > 0) {
      if (prepararCanvasConFuente(video, ancho, alto, 1000, false)) {
        for (const cod of decodificarCanvasActual()) {
          if (!detectados.includes(cod)) {
            detectados.push(cod);
          }
        }
      }
    }

    return detectados;
  }

  async function detectarCodigosDeImagen(elementoImagen) {
    await inicializarDecodificador();

    const detectados = [];
    const agregarSiNuevo = (val) => {
      const limpio = String(val || '').trim();
      if (limpio && !detectados.includes(limpio)) {
        detectados.push(limpio);
      }
    };

    // 1. BarcodeDetector nativo sobre la imagen completa
    if (detectorNativo) {
      try {
        const codigos = await detectorNativo.detect(elementoImagen);
        if (Array.isArray(codigos)) {
          codigos.forEach((c) => {
            if (c && c.rawValue) agregarSiNuevo(c.rawValue);
          });
        }
      } catch (_) {}
    }

    // 2. ZXing decodeFromImageElement directo si está disponible
    if (lectorZXing && typeof lectorZXing.decodeFromImageElement === 'function') {
      try {
        const resImg = await lectorZXing.decodeFromImageElement(elementoImagen);
        if (resImg) {
          agregarSiNuevo(typeof resImg.getText === 'function' ? resImg.getText() : resImg.text);
        }
      } catch (_) {}
    }

    const ancho = elementoImagen.naturalWidth || elementoImagen.width || 0;
    const alto = elementoImagen.naturalHeight || elementoImagen.height || 0;
    if (ancho <= 0 || alto <= 0) {
      return detectados;
    }

    // 3. Múltiples pasadas en Canvas (con margen blanco, sin margen y escala compacta) usando ZXing + jsQR
    const configuraciones = [
      { maxDim: 1200, margen: true },
      { maxDim: 1200, margen: false },
      { maxDim: 640, margen: true }
    ];

    for (const cfg of configuraciones) {
      if (prepararCanvasConFuente(elementoImagen, ancho, alto, cfg.maxDim, cfg.margen)) {
        decodificarCanvasActual().forEach(agregarSiNuevo);
      }
      // Si ya tenemos un código válido para este alumno, no necesitamos más pasadas
      const preEval = evaluarCodigosDetectados(detectados);
      if (preEval && preEval.valido) {
        return detectados;
      }
    }

    // 4. Cascada automática de rotaciones (90°, 45°, -45°) para fotos verticales o en diagonal
    const angulosRotacion = [90, 45, -45];
    for (const angulo of angulosRotacion) {
      if (!prepararCanvasRotado(elementoImagen, ancho, alto, angulo, 1200)) {
        continue;
      }

      if (detectorNativo) {
        try {
          const codigosRotados = await detectorNativo.detect(canvasTrabajo);
          if (Array.isArray(codigosRotados)) {
            codigosRotados.forEach((c) => {
              if (c && c.rawValue) agregarSiNuevo(c.rawValue);
            });
          }
        } catch (_) {}
      }

      decodificarCanvasActual().forEach(agregarSiNuevo);

      const evalRotada = evaluarCodigosDetectados(detectados);
      if (evalRotada && evalRotada.valido) {
        return detectados;
      }
    }

    return detectados;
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

  function procesarCodigosDetectados(listaCodigos, desdeCamara) {
    if (procesandoEnvio) return true;

    const evaluacion = evaluarCodigosDetectados(listaCodigos);
    if (!evaluacion) return false;

    if (!evaluacion.valido) {
      actualizarMensaje(evaluacion.motivo, 'error');
      if (desdeCamara) {
        temporizadorEscaneo = setTimeout(() => {
          if (escaneando) {
            actualizarMensaje('Coloca tu credencial (QR o código de barras) frente a la cámara...', 'info');
            escanearFrame();
          }
        }, 2200);
      }
      return true;
    }

    procesandoEnvio = true;
    reproducirBeepExito();
    detenerCamara();
    actualizarMensaje('✓ Credencial verificada. Registrando tu asistencia...', 'exito');
    inputCodigo.value = evaluacion.valorEnviar;
    btnIniciar.disabled = true;
    if (btnSubirImagen) btnSubirImagen.disabled = true;
    formAsistencia.submit();
    return true;
  }

  async function escanearFrame() {
    if (!escaneando || procesandoEnvio) return;

    try {
      const codigosDetectados = await detectarCodigosDeVideo();
      if (codigosDetectados.length > 0) {
        const atendido = procesarCodigosDetectados(codigosDetectados, true);
        if (atendido) return;
      }
    } catch (_) {}

    if (escaneando && !procesandoEnvio) {
      temporizadorEscaneo = setTimeout(escanearFrame, 150);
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
    } catch (_) {}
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
      intentos.push({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
      intentos.push({
        video: { facingMode: { ideal: 'environment' } },
        audio: false
      });
      intentos.push({
        video: { facingMode: 'user' },
        audio: false
      });
      intentos.push({ video: true, audio: false });
    } else {
      intentos.push({
        video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } },
        audio: false
      });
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

    actualizarMensaje('Preparando lector de credencial (QR y código de barras)...', 'neutro');

    const listo = await inicializarDecodificador();
    if (!listo) {
      actualizarMensaje(
        'No se pudo inicializar el motor lector. Recarga la página e inténtalo nuevamente.',
        'error'
      );
      return;
    }

    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
      const avisoContexto = !window.isSecureContext
        ? 'El navegador bloquea la cámara en conexiones no seguras (usa localhost o HTTPS), pero puedes seleccionar o pegar la imagen de tu credencial/QR abajo.'
        : 'Este equipo no cuenta con acceso directo a cámara en el navegador. Puedes seleccionar la imagen de tu credencial/QR abajo.';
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
      video.setAttribute('webkit-playsinline', 'true');
      video.setAttribute('autoplay', 'true');
      video.muted = true;
      await video.play();

      escaneando = true;
      contenedorVideo.style.display = '';
      btnIniciar.style.display = 'none';
      btnDetener.style.display = '';

      await actualizarListaCamaras();

      actualizarMensaje('Coloca tu credencial (QR o código de barras) dentro del recuadro...', 'info');
      escanearFrame();
    } catch (error) {
      detenerCamara();
      const nombreErr = (error && error.name) ? error.name : '';
      if (nombreErr === 'NotAllowedError' || nombreErr === 'PermissionDeniedError') {
        actualizarMensaje(
          'Permiso de cámara denegado. Autoriza el acceso en la barra del navegador o sube una foto de tu credencial/QR abajo.',
          'error'
        );
      } else if (nombreErr === 'NotFoundError' || nombreErr === 'DevicesNotFoundError') {
        actualizarMensaje(
          'No se detectó ninguna cámara conectada en este dispositivo. Usa el botón de abajo para subir la imagen de tu credencial o QR.',
          'error'
        );
      } else if (nombreErr === 'NotReadableError' || nombreErr === 'TrackStartError') {
        actualizarMensaje(
          'La cámara está siendo utilizada por otra aplicación (Zoom, Teams, otra pestaña). Ciérrala o sube la imagen de tu credencial/QR.',
          'error'
        );
      } else {
        actualizarMensaje(
          'No se pudo abrir la cámara en este dispositivo. Puedes subir o pegar la imagen de tu credencial/QR abajo.',
          'error'
        );
      }
    }
  }

  async function procesarArchivoImagenQR(archivo) {
    if (!archivo || procesandoEnvio) return;

    if (!archivo.type || !archivo.type.startsWith('image/')) {
      actualizarMensaje('Selecciona un archivo de imagen válido (PNG, JPG o WEBP) con tu código QR o credencial.', 'error');
      return;
    }

    if (archivo.size > 10 * 1024 * 1024) {
      actualizarMensaje('La imagen seleccionada supera el límite de 10 MB.', 'error');
      return;
    }

    actualizarMensaje('Analizando imagen de tu credencial / código QR...', 'neutro');

    const urlObjeto = URL.createObjectURL(archivo);
    try {
      const img = await new Promise((resolve, reject) => {
        const imagen = new Image();
        imagen.onload = () => resolve(imagen);
        imagen.onerror = () => reject(new Error('Imagen inválida'));
        imagen.src = urlObjeto;
      });

      const codigos = await detectarCodigosDeImagen(img);
      if (!codigos || codigos.length === 0) {
        actualizarMensaje(
          'No se detectó ningún código QR ni código de barras legible en la imagen. Asegúrate de que se vea completo y nítido.',
          'error'
        );
        return;
      }

      procesarCodigosDetectados(codigos, false);
    } catch (_) {
      actualizarMensaje('No se pudo procesar la imagen seleccionada. Intenta con otra captura de tu credencial o QR.', 'error');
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

  // Soporte para pegar captura directamente con Ctrl+V / Cmd+V en computadoras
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
