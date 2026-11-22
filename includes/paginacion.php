<?php
/**
 * ASISTENCIA QR - Componente Compartido de Paginación Condicional
 * Archivo: includes/paginacion.php
 * Responsabilidad: Cálculo estandarizado de páginas, límites SQL (15 registros) y renderizado
 *                  del componente visual con diseño tipo cápsula "← PREV" / "NEXT →".
 */

declare(strict_types=1);

const REGISTROS_POR_PAGINA_DEFAULT = 5;

/**
 * Calcula los números de página a mostrar con elipsis (...) estilo institucional.
 * Ejemplo para 18 páginas en la página 7: [1, '...', 6, 7, 8, '...', 18]
 *
 * @param int $paginaActual
 * @param int $totalPaginas
 * @param int $delta Rango de páginas adyacentes a mostrar (por defecto 1).
 * @return array<int|string>
 */
function obtenerRangoPaginasPaginacion(int $paginaActual, int $totalPaginas, int $delta = 1): array {
    if ($totalPaginas <= 7) {
        return range(1, $totalPaginas);
    }

    $inicio = max(2, $paginaActual - $delta);
    $fin    = min($totalPaginas - 1, $paginaActual + $delta);

    if ($paginaActual <= 3) {
        $inicio = 2;
        $fin    = min(4 + $delta, $totalPaginas - 1);
    } elseif ($paginaActual >= $totalPaginas - 2) {
        $inicio = max(2, $totalPaginas - 3 - $delta);
        $fin    = $totalPaginas - 1;
    }

    $paginas = [1];

    if ($inicio > 2) {
        $paginas[] = '...';
    }

    for ($i = $inicio; $i <= $fin; $i++) {
        $paginas[] = $i;
    }

    if ($fin < $totalPaginas - 1) {
        $paginas[] = '...';
    }

    $paginas[] = $totalPaginas;

    return $paginas;
}

/**
 * Calcula los valores canónicos de paginación asegurando que la página esté dentro de los límites válidos.
 *
 * @param int $totalRegistros Total de registros encontrados según los filtros actuales.
 * @param int $paginaSolicitada Número de página solicitada por GET o URL.
 * @param int $porPagina Límite de registros por página (por defecto 5).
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
 * Implementa el diseño tipo cápsula con navegación "< Anterior", números de página con elipsis y "Siguiente >".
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
        return $query !== '' ? '?' . $query : '?';
    };

    $html = '<nav class="paginacion-tabla" aria-label="Navegación de páginas">';
    $html .= '<div class="paginacion-capsula">';

    // Botón Anterior (< Anterior)
    if ($paginaActual > 1) {
        $urlPrev = htmlspecialchars($construirUrl($paginaActual - 1), ENT_QUOTES, 'UTF-8');
        $html .= '<a href="' . $urlPrev . '" class="pag-btn pag-btn-prev" rel="prev" aria-label="Página anterior">';
        $html .= '<span class="pag-flecha">&lt;</span> <span class="pag-texto">Anterior</span>';
        $html .= '</a>';
    } else {
        $html .= '<span class="pag-btn pag-btn-prev disabled" aria-disabled="true">';
        $html .= '<span class="pag-flecha">&lt;</span> <span class="pag-texto">Anterior</span>';
        $html .= '</span>';
    }

    // Lista de números de página con elipsis
    $html .= '<div class="pag-numeros-lista">';
    $rangoPaginas = obtenerRangoPaginasPaginacion($paginaActual, $totalPaginas, 1);

    foreach ($rangoPaginas as $item) {
        if ($item === '...') {
            $html .= '<span class="pag-elipsis" aria-hidden="true">&hellip;</span>';
        } elseif ((int) $item === $paginaActual) {
            $html .= '<span class="pag-btn pag-numero activo" aria-current="page">' . $item . '</span>';
        } else {
            $urlNum = htmlspecialchars($construirUrl((int) $item), ENT_QUOTES, 'UTF-8');
            $html .= '<a href="' . $urlNum . '" class="pag-btn pag-numero" aria-label="Ir a página ' . $item . '">' . $item . '</a>';
        }
    }
    $html .= '</div>';

    // Botón Siguiente (Siguiente >)
    if ($paginaActual < $totalPaginas) {
        $urlNext = htmlspecialchars($construirUrl($paginaActual + 1), ENT_QUOTES, 'UTF-8');
        $html .= '<a href="' . $urlNext . '" class="pag-btn pag-btn-next" rel="next" aria-label="Página siguiente">';
        $html .= '<span class="pag-texto">Siguiente</span> <span class="pag-flecha">&gt;</span>';
        $html .= '</a>';
    } else {
        $html .= '<span class="pag-btn pag-btn-next disabled" aria-disabled="true">';
        $html .= '<span class="pag-texto">Siguiente</span> <span class="pag-flecha">&gt;</span>';
        $html .= '</span>';
    }

    $html .= '</div>';
    $html .= '</nav>';

    return $html;
}

