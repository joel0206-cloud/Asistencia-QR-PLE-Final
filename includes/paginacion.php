<?php
/**
 * ASISTENCIA QR - Componente Compartido de Paginación Condicional
 * Archivo: includes/paginacion.php
 * Responsabilidad: Cálculo estandarizado de páginas, límites SQL (15 registros) y renderizado
 *                  del componente visual con diseño tipo cápsula "← PREV" / "NEXT →".
 */

declare(strict_types=1);

const REGISTROS_POR_PAGINA_DEFAULT = 15;

/**
 * Calcula los valores canónicos de paginación asegurando que la página esté dentro de los límites válidos.
 *
 * @param int $totalRegistros Total de registros encontrados según los filtros actuales.
 * @param int $paginaSolicitada Número de página solicitada por GET o URL.
 * @param int $porPagina Límite de registros por página (por defecto 15).
 * @return array{por_pagina: int, total_registros: int, total_paginas: int, pagina_actual: int, desplazamiento: int}
 */
function calcularParametrosPaginacion(
    int $totalRegistros,
    int $paginaSolicitada = 1,
    int $porPagina = REGISTROS_POR_PAGINA_DEFAULT
): array {
    $porPagina = max(1, $porPagina);
    $totalRegistros = max(0, $totalRegistros);
    $totalPaginas = max(1, (int) ceil($totalRegistros / $porPagina));
    $paginaActual = max(1, min($paginaSolicitada, $totalPaginas));
    $desplazamiento = ($paginaActual - 1) * $porPagina;

    return [
        'por_pagina'       => $porPagina,
        'total_registros'  => $totalRegistros,
        'total_paginas'    => $totalPaginas,
        'pagina_actual'    => $paginaActual,
        'desplazamiento'   => $desplazamiento,
    ];
}

/**
 * Renderiza la interfaz de paginación condicional (solo visible cuando totalPaginas > 1).
 * Implementa el diseño tipo cápsula oficial "← PREV" / "NEXT →" con indicador de página.
 *
 * @param int $paginaActual
 * @param int $totalPaginas
 * @param array<string, mixed> $parametrosFiltro Parámetros de búsqueda y filtros a conservar en la URL.
 * @param string $nombreParametro Clave en el query string para la página (por defecto 'pagina').
 * @return string Código HTML de la paginación o cadena vacía si solo existe 1 página.
 */
function renderizarPaginacion(
    int $paginaActual,
    int $totalPaginas,
    array $parametrosFiltro = [],
    string $nombreParametro = 'pagina'
): string {
    if ($totalPaginas <= 1) {
        return '';
    }

    $construirUrl = static function (int $numPagina) use ($parametrosFiltro, $nombreParametro): string {
        $params = $parametrosFiltro;
        if ($numPagina > 1) {
            $params[$nombreParametro] = $numPagina;
        } else {
            unset($params[$nombreParametro]);
        }
        $query = http_build_query($params);
        return '?' . $query;
    };

    $html = '<nav class="paginacion-tabla" aria-label="Navegación de páginas">';

    // Botón Anterior (← PREV)
    if ($paginaActual > 1) {
        $urlPrev = htmlspecialchars($construirUrl($paginaActual - 1), ENT_QUOTES, 'UTF-8');
        $html .= '<a href="' . $urlPrev . '" class="pag-btn pag-btn-prev" rel="prev" aria-label="Página anterior">';
        $html .= '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>';
        $html .= '<span>PREV</span>';
        $html .= '</a>';
    } else {
        $html .= '<span class="pag-btn pag-btn-prev disabled" aria-disabled="true">';
        $html .= '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>';
        $html .= '<span>PREV</span>';
        $html .= '</span>';
    }

    // Indicador Central
    $html .= '<span class="pag-indicador">';
    $html .= 'Página <strong>' . $paginaActual . '</strong> de <strong>' . $totalPaginas . '</strong>';
    $html .= '</span>';

    // Botón Siguiente (NEXT →)
    if ($paginaActual < $totalPaginas) {
        $urlNext = htmlspecialchars($construirUrl($paginaActual + 1), ENT_QUOTES, 'UTF-8');
        $html .= '<a href="' . $urlNext . '" class="pag-btn pag-btn-next" rel="next" aria-label="Página siguiente">';
        $html .= '<span>NEXT</span>';
        $html .= '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>';
        $html .= '</a>';
    } else {
        $html .= '<span class="pag-btn pag-btn-next disabled" aria-disabled="true">';
        $html .= '<span>NEXT</span>';
        $html .= '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>';
        $html .= '</span>';
    }

    $html .= '</nav>';
    return $html;
}

