/**
 * ASISTENCIA QR - Lector de Código QR para el Portal Estudiantil
 * Archivo: assets/js/estudiante/lector_qr_alumno.js
 */
document.addEventListener('DOMContentLoaded', () => {
  const btnIniciar = document.getElementById('btnIniciarCamara');
  const btnDetener = document.getElementById('btnDetenerCamara');
  const contenedorVideo = document.getElementById('contenedorVideo');
  const video = document.getElementById('videoScanner');
  const mensajeEstado = document.getElementById('mensajeEstadoScanner');
  const formAsistencia = document.getElementById('formAsistenciaEstudiante');
  const inputCodigo = document.getElementById('inputCodigoEscaneado');

  if (!btnIniciar || !btnDetener || !contenedorVideo || !video || !mensajeEstado || !formAsistencia || !inputCodigo) {
    return;
  }

  let stream = null;
  let detector = null;
  let escaneando = false;
  const matriculaEsperada = (window.MATRICULA_ALUMNO_SESION || '').trim();

  // Emisión de pitido auditivo de éxito mediante Web Audio API
  function reproducirBeepExito() {
    try {
      const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(880, audioCtx.currentTime); // Tono A5
      gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.2);
      osc.connect(gain);
      gain.connect(audioCtx.destination);
      osc.start();
      osc.stop(audioCtx.currentTime + 0.2);
    } catch (_) {
      // Audio no disponible o bloqueado por política del navegador
    }
  }

  function detenerCamara() {
    escaneando = false;
    if (stream) {
      stream.getTracks().forEach((track) => track.stop());
      stream = null;
    }
    video.srcObject = null;
    contenedorVideo.style.display = 'none';
    btnDetener.style.display = 'none';
    btnIniciar.style.display = '';
  }

  async function escanearFrame() {
    if (!escaneando || !detector) return;

    try {
      const codigos = await detector.detect(video);
      if (codigos && codigos.length > 0) {
        const valorCrudo = (codigos[0].rawValue || '').trim();
        if (valorCrudo) {
          // Validar que el código coincida exactamente con la matrícula del alumno en sesión
          if (matriculaEsperada && valorCrudo.toUpperCase() !== matriculaEsperada.toUpperCase()) {
            mensajeEstado.style.color = '#f87171';
            mensajeEstado.textContent = '❌ El código QR mostrado no corresponde a tu matrícula institucional.';
            setTimeout(() => {
              if (escaneando) {
                mensajeEstado.style.color = '#38bdf8';
                mensajeEstado.textContent = 'Apunta tu credencial o código QR frente a la cámara...';
                requestAnimationFrame(escanearFrame);
              }
            }, 2500);
            return;
          }

          // Escaneo exitoso
          reproducirBeepExito();
          detenerCamara();
          mensajeEstado.style.color = '#34d399';
          mensajeEstado.textContent = '✓ Código verificado. Registrando asistencia...';
          inputCodigo.value = valorCrudo;
          btnIniciar.disabled = true;
          formAsistencia.submit();
          return;
        }
      }
    } catch (err) {
      // Error momentáneo al decodificar frame
    }

    if (escaneando) {
      setTimeout(escanearFrame, 200);
    }
  }

  btnIniciar.addEventListener('click', async () => {
    mensajeEstado.style.color = '#cbd5e1';
    mensajeEstado.textContent = 'Iniciando cámara...';

    if (!('BarcodeDetector' in window)) {
      mensajeEstado.style.color = '#f87171';
      mensajeEstado.textContent = 'Tu navegador no soporta lectura automática de QR. Te recomendamos usar Google Chrome o Microsoft Edge.';
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      mensajeEstado.style.color = '#f87171';
      mensajeEstado.textContent = 'No se encontró acceso a la cámara en este dispositivo.';
      return;
    }

    try {
      detector = new BarcodeDetector({ formats: ['qr_code'] });
      
      // Intentar primero con cámara frontal (común en PC/Laptops y selfies) y fallback a trasera
      try {
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
          audio: false
        });
      } catch (_) {
        stream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'environment', width: { ideal: 640 }, height: { ideal: 480 } },
          audio: false
        });
      }

      video.srcObject = stream;
      await video.play();

      escaneando = true;
      contenedorVideo.style.display = '';
      btnIniciar.style.display = 'none';
      btnDetener.style.display = '';
      mensajeEstado.style.color = '#38bdf8';
      mensajeEstado.textContent = 'Coloca tu código QR o credencial en el recuadro verde...';

      escanearFrame();
    } catch (error) {
      detenerCamara();
      mensajeEstado.style.color = '#f87171';
      mensajeEstado.textContent = 'No se pudo acceder a la cámara. Comprueba que hayas concedido los permisos en tu navegador.';
    }
  });

  btnDetener.addEventListener('click', () => {
    detenerCamara();
    mensajeEstado.style.color = '#9499ad';
    mensajeEstado.textContent = 'Cámara detenida.';
  });

  window.addEventListener('pagehide', detenerCamara);
});

