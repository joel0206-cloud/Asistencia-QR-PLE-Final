/**
 * ASISTENCIA QR - Biblioteca Centralizada de Validación de Formularios
 * Archivo: assets/js/compartido/validaciones.js
 * Espacio de nombres global: window.ValidacionQR
 *
 * Responsabilidad:
 *   Validar del lado del navegador todos los formularios del sistema (Login, Panel del
 *   Coordinador, Portal Docente y futuros paneles como Área Académica y Alumnos),
 *   ofreciendo retroalimentación inmediata y accesible (aria-invalid, aria-describedby)
 *   sin sustituir las validaciones de seguridad del servidor en PHP/PDO.
 */

(function (window, document) {
  'use strict';

  // Evitar redefinición si el script se incluye más de una vez por error
  if (window.ValidacionQR) {
    return;
  }

  let contadorIdInterno = 1;

  /* ==========================================================================
     1. Utilidades de Normalización y Conteo
     ========================================================================== */

  /**
   * Recorta espacios extremos y colapsa múltiples espacios internos en uno solo.
   */
  function limpiarEspacios(valor) {
    return String(valor ?? '').trim().replace(/\s+/g, ' ');
  }

  /**
   * Calcula la longitud real en puntos de código Unicode.
   */
  function longitudUnicode(valor) {
    return [...String(valor ?? '')].length;
  }

  /**
   * Extrae únicamente los dígitos numéricos (0-9) de una cadena.
   */
  function extraerDigitos(valor) {
    return String(valor ?? '').replace(/\D+/g, '');
  }

  /**
   * Formatea una cadena de 10 dígitos al formato visual institucional: "972 109 2922".
   * Si no tiene exactamente 10 dígitos, devuelve el valor limpio de espacios extra.
   */
  function formatearTelefonoVisual(valor) {
    const limpio = limpiarEspacios(valor);
    const digitos = extraerDigitos(limpio);
    if (digitos.length === 10 && /^[0-9\s\-()]+$/.test(limpio)) {
      return `${digitos.slice(0, 3)} ${digitos.slice(3, 6)} ${digitos.slice(6, 10)}`;
    }
    return limpio;
  }

  /* ==========================================================================
     2. Validadores Puros por Regla de Negocio Confirmada
     (Retornan '' si es válido, o el mensaje de error si es inválido)
     ========================================================================== */

  const Reglas = {
    /**
     * Valida que el semestre sea un número entero estricto entre 1 y 9 (ambos incluidos).
     * Rechaza decimales, signos, ceros y valores >= 10.
     */
    validarSemestre(valor, min = 1, max = 9) {
      const str = String(valor ?? '').trim();
      if (str === '') {
        return `El semestre es obligatorio (número entero entre ${min} y ${max}).`;
      }
      if (!/^\d+$/.test(str)) {
        return `El semestre debe ser un número entero sin decimales entre ${min} y ${max}.`;
      }
      const num = Number(str);
      if (!Number.isInteger(num) || num < min || num > max) {
        return `El semestre debe estar entre ${min} y ${max}.`;
      }
      return '';
    },

    /**
     * Valida teléfono institucional: exactamente 10 dígitos numéricos.
     * Formato visual: "972 109 2922". No permite anteponer código de país (+52 / 52 de 12 dígitos).
     */
    validarTelefono(valor) {
      const str = limpiarEspacios(valor);
      if (str === '') {
        return 'El número telefónico es obligatorio.';
      }
      if (str.startsWith('+')) {
        return 'No incluya el prefijo internacional (+52). Ingrese solo los 10 dígitos (ej. 972 109 2922).';
      }
      if (!/^[0-9\s\-()]+$/.test(str)) {
        return 'El teléfono solo puede contener números y espacios (ej. 972 109 2922).';
      }
      const digitos = extraerDigitos(str);
      if (digitos.length === 12 && digitos.startsWith('52')) {
        return 'No agregue el código de país 52. Ingrese únicamente los 10 dígitos del número.';
      }
      if (digitos.length !== 10) {
        return `El teléfono debe contener exactamente 10 dígitos (actualmente tiene ${digitos.length}). Ejemplo: 972 109 2922.`;
      }
      return '';
    },

    /**
     * Valida que el correo tenga formato válido y pertenezca estrictamente al dominio @itsjc.edu.mx.
     */
    validarCorreoInstitucional(valor, maxLen = 100) {
      const str = String(valor ?? '').trim().toLowerCase();
      if (str === '') {
        return 'El correo institucional es obligatorio.';
      }
      if (longitudUnicode(str) > maxLen) {
        return `El correo institucional no puede exceder los ${maxLen} caracteres.`;
      }
      const regexEmailBasico = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!regexEmailBasico.test(str)) {
        return 'Ingrese un formato de correo electrónico válido.';
      }
      if (!str.endsWith('@itsjc.edu.mx')) {
        return 'El correo institucional debe terminar obligatoriamente en @itsjc.edu.mx.';
      }
      const usuarioLocal = str.slice(0, -'@itsjc.edu.mx'.length);
      if (!usuarioLocal || !/^[a-z0-9._\-]+$/i.test(usuarioLocal)) {
        return 'El nombre de usuario del correo institucional contiene caracteres no permitidos.';
      }
      return '';
    },

    /**
     * Valida formato de correo electrónico general (para campos que no exijan dominio fijo).
     */
    validarCorreoGeneral(valor, maxLen = 120) {
      const str = String(valor ?? '').trim().toLowerCase();
      if (str === '') {
        return 'El correo electrónico es obligatorio.';
      }
      if (longitudUnicode(str) > maxLen) {
        return `El correo electrónico no puede superar los ${maxLen} caracteres.`;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str)) {
        return 'Ingrese un correo electrónico válido.';
      }
      return '';
    },

    /**
     * Valida matrícula estudiantil: 3 a 30 caracteres alfanuméricos, guion o guion bajo.
     */
    validarMatricula(valor) {
      const str = String(valor ?? '').trim().toUpperCase();
      if (str === '') {
        return 'La matrícula del alumno es obligatoria.';
      }
      const len = longitudUnicode(str);
      if (len < 3 || len > 30) {
        return 'La matrícula debe tener entre 3 y 30 caracteres.';
      }
      if (!/^[A-Z0-9\-_]+$/i.test(str)) {
        return 'La matrícula solo puede contener letras sin acento, números y guiones (- o _).';
      }
      return '';
    },

    /**
     * Valida número / clave de docente: 3 a 30 caracteres alfanuméricos, guion o guion bajo.
     */
    validarNumeroDocente(valor) {
      const str = String(valor ?? '').trim().toUpperCase();
      if (str === '') {
        return 'El número de docente es obligatorio.';
      }
      const len = longitudUnicode(str);
      if (len < 3 || len > 30) {
        return 'El número de docente debe tener entre 3 y 30 caracteres.';
      }
      if (!/^[A-Z0-9\-_]+$/.test(str)) {
        return 'Use de 3 a 30 caracteres: letras sin acento, números, guion (-) o guion bajo (_), sin espacios.';
      }
      return '';
    },

    /**
     * Valida nombres y apellidos de personas (Unicode con tildes, diéresis y eñes).
     */
    validarPersona(valor, etiqueta = 'El nombre', min = 2, max = 80) {
      const str = limpiarEspacios(valor);
      if (str === '') {
        return `${etiqueta} es obligatorio.`;
      }
      const len = longitudUnicode(str);
      if (len < min || len > max) {
        return `${etiqueta} debe tener entre ${min} y ${max} caracteres.`;
      }
      const patronPersona = /^\p{L}[\p{L}\p{M}' .-]*$/u;
      if (!patronPersona.test(str)) {
        return `${etiqueta} solo puede contener letras, espacios, apóstrofo, punto o guion.`;
      }
      return '';
    },

    /**
     * Valida grupo académico o grupo de inglés (1 a 30 caracteres).
     */
    validarGrupo(valor, max = 30) {
      const str = limpiarEspacios(valor);
      if (str === '') {
        return 'El nombre o clave del grupo es obligatorio.';
      }
      if (longitudUnicode(str) > max) {
        return `El grupo no puede exceder los ${max} caracteres.`;
      }
      return '';
    },

    /**
     * Valida grupo académico institucional de alumno (ej. 602 - A, 302 - E, 404 - C).
     */
    validarGrupoAcademico(valor, opciones = {}) {
      const str = String(valor ?? '').trim();
      if (str === '' || str === '---') {
        return 'Debe seleccionar carrera, semestre y modalidad para determinar el grupo académico.';
      }
      if (str.includes('pendiente')) {
        return 'La carrera seleccionada no tiene terminación institucional configurada.';
      }
      if (str.includes('no existe') || str.includes('no está activo')) {
        return 'El grupo académico no existe o no está activo en el catálogo institucional.';
      }
      if (str.includes('(Dato heredado)')) {
        return '';
      }
      const patronGrupo = /^[1-9]\d{2}\s*-\s*[A-Z]$/i;
      if (!patronGrupo.test(str)) {
        return 'El grupo académico no tiene un formato institucional válido (ej. 105-E).';
      }
      if (opciones.requerirId && !opciones.idGrupo) {
        return 'El grupo académico no está verificado en el catálogo institucional.';
      }
      return '';
    },

    /**
     * Valida código de nivel de inglés (ej. A1-1, B2, C1).
     */
    validarCodigoNivel(valor, max = 10) {
      const str = String(valor ?? '').trim().toUpperCase();
      if (str === '') {
        return 'El código del nivel es obligatorio.';
      }
      if (longitudUnicode(str) > max) {
        return `El código del nivel no puede superar los ${max} caracteres.`;
      }
      if (!/^[A-Z0-9\-_]+$/.test(str)) {
        return 'El código solo puede contener letras mayúsculas, números, guiones (-) y guiones bajos (_).';
      }
      return '';
    },

    /**
     * Valida nombre de periodo escolar (3 a 80 caracteres).
     */
    validarNombrePeriodo(valor, min = 3, max = 80) {
      const str = limpiarEspacios(valor);
      if (str === '') {
        return 'El nombre del periodo escolar es obligatorio.';
      }
      const len = longitudUnicode(str);
      if (len < min || len > max) {
        return `El nombre del periodo debe tener entre ${min} y ${max} caracteres.`;
      }
      return '';
    },

    /**
     * Valida nombre de carrera académica (3 a 120 caracteres).
     * No aplica expresiones regulares restrictivas para permitir nombres institucionales válidos.
     */
    validarNombreCarrera(valor, min = 3, max = 120) {
      const str = limpiarEspacios(valor);
      if (str === '') {
        return 'El nombre de la carrera es obligatorio.';
      }
      const len = longitudUnicode(str);
      if (len < min || len > max) {
        return `El nombre de la carrera debe tener entre ${min} y ${max} caracteres.`;
      }
      return '';
    },

    /**
     * Valida una fecha en formato AAAA-MM-DD verificando que exista en el calendario.
     */
    validarFecha(valor, etiqueta = 'La fecha') {
      const str = String(valor ?? '').trim();
      if (str === '') {
        return `${etiqueta} es obligatoria.`;
      }
      if (!/^\d{4}-\d{2}-\d{2}$/.test(str)) {
        return `${etiqueta} debe tener un formato válido (AAAA-MM-DD).`;
      }
      const partes = str.split('-').map(Number);
      const anio = partes[0];
      const mes = partes[1];
      const dia = partes[2];
      const fechaObj = new Date(anio, mes - 1, dia);
      if (
        fechaObj.getFullYear() !== anio ||
        fechaObj.getMonth() + 1 !== mes ||
        fechaObj.getDate() !== dia
      ) {
        return `${etiqueta} no corresponde a una fecha válida del calendario.`;
      }
      return '';
    },

    /**
     * Valida que la fecha de fin no sea anterior a la fecha de inicio.
     */
    validarRangoFechas(fechaInicio, fechaFin) {
      const errIni = Reglas.validarFecha(fechaInicio, 'La fecha de inicio');
      if (errIni) return errIni;
      const errFin = Reglas.validarFecha(fechaFin, 'La fecha de fin');
      if (errFin) return errFin;

      if (String(fechaFin).trim() < String(fechaInicio).trim()) {
        return 'La fecha de fin no puede ser anterior a la fecha de inicio.';
      }
      return '';
    },

    /**
     * Valida listas desplegables (<select>).
     */
    validarSelect(valor, etiqueta = 'una opción') {
      const str = String(valor ?? '').trim();
      if (str === '' || str === '0') {
        return `Debe seleccionar ${etiqueta}.`;
      }
      return '';
    },

    /**
     * Valida un archivo seleccionado según extensiones permitidas y peso máximo.
     */
    validarArchivo(archivo, opciones = {}) {
      const extensiones = (opciones.extensiones || ['csv', 'txt']).map((e) =>
        e.toLowerCase().replace(/^\./, '')
      );
      const maxMB = Number(opciones.maxMB || 2);
      const maxBytes = opciones.maxBytes || maxMB * 1024 * 1024;

      if (!archivo) {
        return 'Seleccione un archivo para continuar.';
      }
      const nombre = archivo.name || '';
      const punto = nombre.lastIndexOf('.');
      const ext = punto !== -1 ? nombre.slice(punto + 1).toLowerCase() : '';

      if (!ext || !extensiones.includes(ext)) {
        const listaExt = extensiones.map((e) => `.${e}`).join(', ');
        return `Formato de archivo no válido. Extensiones permitidas: ${listaExt}.`;
      }
      if (archivo.size === 0) {
        return 'El archivo seleccionado está vacío (0 bytes).';
      }
      if (archivo.size > maxBytes) {
        const mbTxt = Math.round((maxBytes / (1024 * 1024)) * 10) / 10;
        return `El archivo supera el tamaño máximo permitido de ${mbTxt} MB.`;
      }
      return '';
    },
  };

  /* ==========================================================================
     3. Gestión de Mensajes de Error y Atributos ARIA en el DOM
     ========================================================================== */

  /**
   * Localiza o construye el elemento contenedor para mostrar el error de un campo.
   */
  function obtenerContenedorError(input) {
    if (!input) return null;

    // 1. Si el campo indica un contenedor específico por data-error-target o #error-{id}
    const targetId = input.dataset.errorTarget || (input.id ? `error-${input.id}` : '');
    if (targetId) {
      const existentePorId = document.getElementById(targetId);
      if (existentePorId) {
        return existentePorId;
      }
    }

    // 2. Si ya tiene un contenedor asignado en su propiedad interna
    if (input._vqrErrorNode && document.body.contains(input._vqrErrorNode)) {
      return input._vqrErrorNode;
    }

    // 3. Buscar o crear contenedor .vqr-mensaje-error después del input o de su wrapper
    const wrapper =
      input.closest('.input-wrapper, .input-wrapper-clean, .ad-password-box, .file-dropzone, .ad-dropzone') || input;
    const padre = wrapper.parentNode;
    if (!padre) return null;

    let nodoError = padre.querySelector(`.vqr-mensaje-error[data-for="${input.name || input.id}"]`);
    if (!nodoError) {
      nodoError = document.createElement('div');
      const idGenerado = input.id
        ? `vqr-err-${input.id}`
        : `vqr-err-campo-${contadorIdInterno++}`;
      nodoError.id = idGenerado;
      nodoError.className = 'vqr-mensaje-error';
      nodoError.setAttribute('role', 'alert');
      nodoError.setAttribute('aria-live', 'polite');
      if (input.name || input.id) {
        nodoError.setAttribute('data-for', input.name || input.id);
      }
      wrapper.insertAdjacentElement('afterend', nodoError);
    }

    input._vqrErrorNode = nodoError;
    return nodoError;
  }

  /**
   * Muestra u oculta el mensaje de error de un campo y sincroniza aria-invalid / aria-describedby.
   */
  function mostrarErrorCampo(input, mensaje) {
    if (!input) return;
    const contenedor = obtenerContenedorError(input);
    const msgLimpio = String(mensaje ?? '').trim();

    if (contenedor) {
      contenedor.textContent = msgLimpio;
    }

    if (msgLimpio !== '') {
      input.setAttribute('aria-invalid', 'true');
      input.classList.add('vqr-input-error');
      if (contenedor && contenedor.id) {
        const descActual = (input.getAttribute('aria-describedby') || '')
          .split(/\s+/)
          .filter(Boolean);
        if (!descActual.includes(contenedor.id)) {
          descActual.push(contenedor.id);
          input.setAttribute('aria-describedby', descActual.join(' '));
        }
      }
    } else {
      input.removeAttribute('aria-invalid');
      input.classList.remove('vqr-input-error');
    }
  }

  /**
   * Limpia todos los errores visuales de un formulario y restablece estados de interacción.
   */
  function limpiarErroresFormulario(form) {
    if (!form) return;
    form._vqrIntentado = false;
    const campos = form.querySelectorAll('input, select, textarea');
    campos.forEach((campo) => {
      campo._vqrModificado = false;
      mostrarErrorCampo(campo, '');
    });
  }

  /* ==========================================================================
     4. Evaluación de Campos Individuales y Formularios Completos
     ========================================================================== */

  /**
   * Infiere el tipo de regla de validación para un campo según data-validar, name o type.
   */
  function obtenerReglaCampo(input) {
    if (input.dataset.validar) {
      return input.dataset.validar.trim().toLowerCase();
    }
    const name = (input.name || '').toLowerCase();
    const type = (input.type || '').toLowerCase();

    if (name === 'semestre' || name === 'semestre_actual') return 'semestre';
    if (name === 'telefono') return 'telefono';
    if (name === 'correo_institucional') return 'correo_institucional';
    if (name === 'correo' && type === 'email') return 'correo_institucional';
    if (name === 'matricula') return 'matricula';
    if (name === 'numero_docente') return 'numero_docente';
    if (name === 'nombre') return 'nombre_persona';
    if (name === 'apellido_paterno') return 'apellido_paterno';
    if (name === 'apellido_materno') return 'apellido_materno';
    if (name === 'grupo_academico' || name === 'nombre_grupo') return 'grupo';
    if (name === 'codigo' || name === 'nombre_level') return 'codigo_nivel';
    if (name === 'fecha_inicio') return 'fecha_inicio';
    if (name === 'fecha_fin') return 'fecha_fin';
    if (type === 'password' || name.includes('contrasena') || name.includes('password')) return 'contrasena';
    if (input.tagName === 'SELECT') return 'select';
    if (type === 'file') return 'archivo';
    if (type === 'date') return 'fecha';
    if (type === 'email') return 'correo_general';
    return 'texto';
  }

  /**
   * Evalúa un campo individual.
   * @param {HTMLElement} input Elemento input, select o textarea.
   * @param {Object} opciones { normalizar: boolean }
   * @returns {boolean} true si es válido, false si tiene error.
   */
  function validarCampo(input, opciones = {}) {
    if (!input || input.disabled || input.type === 'hidden' || input.readOnly) {
      return true;
    }
    const grupoContenedor = input.closest('.form-group, .ad-field');
    if (grupoContenedor && grupoContenedor.style && grupoContenedor.style.display === 'none') {
      return true;
    }

    const normalizar = opciones.normalizar !== false;
    const regla = obtenerReglaCampo(input);
    const esRequerido =
      input.required ||
      input.dataset.requerido === 'true' ||
      input.getAttribute('aria-required') === 'true';

    // Validación especial para inputs de tipo file
    if (input.type === 'file') {
      const archivo = input.files && input.files[0] ? input.files[0] : null;
      if (!archivo && !esRequerido) {
        mostrarErrorCampo(input, '');
        return true;
      }
      const extAttr = input.dataset.extensiones || input.getAttribute('accept') || '.csv,.txt';
      const extensiones = extAttr
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item.startsWith('.'))
        .map((item) => item.slice(1).toLowerCase());
      const maxMB = Number(input.dataset.maxMb || 2);

      const errorArchivo = Reglas.validarArchivo(archivo, {
        extensiones: extensiones.length > 0 ? extensiones : ['csv', 'txt'],
        maxMB,
      });
      mostrarErrorCampo(input, errorArchivo);
      return errorArchivo === '';
    }

    let valor = String(input.value ?? '');

    // Normalizaciones automáticas en blur/submit
    if (normalizar && valor.trim() !== '') {
      if (regla === 'matricula' || regla === 'numero_docente' || regla === 'codigo_nivel') {
        valor = valor.trim().toUpperCase();
        input.value = valor;
      } else if (regla === 'correo_institucional' || regla === 'correo_general') {
        valor = valor.trim().toLowerCase();
        input.value = valor;
      } else if (regla === 'telefono') {
        valor = formatearTelefonoVisual(valor);
        input.value = valor;
      } else if (
        regla === 'nombre_persona' ||
        regla === 'apellido_paterno' ||
        regla === 'apellido_materno' ||
        regla === 'grupo' ||
        regla === 'nombre_periodo' ||
        regla === 'nombre_carrera'
      ) {
        valor = limpiarEspacios(valor);
        input.value = valor;
      }
    }

    const valorTrim = valor.trim();
    const etiqueta = input.dataset.etiqueta || obtenerEtiquetaCampo(input);

    // Si está vacío y no es obligatorio, es válido
    if (valorTrim === '') {
      if (!esRequerido) {
        mostrarErrorCampo(input, '');
        return true;
      }
    }

    let mensajeError = '';

    switch (regla) {
      case 'semestre': {
        const min = Number(input.getAttribute('min') || input.dataset.min || 1);
        const max = Number(input.getAttribute('max') || input.dataset.max || 9);
        mensajeError = Reglas.validarSemestre(valorTrim, min, max);
        break;
      }
      case 'telefono':
        mensajeError = Reglas.validarTelefono(valorTrim);
        break;

      case 'correo_institucional': {
        const maxLen = Number(input.getAttribute('maxlength') || 100);
        mensajeError = Reglas.validarCorreoInstitucional(valorTrim, maxLen);
        break;
      }
      case 'correo_general': {
        const maxLen = Number(input.getAttribute('maxlength') || 120);
        mensajeError = Reglas.validarCorreoGeneral(valorTrim, maxLen);
        break;
      }
      case 'matricula':
        mensajeError = Reglas.validarMatricula(valorTrim);
        break;

      case 'numero_docente':
        mensajeError = Reglas.validarNumeroDocente(valorTrim);
        break;

      case 'nombre_persona': {
        const maxLen = Number(input.getAttribute('maxlength') || 80);
        mensajeError = Reglas.validarPersona(valorTrim, etiqueta || 'El nombre', 2, maxLen);
        break;
      }
      case 'apellido_paterno': {
        const maxLen = Number(input.getAttribute('maxlength') || 60);
        mensajeError = Reglas.validarPersona(valorTrim, 'El apellido paterno', 2, maxLen);
        break;
      }
      case 'apellido_materno': {
        const maxLen = Number(input.getAttribute('maxlength') || 60);
        mensajeError = Reglas.validarPersona(valorTrim, 'El apellido materno', 2, maxLen);
        break;
      }
      case 'grupo': {
        const maxLen = Number(input.getAttribute('maxlength') || 30);
        mensajeError = Reglas.validarGrupo(valorTrim, maxLen);
        break;
      }
      case 'grupo_academico': {
        const form = input.form;
        const hiddenId = form ? form.querySelector('[name="id_grupo_academico"]') : null;
        const idVal = hiddenId ? (parseInt(hiddenId.value, 10) || 0) : 0;
        const selectCarrera = form ? form.querySelector('[name="id_carrera"]') : null;
        const idCarrera = selectCarrera ? (parseInt(selectCarrera.value, 10) || 0) : 0;
        const catalogo = Array.isArray(window.gruposAcademicosCatalogo) ? window.gruposAcademicosCatalogo : [];
        const carreraTieneCatalogo = idCarrera > 0 && catalogo.some(g => parseInt(g.id_carrera, 10) === idCarrera);
        const esEdicion = form && form.id === 'formEditarAlumno';
        const esHeredado = valorTrim.includes('(Dato heredado)');
        mensajeError = Reglas.validarGrupoAcademico(valorTrim, {
          requerirId: carreraTieneCatalogo && (!esEdicion || !esHeredado),
          idGrupo: idVal
        });
        break;
      }
      case 'codigo_nivel': {
        const maxLen = Number(input.getAttribute('maxlength') || 10);
        mensajeError = Reglas.validarCodigoNivel(valorTrim, maxLen);
        break;
      }
      case 'nombre_periodo': {
        const maxLen = Number(input.getAttribute('maxlength') || 80);
        mensajeError = Reglas.validarNombrePeriodo(valorTrim, 3, maxLen);
        break;
      }
      case 'nombre_carrera': {
        const minLen = Number(input.getAttribute('minlength') || input.dataset.min || 3);
        const maxLen = Number(input.getAttribute('maxlength') || input.dataset.max || 120);
        mensajeError = Reglas.validarNombreCarrera(valorTrim, minLen, maxLen);
        break;
      }
      case 'fecha':
      case 'fecha_inicio':
        mensajeError = Reglas.validarFecha(valorTrim, etiqueta || 'La fecha');
        break;

      case 'fecha_fin': {
        mensajeError = Reglas.validarFecha(valorTrim, etiqueta || 'La fecha de fin');
        if (!mensajeError && input.form) {
          const selectorInicio = input.dataset.fechaInicio || '[name="fecha_inicio"]';
          const inputInicio = input.form.querySelector(selectorInicio);
          if (inputInicio && inputInicio.value.trim() !== '') {
            mensajeError = Reglas.validarRangoFechas(inputInicio.value, valorTrim);
          }
        }
        break;
      }
      case 'select':
        mensajeError = Reglas.validarSelect(valorTrim, etiqueta ? etiqueta.toLowerCase() : 'una opción válida');
        break;

      case 'contrasena': {
        const minLen = Number(input.getAttribute('minlength') || input.dataset.min || 1);
        const maxLen = Number(input.getAttribute('maxlength') || input.dataset.max || 72);
        if (valor === '') {
          mensajeError = `${etiqueta || 'La contraseña'} es obligatoria.`;
        } else if (longitudUnicode(valor) < minLen) {
          mensajeError = `${etiqueta || 'La contraseña'} debe tener al menos ${minLen} caracteres.`;
        } else if (maxLen > 0 && longitudUnicode(valor) > maxLen) {
          mensajeError = `${etiqueta || 'La contraseña'} no puede exceder los ${maxLen} caracteres.`;
        } else if (input.dataset.coincideCon) {
          // Si el campo tiene data-coincide-con="#idOtroCampo"
          const otroInput = input.form ? input.form.querySelector(input.dataset.coincideCon) : document.querySelector(input.dataset.coincideCon);
          if (otroInput && otroInput.value !== valor) {
            mensajeError = 'Las contraseñas no coinciden.';
          }
        }
        break;
      }
      default: {
        if (esRequerido && valorTrim === '') {
          mensajeError = `${etiqueta || 'Este campo'} es obligatorio.`;
        } else {
          const minLen = Number(input.getAttribute('minlength') || input.dataset.min || 0);
          const maxLen = Number(input.getAttribute('maxlength') || input.dataset.max || 0);
          if (minLen > 0 && longitudUnicode(valorTrim) < minLen) {
            mensajeError = `${etiqueta || 'Este campo'} debe tener al menos ${minLen} caracteres.`;
          } else if (maxLen > 0 && longitudUnicode(valorTrim) > maxLen) {
            mensajeError = `${etiqueta || 'Este campo'} no puede exceder los ${maxLen} caracteres.`;
          }
        }
        break;
      }
    }

    mostrarErrorCampo(input, mensajeError);
    return mensajeError === '';
  }

  /**
   * Obtiene el texto legible del <label> asociado a un input para construir mensajes claros.
   */
  function obtenerEtiquetaCampo(input) {
    if (!input) return '';
    if (input.dataset.etiqueta) return input.dataset.etiqueta;

    let label = null;
    if (input.id) {
      label = document.querySelector(`label[for="${CSS.escape(input.id)}"]`);
    }
    if (!label) {
      label = input.closest('label');
    }
    if (!label && input.parentElement) {
      label = input.parentElement.querySelector('label');
    }
    if (label) {
      return label.textContent.replace(/\*/g, '').replace(/:/g, '').trim();
    }
    return '';
  }

  /**
   * Valida todos los campos de un formulario y enfoca el primer campo inválido si existe.
   */
  function validarFormulario(form) {
    if (!form) return true;
    const controles = Array.from(form.querySelectorAll('input, select, textarea'));
    let primerInvalido = null;

    controles.forEach((control) => {
      const esValido = validarCampo(control, { normalizar: true });
      if (!esValido && !primerInvalido) {
        primerInvalido = control;
      }
    });

    if (primerInvalido) {
      primerInvalido.classList.remove('vqr-shake');
      // Forzar reflow para reiniciar animación
      void primerInvalido.offsetWidth;
      primerInvalido.classList.add('vqr-shake');
      try {
        primerInvalido.focus({ preventScroll: false });
      } catch {
        primerInvalido.focus();
      }
      return false;
    }

    return true;
  }

  /* ==========================================================================
     5. Vinculación de Eventos y Auto-Inicialización
     ========================================================================== */

  /**
   * Enlaza los eventos blur, input, change, reset y submit a un formulario sin duplicar listeners.
   */
  function vincular(formOrSelector, opciones = {}) {
    const form =
      typeof formOrSelector === 'string'
        ? document.querySelector(formOrSelector)
        : formOrSelector;

    if (!form || form.tagName !== 'FORM') {
      return null;
    }

    // Evitar enlazar eventos duplicados al mismo formulario
    if (form.dataset.vqrVinculado === 'true') {
      return form;
    }

    form.dataset.vqrVinculado = 'true';
    form.noValidate = true;

    // Delegación de eventos en fase de captura/burbujeo sobre el propio formulario
    form.addEventListener(
      'blur',
      (e) => {
        const target = e.target;
        if (!target || !target.matches('input, select, textarea')) return;

        // 1. Si el foco se dirige a un botón de cerrar, cancelar o reset, ignorar validación en blur
        const destino = e.relatedTarget;
        if (
          destino &&
          destino.closest &&
          destino.closest('[data-close-modal], .modal-close-btn, .btn-secondary, [data-dismiss], [type="reset"], .modal-overlay')
        ) {
          return;
        }

        // 2. Si el campo está completamente vacío, no ha sido modificado y nunca se ha enviado el form, no exigir en blur
        const valorTrim = String(target.value ?? '').trim();
        const esRequerido =
          target.required ||
          target.dataset.requerido === 'true' ||
          target.getAttribute('aria-required') === 'true';

        if (esRequerido && valorTrim === '' && !form._vqrIntentado && !target._vqrModificado) {
          mostrarErrorCampo(target, '');
          return;
        }

        validarCampo(target, { normalizar: true });
      },
      true
    );

    form.addEventListener('input', (e) => {
      const target = e.target;
      if (!target || !target.matches('input, textarea')) return;
      target._vqrModificado = true;
      // Si el campo estaba marcado como inválido, limpiar o revalidar mientras el usuario corrige
      if (target.getAttribute('aria-invalid') === 'true') {
        mostrarErrorCampo(target, '');
      }
    });

    form.addEventListener('change', (e) => {
      const target = e.target;
      if (!target || !target.matches('input, select, textarea')) return;
      target._vqrModificado = true;
      validarCampo(target, { normalizar: true });

      // Si cambió fecha_inicio, revalidar fecha_fin si ya tiene valor
      if (target.name === 'fecha_inicio') {
        const inputFin = form.querySelector('[name="fecha_fin"]');
        if (inputFin && inputFin.value.trim() !== '') {
          validarCampo(inputFin, { normalizar: true });
        }
      }
    });

    form.addEventListener('reset', () => {
      setTimeout(() => limpiarErroresFormulario(form), 10);
    });

    form.addEventListener('submit', (e) => {
      form._vqrIntentado = true;
      const esValido = validarFormulario(form);
      if (!esValido) {
        e.preventDefault();
        e.stopImmediatePropagation();
        return;
      }

      if (typeof opciones.onExito === 'function') {
        opciones.onExito(e, form);
      }
    });

    return form;
  }

  /**
   * Busca y vincula automáticamente todos los formularios marcados con .form-validable o [data-validar-form].
   */
  function inicializarAuto(raiz = document) {
    if (!raiz || typeof raiz.querySelectorAll !== 'function') return;
    const formularios = raiz.querySelectorAll('form.form-validable, form[data-validar-form]');
    formularios.forEach((form) => vincular(form));
  }

  // Inicializar al cargar el DOM
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => inicializarAuto(document));
  } else {
    inicializarAuto(document);
  }

  // Exponer API Pública en window.ValidacionQR
  window.ValidacionQR = {
    Reglas,
    validarCampo,
    validarFormulario,
    vincular,
    inicializarAuto,
    mostrarErrorCampo,
    limpiarErroresFormulario,
    formatearTelefonoVisual,
    extraerDigitos,
  };
})(window, document);
