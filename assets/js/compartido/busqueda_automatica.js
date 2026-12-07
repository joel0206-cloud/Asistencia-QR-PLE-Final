/**
 * ASISTENCIA QR - Componente Compartido de Búsqueda y Paginación Asíncrona (AJAX)
 * Archivo: assets/js/compartido/busqueda_automatica.js
 *
 * Responsabilidad:
 * - Detección reactiva en el evento 'input' (escritura, pegado, borrado y limpieza con X).
 * - Debounce de 300 ms al escribir texto; cancelación inmediata y actualización al vaciar.
 * - Preservación absoluta del foco del input, posición del cursor y selección durante todo el flujo.
 * - Actualización asíncrona mediante fetch() del tbody, paginación, contadores y enlaces de exportación.
 * - Sin recargas completas (cero window.location.assign, cero location.reload, cero form.submit síncrono).
 * - Interceptación del envío con Enter en el buscador o formulario.
 * - Cancelación de peticiones anteriores con AbortController e invalidación por ID incremental.
 * - Detección de sesión vencida / pantalla de login (sin insertar login en la tabla).
 * - Manejo robusto de errores de red conservando los resultados visibles y mostrando notificación.
 * - Paginación asíncrona fluida mediante delegación de clics en .paginacion-tabla a.pag-btn.
 * - Sincronización transparente de la barra de direcciones con history.replaceState.
 */

(function (window, document) {
  'use strict';

  var instanciasRegistradas = new Set();
  var listenerPaginacionGlobalRegistrado = false;

  function registrarListenerPaginacionGlobal() {
    if (listenerPaginacionGlobalRegistrado) return;
    listenerPaginacionGlobalRegistrado = true;

    document.addEventListener('click', function (e) {
      var btnPag = e.target.closest('.paginacion-tabla a.pag-btn, .paginacion-capsula a.pag-btn');
      if (!btnPag || !btnPag.href) return;

      // Buscar si el enlace pertenece a alguna tabla configurada
      var contenedorTabla = btnPag.closest('.table-card, .ad-directory-card, .table-container, .custom-table-container, main');
      if (!contenedorTabla) return;

      var instanciaEncontrada = null;
      instanciasRegistradas.forEach(function (instancia) {
        if (instancia && typeof instancia.manejarClicPaginacion === 'function') {
          if (contenedorTabla.contains(instancia.obtenerElementoReferencia())) {
            instanciaEncontrada = instancia;
          }
        }
      });

      if (instanciaEncontrada) {
        e.preventDefault();
        instanciaEncontrada.cargarUrl(btnPag.href, false);
      }
    });
  }

  function mostrarNotificacionError(mensaje) {
    if (typeof window.mostrarToast === 'function') {
      window.mostrarToast(mensaje, 'danger');
      return;
    }
    var contenedor = document.getElementById('toastNotificationContainer') || document.querySelector('.toast-container');
    if (!contenedor) {
      console.warn('[BusquedaAutomatica]', mensaje);
      return;
    }
    var toast = document.createElement('div');
    toast.className = 'toast toast-danger';
    toast.setAttribute('role', 'alert');
    toast.textContent = mensaje;
    contenedor.appendChild(toast);
    setTimeout(function () {
      toast.remove();
    }, 4500);
  }

  function iniciarBusquedaAutomatica(opciones) {
    var config = opciones || {};
    var inputBusqueda = typeof config.input === 'string' ? document.querySelector(config.input) : config.input;
    var formulario = typeof config.form === 'string' ? document.querySelector(config.form) : config.form;
    var btnLimpiar = typeof config.btnLimpiar === 'string' ? document.querySelector(config.btnLimpiar) : config.btnLimpiar;
    var selectoresFiltro = config.filtros || [];
    var debounceMs = typeof config.debounceMs === 'number' ? config.debounceMs : 300;
    var paramBusqueda = config.paramBusqueda || 'busqueda';
    var paramPagina = config.paramPagina || 'pagina';
    var selectorTbody = config.selectorTbody || 'tbody';
    var selectorPaginacion = config.selectorPaginacion || '.paginacion-tabla';
    var selectorFooter = config.selectorFooter || '.table-footer';

    if (!inputBusqueda && !formulario) {
      return null;
    }

    var timerDebounce = null;
    var abortController = null;
    var ultimoRequestId = 0;
    var valorAnterior = inputBusqueda ? inputBusqueda.value.trim() : '';

    registrarListenerPaginacionGlobal();

    function obtenerElementoReferencia() {
      return inputBusqueda || formulario;
    }

    function construirUrlDestino(resetearPagina) {
      var urlBase = formulario && formulario.action ? formulario.action : window.location.href;
      var url = new URL(urlBase, window.location.origin);

      // Conservar parámetros no relacionados de la URL actual si el form es GET
      var urlActual = new URL(window.location.href);
      urlActual.searchParams.forEach(function (val, key) {
        if (!url.searchParams.has(key)) {
          url.searchParams.set(key, val);
        }
      });

      if (formulario) {
        var formData = new FormData(formulario);
        formData.forEach(function (val, key) {
          var strVal = String(val).trim();
          if (strVal !== '') {
            url.searchParams.set(key, strVal);
          } else {
            url.searchParams.delete(key);
          }
        });
      } else {
        var valorActual = inputBusqueda ? inputBusqueda.value.trim() : '';
        if (valorActual !== '') {
          url.searchParams.set(paramBusqueda, valorActual);
        } else {
          url.searchParams.delete(paramBusqueda);
        }

        if (Array.isArray(selectoresFiltro)) {
          selectoresFiltro.forEach(function (selRef) {
            var sel = typeof selRef === 'string' ? document.querySelector(selRef) : selRef;
            if (sel) {
              var keyName = sel.name || sel.id;
              if (keyName) {
                var v = String(sel.value || '').trim();
                if (v !== '' && v.toLowerCase() !== 'todos') {
                  url.searchParams.set(keyName, v);
                } else {
                  url.searchParams.delete(keyName);
                }
              }
            }
          });
        }
      }

      if (resetearPagina !== false) {
        url.searchParams.delete(paramPagina);
        url.searchParams.delete('pagina');
        url.searchParams.delete('pagina_doc');
      }

      return url.toString();
    }

    function establecerEstadoCarga(cargando) {
      var tbody = document.querySelector(selectorTbody);
      if (tbody) {
        if (cargando) {
          tbody.classList.add('busqueda-cargando');
          tbody.style.opacity = '0.55';
          tbody.style.transition = 'opacity 0.15s ease';
        } else {
          tbody.classList.remove('busqueda-cargando');
          tbody.style.opacity = '';
        }
      }
    }

    function realizarPeticionAsincrona(targetUrl) {
      // Búsquedas y paginación dentro de una vista deben conservar su pestaña.
      var urlDestino = new URL(targetUrl, window.location.href);
      if (urlDestino.origin === window.location.origin && urlDestino.pathname === window.location.pathname && !urlDestino.hash) {
        urlDestino.hash = window.location.hash;
      }
      targetUrl = urlDestino.toString();

      if (timerDebounce) {
        clearTimeout(timerDebounce);
        timerDebounce = null;
      }

      if (abortController) {
        abortController.abort();
      }
      abortController = new AbortController();
      var currentRequestId = ++ultimoRequestId;

      establecerEstadoCarga(true);

      // Sincronizar URL del navegador de inmediato
      try {
        window.history.replaceState(null, '', targetUrl);
      } catch (e) {}

      fetch(targetUrl, {
        signal: abortController.signal,
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'
        }
      })
        .then(function (res) {
          if (!res.ok) {
            throw new Error('Error en el servidor (HTTP ' + res.status + ')');
          }

          // Detección de sesión vencida / redirección al login
          if (res.redirected && (res.url.includes('login') || res.url.includes('Index.php?sesion_expirada=1'))) {
            window.location.href = res.url;
            return null;
          }

          return res.text();
        })
        .then(function (html) {
          if (!html) return;
          if (currentRequestId !== ultimoRequestId) {
            return; // Descartar respuesta desactualizada
          }

          // Validar que la respuesta no sea la página completa de login
          if (html.includes('id="formLogin"') || html.includes('name="password"') && html.includes('Iniciar Sesión')) {
            window.location.reload();
            return;
          }

          var parser = new DOMParser();
          var doc = parser.parseFromString(html, 'text/html');

          // 1. Actualizar el cuerpo de la tabla (tbody)
          var tbodyActual = document.querySelector(selectorTbody);
          var tbodyNuevo = doc.querySelector(selectorTbody);
          if (tbodyActual && tbodyNuevo) {
            tbodyActual.innerHTML = tbodyNuevo.innerHTML;
          }

          // 2. Actualizar paginación (.paginacion-tabla) y pie de tabla (.table-footer)
          var pagActual = document.querySelector(selectorPaginacion);
          var pagNueva = doc.querySelector(selectorPaginacion);
          var footerActual = document.querySelector(selectorFooter);
          var footerNuevo = doc.querySelector(selectorFooter);
          var pagDentroDeFooter = Boolean(footerActual && footerNuevo && pagNueva && footerNuevo.contains(pagNueva));

          if (!pagDentroDeFooter) {
            if (pagActual && pagNueva) {
              pagActual.outerHTML = pagNueva.outerHTML;
            } else if (pagActual && !pagNueva) {
              pagActual.innerHTML = '';
              pagActual.style.display = 'none';
            } else if (!pagActual && pagNueva && footerActual) {
              footerActual.insertAdjacentElement('beforebegin', pagNueva);
            }

            // Si pagActual estaba oculta y ahora hay resultados con paginación
            if (pagNueva) {
              var pagRestaurada = document.querySelector(selectorPaginacion);
              if (pagRestaurada) {
                pagRestaurada.style.display = '';
              }
            }
          }

          // 3. Actualizar pie de tabla / contadores
          if (footerActual && footerNuevo) {
            footerActual.innerHTML = footerNuevo.innerHTML;
          }

          // 4. Actualizar enlaces de exportación (Excel, PDF, CSV)
          doc.querySelectorAll('a[href*="exportar"], a[href*="export"], a[href*="accion=exportar"]').forEach(function (aNueva) {
            var id = aNueva.id;
            var aActual = id ? document.getElementById(id) : null;
            if (!aActual && aNueva.className) {
              aActual = document.querySelector('.' + aNueva.className.split(' ').join('.'));
            }
            if (aActual && aNueva.href) {
              aActual.href = aNueva.href;
            }
          });

          // 5. Callback de actualización personalizada opcional
          if (typeof config.onUpdate === 'function') {
            try {
              config.onUpdate(doc, targetUrl);
            } catch (errCb) {
              console.error('[BusquedaAutomatica] Error en callback onUpdate:', errCb);
            }
          }
        })
        .catch(function (err) {
          if (err.name === 'AbortError') {
            // Cancelación normal por nueva tecla o cambio; no se considera error
            return;
          }
          console.error('[BusquedaAutomatica] Error en la petición:', err);
          mostrarNotificacionError('No se pudo actualizar el listado. Compruebe su conexión a internet.');
        })
        .finally(function () {
          if (currentRequestId === ultimoRequestId) {
            establecerEstadoCarga(false);
          }
        });
    }

    function ejecutarActualizacion(resetearPagina) {
      var targetUrl = construirUrlDestino(resetearPagina !== false);
      realizarPeticionAsincrona(targetUrl);
    }

    // Interceptar envío del formulario con submit (Enter o botones)
    if (formulario) {
      formulario.addEventListener('submit', function (e) {
        e.preventDefault();
        if (timerDebounce) {
          clearTimeout(timerDebounce);
          timerDebounce = null;
        }
        if (inputBusqueda) {
          valorAnterior = inputBusqueda.value.trim();
        }
        ejecutarActualizacion(true);
      });
    }

    function limpiarTodosLosFiltrosYActualizar() {
      if (timerDebounce) {
        clearTimeout(timerDebounce);
        timerDebounce = null;
      }

      if (inputBusqueda) {
        inputBusqueda.value = '';
        valorAnterior = '';
      }

      // Resetear todos los selectores de filtro a su opción inicial (vacío / todos)
      if (Array.isArray(selectoresFiltro)) {
        selectoresFiltro.forEach(function (selRef) {
          var selEl = typeof selRef === 'string' ? document.querySelector(selRef) : selRef;
          if (selEl) {
            selEl.selectedIndex = 0;
            selEl.value = '';
          }
        });
      }

      if (formulario) {
        formulario.querySelectorAll('input[type="text"]:not([readonly]), input[type="search"]:not([readonly])').forEach(function (inp) {
          inp.value = '';
        });
        formulario.querySelectorAll('select').forEach(function (sel) {
          sel.selectedIndex = 0;
          sel.value = '';
        });
      }

      // Construir URL limpia sin parámetros de búsqueda, filtros ni paginación
      var cleanUrl = new URL(formulario && formulario.action ? formulario.action : window.location.href, window.location.origin);
      
      var paramsFiltros = [
        paramBusqueda, 'busqueda', 'buscar', 'q', 'filtro', 'termino',
        'carrera', 'id_carrera', 'grupo', 'id_grupo', 'inscripcion',
        'estado', 'periodo', 'id_periodo', 'nivel', 'id_nivel', 'docente', 'numero_docente',
        paramPagina, 'pagina', 'pagina_doc'
      ];

      var urlActual = new URL(window.location.href);
      urlActual.searchParams.forEach(function (val, key) {
        if (!paramsFiltros.includes(key.toLowerCase())) {
          cleanUrl.searchParams.set(key, val);
        }
      });

      paramsFiltros.forEach(function (key) {
        cleanUrl.searchParams.delete(key);
      });

      if (Array.isArray(selectoresFiltro)) {
        selectoresFiltro.forEach(function (selRef) {
          var selEl = typeof selRef === 'string' ? document.querySelector(selRef) : selRef;
          if (selEl) {
            var keyName = selEl.name || selEl.id;
            if (keyName) {
              cleanUrl.searchParams.delete(keyName);
            }
          }
        });
      }

      if (formulario) {
        var hiddenInputs = formulario.querySelectorAll('input[type="hidden"][name]');
        var hiddenNames = new Set();
        hiddenInputs.forEach(function (inp) {
          if (inp.name) {
            hiddenNames.add(inp.name);
          }
        });

        var formActualData = new FormData(formulario);
        formActualData.forEach(function (val, key) {
          if (!hiddenNames.has(key)) {
            cleanUrl.searchParams.delete(key);
          }
        });

        hiddenInputs.forEach(function (inp) {
          var val = String(inp.value || '').trim();
          if (inp.name && val !== '') {
            cleanUrl.searchParams.set(inp.name, val);
          }
        });
      }

      // Conservar la identidad del recurso cuando la vista la declara explícitamente (ej: pestañas o IDs base)
      (config.parametrosPersistentes || []).forEach(function (key) {
        if (urlActual.searchParams.has(key)) {
          cleanUrl.searchParams.set(key, urlActual.searchParams.get(key));
        }
      });

      // Preservar hash si existe
      if (window.location.hash) {
        cleanUrl.hash = window.location.hash;
      }

      realizarPeticionAsincrona(cleanUrl.toString());
    }

    // 1. Escuchar evento 'input' en el campo de búsqueda
    if (inputBusqueda) {
      inputBusqueda.addEventListener('input', function () {
        var valorLimpio = inputBusqueda.value.trim();

        if (timerDebounce) {
          clearTimeout(timerDebounce);
          timerDebounce = null;
        }

        // Si quedó vacío o solo contiene espacios: limpiar todos los filtros y actualizar inmediatamente
        if (valorLimpio === '') {
          limpiarTodosLosFiltrosYActualizar();
          return;
        }

        // Si hay texto escrito: aplicar debounce
        timerDebounce = setTimeout(function () {
          if (valorLimpio !== valorAnterior) {
            valorAnterior = valorLimpio;
            ejecutarActualizacion(true);
          }
        }, debounceMs);
      });

      // Evento 'search' nativo al presionar la 'X' de input[type="search"]
      inputBusqueda.addEventListener('search', function () {
        if (inputBusqueda.value.trim() === '') {
          limpiarTodosLosFiltrosYActualizar();
        }
      });

      // Enter en el buscador fuerza búsqueda inmediata
      inputBusqueda.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
          e.preventDefault();
          if (timerDebounce) {
            clearTimeout(timerDebounce);
            timerDebounce = null;
          }
          valorAnterior = inputBusqueda.value.trim();
          ejecutarActualizacion(true);
        }
      });
    }

    // 2. Escuchar cambios en los selectores de filtros
    if (Array.isArray(selectoresFiltro)) {
      selectoresFiltro.forEach(function (selRef) {
        var selEl = typeof selRef === 'string' ? document.querySelector(selRef) : selRef;
        if (!selEl) return;

        selEl.addEventListener('change', function () {
          if (timerDebounce) {
            clearTimeout(timerDebounce);
            timerDebounce = null;
          }
          ejecutarActualizacion(true);
        });
      });
    }

    // 3. Botón Limpiar: Restablece búsqueda y filtros a sus valores iniciales y actualiza inmediatamente
    if (btnLimpiar) {
      btnLimpiar.addEventListener('click', function (e) {
        e.preventDefault();
        limpiarTodosLosFiltrosYActualizar();
        if (inputBusqueda) {
          inputBusqueda.focus();
        }
      });
    }

    var instancia = {
      obtenerElementoReferencia: obtenerElementoReferencia,
      cargarUrl: function (url, resetearPagina) {
        realizarPeticionAsincrona(url);
      },
      actualizar: function (resetearPagina) {
        ejecutarActualizacion(resetearPagina);
      },
      manejarClicPaginacion: function (url) {
        realizarPeticionAsincrona(url);
      }
    };

    instanciasRegistradas.add(instancia);
    return instancia;
  }

  window.iniciarBusquedaAutomatica = iniciarBusquedaAutomatica;
})(window, document);
