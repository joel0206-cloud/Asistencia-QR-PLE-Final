<?php
/**
 * Funciones Auxiliares del Sistema de Menú Global Centralizado RBAC
 * ASISTENCIA QR
 *
 * Responsabilidades:
 * - Resolver la raíz física del proyecto y calcular prefijos relativos HTTP desde cualquier profundidad.
 * - Construir y validar URLs internas conservando parámetros query (?tab=) y fragmentos (#).
 * - Autodetectar la sección activa y el atributo aria-current="page" según el rol en sesión.
 * - Normalizar configuraciones de ítems y escapar salidas HTML de forma segura.
 * - Evitar colisiones de nombres con funciones existentes en el proyecto.
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

if (!function_exists('menuGlobalNormalizarRuta')) {
    /**
     * Normaliza separadores de directorio a formato POSIX ('/') sin barra final redundante.
     */
    function menuGlobalNormalizarRuta(string $ruta): string
    {
        $limpia = str_replace('\\', '/', trim($ruta));
        return rtrim($limpia, '/');
    }
}

if (!function_exists('menuGlobalObtenerRaizFisica')) {
    /**
     * Devuelve la ruta física normalizada de la raíz del proyecto ASISTENCIA QR.
     * Este archivo reside en: <raiz>/includes/menus/menu_helpers.php (2 niveles bajo la raíz).
     */
    function menuGlobalObtenerRaizFisica(): string
    {
        $raizReal = realpath(dirname(__DIR__, 2));
        if ($raizReal !== false) {
            return menuGlobalNormalizarRuta($raizReal);
        }
        return menuGlobalNormalizarRuta(dirname(__DIR__, 2));
    }
}

if (!function_exists('menuGlobalObtenerScriptActualFisico')) {
    /**
     * Obtiene la ruta física normalizada del script PHP solicitado actualmente.
     * Permite recibir un override explícito exclusivamente para pruebas automatizadas CLI.
     */
    function menuGlobalObtenerScriptActualFisico(?string $scriptOverride = null): string
    {
        $candidato = $scriptOverride !== null && $scriptOverride !== ''
            ? $scriptOverride
            : (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');

        if ($candidato === '') {
            return menuGlobalObtenerRaizFisica() . '/index.php';
        }

        $real = realpath($candidato);
        if ($real !== false) {
            return str_replace('\\', '/', $real);
        }

        return str_replace('\\', '/', $candidato);
    }
}

if (!function_exists('menuGlobalObtenerPrefijoRaiz')) {
    /**
     * Calcula el prefijo relativo HTTP ('', '../', '../../', '../../../', etc.)
     * entre el directorio del script en ejecución y la raíz del proyecto.
     * Funciona en cualquier profundidad de subcarpetas y también cuando el proyecto
     * se aloja dentro de un subdirectorio del servidor web (ej. /ASISTENCIA%20QR/).
     */
    function menuGlobalObtenerPrefijoRaiz(?string $scriptOverride = null): string
    {
        $raizProyecto = menuGlobalObtenerRaizFisica();
        $scriptActual = menuGlobalObtenerScriptActualFisico($scriptOverride);
        $dirScript    = menuGlobalNormalizarRuta(dirname($scriptActual));

        if ($dirScript === '' || $dirScript === '.' || $dirScript === $raizProyecto) {
            return '';
        }

        // Comparación insensible a mayúsculas en Windows / sensible en Linux según coincidencia de prefijo
        $raizComparacion = strtolower($raizProyecto);
        $dirComparacion  = strtolower($dirScript);

        if (str_starts_with($dirComparacion, $raizComparacion . '/')) {
            $subRuta = substr($dirScript, strlen($raizProyecto));
            $subRuta = trim($subRuta, '/');
            if ($subRuta === '') {
                return '';
            }
            $segmentos = array_values(array_filter(explode('/', $subRuta), static fn(string $s): bool => $s !== ''));
            $niveles   = count($segmentos);
            return $niveles > 0 ? str_repeat('../', $niveles) : '';
        }

        return '';
    }
}

if (!function_exists('menuGlobalValidarRutaInterna')) {
    /**
     * Valida que una ruta configurada sea una ruta interna legítima del proyecto.
     * Rechaza URLs externas, esquemas javascript:/data:, caracteres de control y path traversal (..).
     */
    function menuGlobalValidarRutaInterna(string $rutaRelativa): bool
    {
        $ruta = trim($rutaRelativa);
        if ($ruta === '' || $ruta === '#') {
            return true;
        }

        // Rechazar caracteres de control
        if (preg_match('/[\x00-\x1F\x7F]/', $ruta) === 1) {
            return false;
        }

        // Permitir anclas locales puras (ej. #ajustes-generales)
        if (str_starts_with($ruta, '#')) {
            return preg_match('/^#[a-zA-Z0-9_-]+$/', $ruta) === 1;
        }

        // Rechazar esquemas o URLs externas (http:, https:, javascript:, data:, //)
        if (str_starts_with($ruta, '//') || preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $ruta) === 1) {
            return false;
        }

        // Rechazar cualquier segmento de salto hacia atrás (..)
        $normalizada = str_replace('\\', '/', $ruta);
        if (str_contains($normalizada, '..')) {
            return false;
        }

        // Separar path antes de query (?) o fragmento (#)
        $soloPath = $normalizada;
        $posQuery = strpos($soloPath, '?');
        if ($posQuery !== false) {
            $soloPath = substr($soloPath, 0, $posQuery);
        }
        $posHash = strpos($soloPath, '#');
        if ($posHash !== false) {
            $soloPath = substr($soloPath, 0, $posHash);
        }

        $soloPath = ltrim($soloPath, '/');
        if ($soloPath === '') {
            return false;
        }

        // Solo permitir rutas a scripts PHP internos válidos
        return preg_match('/^[a-zA-Z0-9_\/.-]+\.php$/', $soloPath) === 1;
    }
}

if (!function_exists('menuGlobalConstruirUrl')) {
    /**
     * Construye una URL relativa hacia un destino interno desde la profundidad actual,
     * conservando intactos los parámetros GET (?tab=...) y fragmentos (#...).
     */
    function menuGlobalConstruirUrl(string $rutaDesdeRaiz, ?string $prefijoRaiz = null, ?string $scriptOverride = null): string
    {
        $ruta = trim($rutaDesdeRaiz);
        if ($ruta === '' || $ruta === '#') {
            return '#';
        }

        if (!menuGlobalValidarRutaInterna($ruta)) {
            return '#';
        }

        if (str_starts_with($ruta, '#')) {
            return $ruta;
        }

        $prefijo = $prefijoRaiz ?? menuGlobalObtenerPrefijoRaiz($scriptOverride);
        $limpia  = ltrim(str_replace('\\', '/', $ruta), '/');

        return $prefijo . $limpia;
    }
}

if (!function_exists('menuGlobalDeterminarPortalPorScript')) {
    /**
     * Identifica a qué directorio de portal pertenece físicamente el script en ejecución.
     * IMPORTANTE: Esta función NUNCA se utiliza para otorgar permisos ni asumir el rol del usuario.
     * Su único propósito es servir como verificación complementaria de coherencia entre
     * el portal físico y el rol ya autenticado en $_SESSION.
     *
     * @return int|null 1 (coordinador), 2 (docentes), 3 (estudiante), 4 (jefatura) o null si está en raíz/otro.
     */
    function menuGlobalDeterminarPortalPorScript(?string $scriptOverride = null): ?int
    {
        $raizProyecto = strtolower(menuGlobalObtenerRaizFisica());
        $scriptActual = strtolower(menuGlobalObtenerScriptActualFisico($scriptOverride));

        if (!str_starts_with($scriptActual, $raizProyecto . '/')) {
            return null;
        }

        $relativa = ltrim(substr($scriptActual, strlen($raizProyecto)), '/');
        if (str_starts_with($relativa, 'coordinador/')) {
            return 1;
        }
        if (str_starts_with($relativa, 'docentes/')) {
            return 2;
        }
        if (str_starts_with($relativa, 'estudiante/')) {
            return 3;
        }
        if (str_starts_with($relativa, 'jefatura/')) {
            return 4;
        }

        return null;
    }
}

if (!function_exists('menuGlobalResolverSeccionActiva')) {
    /**
     * Determina la sección activa de navegación ($seccionActiva) para el rol autenticado.
     * Si la vista ya definió explícitamente $seccionActiva antes de incluir el menú, se respeta.
     * En caso contrario, aplica las reglas reales de autodetección de Coordinador y Docente.
     *
     * @param int               $idRol              Rol autenticado en sesión (1..4)
     * @param string|null       $seccionPredefinida Valor de $seccionActiva si la vista lo declaró
     * @param string|null       $scriptOverride     Ruta opcional para pruebas CLI
     * @param array<string,mixed>|null $queryOverride Parámetros query opcionales para pruebas CLI
     */
    function menuGlobalResolverSeccionActiva(
        int $idRol,
        ?string $seccionPredefinida = null,
        ?string $scriptOverride = null,
        ?array $queryOverride = null
    ): string {
        if ($seccionPredefinida !== null && trim($seccionPredefinida) !== '') {
            return trim($seccionPredefinida);
        }

        $scriptActual = menuGlobalObtenerScriptActualFisico($scriptOverride);
        $paginaActual = basename($scriptActual);
        $parametrosGet = $queryOverride ?? $_GET;
        $tabActual = isset($parametrosGet['tab']) && is_string($parametrosGet['tab'])
            ? trim($parametrosGet['tab'])
            : '';

        if ($idRol === 1) {
            if (str_contains($scriptActual, '/docentes/')) {
                return ($tabActual === 'asignaciones') ? 'asignaciones' : 'docentes';
            }
            if (str_contains($scriptActual, '/asignaciones/')) {
                return 'asignaciones';
            }
            if (str_contains($scriptActual, '/alumnos/')) {
                return 'alumnos';
            }
            if (str_contains($scriptActual, '/carreras/')) {
                return 'carreras';
            }
            if (str_contains($scriptActual, '/niveles/')) {
                return ($tabActual === 'grupos') ? 'grupos' : 'niveles';
            }
            if (str_contains($scriptActual, '/grupos/')) {
                return 'grupos';
            }
            if (str_contains($scriptActual, '/periodos/')) {
                return 'periodos';
            }
            if (str_contains($scriptActual, '/historial/')) {
                return 'historial';
            }
            if (str_contains($scriptActual, '/actas/')) {
                return 'actas';
            }
            if ($paginaActual === 'PanelCoordinador.php') {
                return 'inicio';
            }
            if ($paginaActual === 'CambiarContrasena.php') {
                return 'configuracion';
            }
            return '';
        }

        if ($idRol === 2) {
            if ($paginaActual === 'panel_docente.php') {
                return 'inicio';
            }
            if (
                str_contains($scriptActual, '/grupos/')
                || $paginaActual === 'MisGrupos.php'
                || $paginaActual === 'DetalleGrupo.php'
            ) {
                return ($tabActual === 'asistencia') ? 'asistencia' : 'grupos';
            }
            if (str_contains($scriptActual, '/clases/')) {
                return 'asistencia';
            }
            if (str_contains($scriptActual, '/historial/')) {
                return 'historial';
            }
            if (str_contains($scriptActual, '/perfil/') || $paginaActual === 'Perfil.php') {
                return 'perfil';
            }
            return 'inicio';
        }

        if ($idRol === 3) {
            if ($paginaActual === 'mi_informacion.php') {
                return 'informacion';
            }
            if ($paginaActual === 'index.php'
                && str_contains(str_replace('\\', '/', $scriptActual), '/estudiante/asistencia/')) {
                return 'asistencia';
            }
            return '';
        }

        return '';
    }
}

if (!function_exists('menuGlobalDebeMarcarAriaCurrent')) {
    /**
     * Determina si un ítem del menú debe incluir el atributo aria-current="page".
     * Conserva las reglas exactas de accesibilidad vigentes en Coordinador y Docente
     * (por ejemplo, en DetalleGrupo.php del docente, 'Mis grupos' se resalta como sección
     * activa pero no declara aria-current="page" porque la página actual es el detalle).
     *
     * @param int                  $idRol
     * @param array<string, mixed> $item
     * @param string               $seccionActiva
     * @param string               $paginaActual
     */
    function menuGlobalDebeMarcarAriaCurrent(
        int $idRol,
        array $item,
        string $seccionActiva,
        string $paginaActual
    ): bool {
        $seccionItem = (string) ($item['seccion'] ?? '');
        $estadoItem  = (string) ($item['estado'] ?? 'activo');
        $tipoItem    = (string) ($item['tipo'] ?? 'link');

        if ($estadoItem === 'pendiente' || $tipoItem === 'button_modal_ajustes') {
            return false;
        }

        $paginasAria = isset($item['aria_current_paginas']) && is_array($item['aria_current_paginas'])
            ? $item['aria_current_paginas']
            : null;

        if ($idRol === 1) {
            if ($seccionItem === 'inicio') {
                return $seccionActiva === 'inicio' || $paginaActual === 'PanelCoordinador.php';
            }
            if ($seccionItem === 'configuracion') {
                return $seccionActiva === 'configuracion';
            }
            if ($seccionActiva !== $seccionItem) {
                return false;
            }
            if ($paginasAria !== null) {
                return in_array($paginaActual, $paginasAria, true);
            }
            return true;
        }

        if ($idRol === 2) {
            if ($seccionActiva !== $seccionItem) {
                return false;
            }
            if ($paginasAria !== null) {
                return in_array($paginaActual, $paginasAria, true);
            }
            return true;
        }

        return $seccionActiva !== '' && $seccionActiva === $seccionItem;
    }
}

if (!function_exists('menuGlobalNormalizarItem')) {
    /**
     * Normaliza un elemento declarativo del menú garantizando que todas las claves
     * requeridas por el renderizador existan con tipos seguros.
     *
     * @param array<string, mixed> $item
     * @param int                  $idRol
     * @return array<string, mixed>
     */
    function menuGlobalNormalizarItem(array $item, int $idRol): array
    {
        $etiqueta = trim((string) ($item['etiqueta'] ?? 'Opción'));
        $seccion  = trim((string) ($item['seccion'] ?? ''));

        return [
            'id'                   => trim((string) ($item['id'] ?? ('nav_' . $idRol . '_' . $seccion))),
            'etiqueta'             => $etiqueta,
            'ruta'                 => trim((string) ($item['ruta'] ?? '#')),
            'icono_svg'            => (string) ($item['icono_svg'] ?? ''),
            'rol'                  => (int) ($item['rol'] ?? $idRol),
            'seccion'              => $seccion,
            'tipo'                 => trim((string) ($item['tipo'] ?? 'link')),
            'estado'               => trim((string) ($item['estado'] ?? 'activo')),
            'badge'                => isset($item['badge']) ? trim((string) $item['badge']) : '',
            'tooltip'              => trim((string) ($item['tooltip'] ?? $etiqueta)),
            'aria_label'           => isset($item['aria_label']) ? trim((string) $item['aria_label']) : '',
            'aria_current_paginas' => isset($item['aria_current_paginas']) && is_array($item['aria_current_paginas'])
                ? $item['aria_current_paginas']
                : null,
        ];
    }
}

if (!function_exists('menuGlobalEscapar')) {
    /**
     * Escapa cadenas de texto y atributos HTML de forma segura en UTF-8.
     */
    function menuGlobalEscapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
