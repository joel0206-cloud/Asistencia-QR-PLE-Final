<?php
/**
 * Configuraciones Declarativas de Navegación por Rol — Menú Global Centralizado RBAC
 * ASISTENCIA QR
 *
 * Roles verificados en base de datos (`roles`):
 * - 1: Coordinador
 * - 2: Docente
 * - 3: Alumno (Portal estudiantil en estudiante/, navegación horizontal propia)
 * - 4: Jefatura (Preparado y desacoplado, sin enlaces ficticios ni permisos por defecto)
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

if (!defined('MENU_ROL_COORDINADOR')) {
    define('MENU_ROL_COORDINADOR', 1);
}
if (!defined('MENU_ROL_DOCENTE')) {
    define('MENU_ROL_DOCENTE', 2);
}
if (!defined('MENU_ROL_ALUMNO')) {
    define('MENU_ROL_ALUMNO', 3);
}
if (!defined('MENU_ROL_JEFATURA')) {
    define('MENU_ROL_JEFATURA', 4);
}

if (!function_exists('menuGlobalObtenerIconoSvg')) {
    /**
     * Devuelve el fragmento SVG oficial correspondiente a cada icono del sistema.
     * Conserva exactamente los trazos originales de Coordinador y Docente.
     */
    function menuGlobalObtenerIconoSvg(string $claveIcono): string
    {
        $iconos = [
            'brand_grid' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<rect x="3" y="3" width="7" height="7"></rect>'
                . '<rect x="14" y="3" width="7" height="7"></rect>'
                . '<rect x="14" y="14" width="7" height="7"></rect>'
                . '<rect x="3" y="14" width="7" height="7"></rect>'
                . '</svg>',

            'close_x' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<line x1="18" y1="6" x2="6" y2="18"></line>'
                . '<line x1="6" y1="6" x2="18" y2="18"></line>'
                . '</svg>',

            'inicio' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>'
                . '<polyline points="9 22 9 12 15 12 15 22"></polyline>'
                . '</svg>',

            'docentes' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>'
                . '<circle cx="9" cy="7" r="4"></circle>'
                . '<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>'
                . '<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>'
                . '</svg>',

            'asignaciones' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>'
                . '<path d="M20 9.5v5"></path>'
                . '<circle cx="12" cy="11.5" r="3.5"></circle>'
                . '<path d="M4 22v-1.5c0-3 2.5-4.5 5.5-5.5l2.5 2.5 2.5-2.5c3 1 5.5 2.5 5.5 5.5v1.5"></path>'
                . '</svg>',

            'usuario' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>'
                . '<circle cx="12" cy="7" r="4"></circle>'
                . '</svg>',

            'carreras' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>'
                . '<path d="M6 12v5c3 3 9 3 12 0v-5"></path>'
                . '</svg>',

            'niveles' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>'
                . '<path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>'
                . '</svg>',

            'grupos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M17 21v-2a4 4 0 0 0-3-3.87"></path>'
                . '<path d="M9 21v-2a4 4 0 0 1 3-3.87"></path>'
                . '<rect x="3" y="4" width="18" height="12" rx="2"></rect>'
                . '<line x1="8" y1="10" x2="16" y2="10"></line>'
                . '</svg>',

            'periodos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>'
                . '<line x1="16" y1="2" x2="16" y2="6"></line>'
                . '<line x1="8" y1="2" x2="8" y2="6"></line>'
                . '<line x1="3" y1="10" x2="21" y2="10"></line>'
                . '</svg>',

            'historial_coordinador' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="10"></circle>'
                . '<polyline points="12 6 12 12 14 14"></polyline>'
                . '<path d="M3.05 11a9 9 0 0 1 .5-2m17.4 0a9 9 0 0 1 .5 2"></path>'
                . '</svg>',

            'historial_docente' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="10"></circle>'
                . '<polyline points="12 6 12 12 16 14"></polyline>'
                . '</svg>',

            'asistencia' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<polyline points="9 11 12 14 22 4"></polyline>'
                . '<path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>'
                . '</svg>',

            'reportes' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<line x1="18" y1="20" x2="18" y2="10"></line>'
                . '<line x1="12" y1="20" x2="12" y2="4"></line>'
                . '<line x1="6" y1="20" x2="6" y2="14"></line>'
                . '</svg>',

            'configuracion' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="3"></circle>'
                . '<path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>'
                . '</svg>',

            'logout' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>'
                . '<polyline points="16 17 21 12 16 7"></polyline>'
                . '<line x1="21" y1="12" x2="9" y2="12"></line>'
                . '</svg>',

            'sol' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                . '<circle cx="12" cy="12" r="5"></circle>'
                . '<line x1="12" y1="1" x2="12" y2="3"></line>'
                . '<line x1="12" y1="21" x2="12" y2="23"></line>'
                . '<line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>'
                . '<line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>'
                . '<line x1="1" y1="12" x2="3" y2="12"></line>'
                . '<line x1="21" y1="12" x2="23" y2="12"></line>'
                . '<line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>'
                . '<line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>'
                . '</svg>',

            'luna' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                . '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>'
                . '</svg>',

            'check' => '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">'
                . '<polyline points="20 6 9 17 4 12"></polyline>'
                . '</svg>',

            'escudo' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>'
                . '</svg>',

            'candado' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
                . '<rect x="4" y="10" width="16" height="11" rx="2"></rect>'
                . '<path d="M8 10V7a4 4 0 0 1 8 0v3"></path>'
                . '<circle cx="12" cy="15.5" r="1"></circle>'
                . '</svg>',

            'chevron_right' => '<svg class="ajustes-seguridad-arrow" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
                . '<polyline points="9 18 15 12 9 6"></polyline>'
                . '</svg>',
        ];

        return $iconos[$claveIcono] ?? '';
    }
}

if (!function_exists('menuGlobalObtenerCatalogoRoles')) {
    /**
     * Devuelve la matriz completa de configuración declarativa para los 4 roles del sistema.
     *
     * @return array<int, array<string, mixed>>
     */
    function menuGlobalObtenerCatalogoRoles(): array
    {
        return [
            // =========================================================================
            // ROL 1: COORDINADOR
            // =========================================================================
            MENU_ROL_COORDINADOR => [
                'id_rol'                  => MENU_ROL_COORDINADOR,
                'nombre_rol'              => 'Coordinador',
                'habilitado'              => true,
                'modo_layout'             => 'sidebar',
                'clase_rol'               => 'sidebar--role-coordinador',
                'aria_label_aside'        => 'Navegación principal del coordinador',
                'aria_label_nav'          => 'Navegación principal',
                'marca_titulo'            => 'Asistencia QR',
                'marca_subtitulo'         => 'Coordinación de Inglés',
                'cookie_colapsado'        => 'asistencia_qr_sidebar_collapsed',
                'mostrar_perfil_sidebar'  => false, // El Coordinador muestra su perfil en .top-header, no en sidebar
                'clase_perfil_sidebar'    => '',
                'nombre_fallback'         => 'Coordinador',
                'iniciales_fallback'      => 'CO',
                'uid_fallback_tema'       => 'coord',
                'ruta_logout'             => 'config/logout.php',
                'etiqueta_logout'         => 'Cerrar Sesión',
                'tooltip_logout'          => 'Cerrar Sesión',
                'modal_ajustes'           => [
                    'habilitado'                => true,
                    'subtitulo'                 => 'Personaliza la apariencia visual de tu panel de coordinación',
                    'id_label_grupo'            => 'labelGrupoTemaCoord',
                    'descripcion_tema'          => 'Elige entre el tema Claro y el tema Oscuro conservando el acento rosa institucional del Coordinador.',
                    'sub_claro'                 => 'Predeterminado luminoso con acento rosa',
                    'sub_oscuro'                => 'Superficies oscuras con acento rosa',
                    'nota_cuenta_rol'           => 'Coordinador',
                    'enlace_cambiar_contrasena' => 'coordinador/CambiarContrasena.php',
                ],
                'grupos_navegacion'       => [
                    [
                        'titulo_grupo' => 'Navegación',
                        'items'        => [
                            [
                                'id'                   => 'coord_inicio',
                                'etiqueta'             => 'Panel Principal',
                                'ruta'                 => 'coordinador/PanelCoordinador.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('inicio'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'inicio',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Panel Principal',
                                'aria_current_paginas' => ['PanelCoordinador.php'],
                            ],
                            [
                                'id'                   => 'coord_carreras',
                                'etiqueta'             => 'Gestión de Carreras',
                                'ruta'                 => 'coordinador/carreras/Index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('carreras'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'carreras',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Gestión de Carreras',
                                'aria_current_paginas' => ['Index.php'],
                            ],
                            [
                                'id'                   => 'coord_periodos',
                                'etiqueta'             => 'Periodos Escolares',
                                'ruta'                 => 'coordinador/periodos/Index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('periodos'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'periodos',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Periodos Escolares',
                                'aria_current_paginas' => ['Index.php'],
                            ],
                            [
                                'id'                   => 'coord_docentes',
                                'etiqueta'             => 'Gestión de Docentes',
                                'ruta'                 => 'coordinador/docentes/AltaDocentes.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('docentes'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'docentes',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Gestión de Docentes',
                                'aria_current_paginas' => ['AltaDocentes.php'],
                            ],
                            [
                                'id'                   => 'coord_asignaciones',
                                'etiqueta'             => 'Asignaciones Académicas',
                                'ruta'                 => 'coordinador/docentes/AltaDocentes.php?tab=asignaciones#asignaciones',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('asignaciones'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'asignaciones',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Asignaciones Académicas',
                                'aria_current_paginas' => ['AltaDocentes.php', 'Index.php'],
                            ],
                            [
                                'id'                   => 'coord_niveles',
                                'etiqueta'             => 'Gestión de Niveles',
                                'ruta'                 => 'coordinador/niveles/Index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('niveles'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'niveles',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Gestión de Niveles',
                                'aria_current_paginas' => ['Index.php', 'AltaNiveles.php'],
                            ],
                            [
                                'id'                   => 'coord_grupos',
                                'etiqueta'             => 'Gestión de Grupos',
                                'ruta'                 => 'coordinador/niveles/Index.php?tab=grupos#grupos',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('grupos'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'grupos',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Gestión de Grupos',
                                'aria_current_paginas' => ['Index.php', 'AltaGrupos.php'],
                            ],
                            [
                                'id'                   => 'coord_alumnos',
                                'etiqueta'             => 'Alumnos',
                                'ruta'                 => 'coordinador/alumnos/Index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('usuario'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'alumnos',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Alumnos',
                                'aria_current_paginas' => ['Index.php'],
                            ],
                            [
                                'id'                   => 'coord_historial',
                                'etiqueta'             => 'Historial y Métricas',
                                'ruta'                 => 'coordinador/historial/Index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('historial_coordinador'),
                                'rol'                  => MENU_ROL_COORDINADOR,
                                'seccion'              => 'historial',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Historial y Métricas',
                                'aria_current_paginas' => ['Index.php', 'Detalle.php', 'DetalleSesion.php'],
                            ],
                            [
                                'id'        => 'coord_asistencias',
                                'etiqueta'  => 'Control de Asistencias',
                                'ruta'      => '#',
                                'icono_svg' => menuGlobalObtenerIconoSvg('asistencia'),
                                'rol'       => MENU_ROL_COORDINADOR,
                                'seccion'   => 'asistencias',
                                'tipo'      => 'link_pendiente',
                                'estado'    => 'pendiente',
                                'badge'     => 'Pendiente',
                                'tooltip'   => 'Control de Asistencias',
                            ],
                        ],
                    ],
                    [
                        'titulo_grupo' => 'Sistema',
                        'items'        => [
                            [
                                'id'        => 'coord_ajustes',
                                'etiqueta'  => 'Ajustes Generales',
                                'ruta'      => '#ajustes-generales',
                                'icono_svg' => menuGlobalObtenerIconoSvg('configuracion'),
                                'rol'       => MENU_ROL_COORDINADOR,
                                'seccion'   => 'configuracion',
                                'tipo'      => 'link_modal_ajustes',
                                'estado'    => 'activo',
                                'tooltip'   => 'Ajustes Generales',
                            ],
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // ROL 2: DOCENTE
            // =========================================================================
            MENU_ROL_DOCENTE => [
                'id_rol'                  => MENU_ROL_DOCENTE,
                'nombre_rol'              => 'Docente',
                'habilitado'              => true,
                'modo_layout'             => 'sidebar',
                'clase_rol'               => 'sidebar--role-docente',
                'aria_label_aside'        => 'Navegación principal del docente',
                'aria_label_nav'          => 'Navegación principal',
                'marca_titulo'            => 'Asistencia QR',
                'marca_subtitulo'         => 'Portal Docente',
                'cookie_colapsado'        => 'asistencia_qr_docente_sidebar_colapsado',
                'mostrar_perfil_sidebar'  => true, // El Docente muestra su tarjeta .teacher-profile en el sidebar
                'clase_perfil_sidebar'    => 'teacher-profile',
                'nombre_fallback'         => 'Docente',
                'iniciales_fallback'      => 'DC',
                'uid_fallback_tema'       => 'docente',
                'ruta_logout'             => 'config/logout.php',
                'etiqueta_logout'         => 'Cerrar sesión',
                'tooltip_logout'          => 'Cerrar sesión',
                'modal_ajustes'           => [
                    'habilitado'                => true,
                    'subtitulo'                 => 'Personaliza la apariencia visual de tu portal docente',
                    'id_label_grupo'            => 'labelGrupoTemaDocente',
                    'descripcion_tema'          => 'Elige entre el tema Claro y el tema Oscuro conservando el acento verde institucional del Docente.',
                    'sub_claro'                 => 'Predeterminado luminoso con acento verde',
                    'sub_oscuro'                => 'Superficies oscuras con acento verde',
                    'nota_cuenta_rol'           => 'Docente',
                    'enlace_cambiar_contrasena' => null,
                ],
                'grupos_navegacion'       => [
                    [
                        'titulo_grupo' => 'Mi espacio',
                        'items'        => [
                            [
                                'id'        => 'doc_inicio',
                                'etiqueta'  => 'Inicio',
                                'ruta'      => 'docentes/panel_docente.php',
                                'icono_svg' => menuGlobalObtenerIconoSvg('inicio'),
                                'rol'       => MENU_ROL_DOCENTE,
                                'seccion'   => 'inicio',
                                'tipo'      => 'link',
                                'estado'    => 'activo',
                                'tooltip'   => 'Inicio',
                            ],
                            [
                                'id'                   => 'doc_grupos',
                                'etiqueta'             => 'Mis grupos',
                                'ruta'                 => 'docentes/grupos/Index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('grupos'),
                                'rol'                  => MENU_ROL_DOCENTE,
                                'seccion'              => 'grupos',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Mis grupos',
                                'aria_current_paginas' => ['Index.php', 'MisGrupos.php'], // Excluye DetalleGrupo.php de aria-current
                            ],
                            [
                                'id'         => 'doc_asistencia',
                                'etiqueta'   => 'Pasar asistencia',
                                'ruta'       => 'docentes/grupos/Index.php?tab=asistencia',
                                'icono_svg'  => menuGlobalObtenerIconoSvg('asistencia'),
                                'rol'        => MENU_ROL_DOCENTE,
                                'seccion'    => 'asistencia',
                                'tipo'       => 'link',
                                'estado'     => 'activo',
                                'tooltip'    => 'Pasar asistencia',
                                'aria_label' => 'Pasar asistencia',
                            ],
                            [
                                'id'         => 'doc_historial',
                                'etiqueta'   => 'Historial',
                                'ruta'       => 'docentes/historial/Index.php?tab=clases',
                                'icono_svg'  => menuGlobalObtenerIconoSvg('historial_docente'),
                                'rol'        => MENU_ROL_DOCENTE,
                                'seccion'    => 'historial',
                                'tipo'       => 'link',
                                'estado'     => 'activo',
                                'tooltip'    => 'Historial',
                                'aria_label' => 'Historial de asistencias',
                            ],
                            [
                                'id'         => 'doc_reportes',
                                'etiqueta'   => 'Reportes',
                                'ruta'       => 'docentes/historial/Index.php?tab=reportes',
                                'icono_svg'  => menuGlobalObtenerIconoSvg('reportes'),
                                'rol'        => MENU_ROL_DOCENTE,
                                'seccion'    => 'reportes',
                                'tipo'       => 'link',
                                'estado'     => 'activo',
                                'tooltip'    => 'Reportes académicos',
                                'aria_label' => 'Reportes académicos por grupo',
                            ],
                            [
                                'id'        => 'doc_perfil',
                                'etiqueta'  => 'Perfil',
                                'ruta'      => 'docentes/perfil/Index.php',
                                'icono_svg' => menuGlobalObtenerIconoSvg('usuario'),
                                'rol'       => MENU_ROL_DOCENTE,
                                'seccion'   => 'perfil',
                                'tipo'      => 'link',
                                'estado'    => 'activo',
                                'tooltip'   => 'Mi perfil',
                            ],
                        ],
                    ],
                    [
                        'titulo_grupo' => 'Plataforma PLE',
                        'items'        => [
                            [
                                'id'                   => 'doc_ple_cursos',
                                'etiqueta'             => 'Mis Cursos (PLE)',
                                'ruta'                 => 'ple_frontend/docente/index.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('niveles'),
                                'rol'                  => MENU_ROL_DOCENTE,
                                'seccion'              => 'ple_cursos',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Mis Cursos (PLE)',
                                'aria_label'           => 'Mis Cursos de la Plataforma de Lenguas Extranjeras (PLE)',
                                'aria_current_paginas' => ['index.php'],
                            ],
                            [
                                'id'                   => 'doc_ple_calificaciones',
                                'etiqueta'             => 'Calificaciones (PLE)',
                                'ruta'                 => 'ple_frontend/docente/lista_calificaciones.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('reportes'),
                                'rol'                  => MENU_ROL_DOCENTE,
                                'seccion'              => 'ple_calificaciones',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Calificaciones (PLE)',
                                'aria_label'           => 'Actas y Calificaciones de la Plataforma de Lenguas Extranjeras (PLE)',
                                'aria_current_paginas' => ['lista_calificaciones.php'],
                            ],
                            [
                                'id'                   => 'doc_ple_historial',
                                'etiqueta'             => 'Historial (PLE)',
                                'ruta'                 => 'ple_frontend/docente/historial.php',
                                'icono_svg'            => menuGlobalObtenerIconoSvg('historial_docente'),
                                'rol'                  => MENU_ROL_DOCENTE,
                                'seccion'              => 'ple_historial',
                                'tipo'                 => 'link',
                                'estado'               => 'activo',
                                'tooltip'              => 'Historial (PLE)',
                                'aria_label'           => 'Historial de cursos finalizados de la Plataforma de Lenguas Extranjeras (PLE)',
                                'aria_current_paginas' => ['historial.php'],
                            ],
                        ],
                    ],
                    [
                        'titulo_grupo' => 'Sistema',
                        'items'        => [
                            [
                                'id'        => 'doc_ajustes',
                                'etiqueta'  => 'Ajustes Generales',
                                'ruta'      => '',
                                'icono_svg' => menuGlobalObtenerIconoSvg('configuracion'),
                                'rol'       => MENU_ROL_DOCENTE,
                                'seccion'   => 'configuracion',
                                'tipo'      => 'button_modal_ajustes',
                                'estado'    => 'activo',
                                'tooltip'   => 'Ajustes Generales',
                            ],
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // ROL 3: ALUMNO (Extensibilidad preparada, mantiene su navegación horizontal en estudiante/)
            // =========================================================================
            MENU_ROL_ALUMNO => [
                'id_rol'                  => MENU_ROL_ALUMNO,
                'nombre_rol'              => 'Alumno',
                'habilitado'              => false, // No reemplaza ni interfiere con estudiante/menu.php
                'modo_layout'             => 'top-nav-delegado',
                'componente_delegado'     => 'estudiante/menu.php',
                'clase_rol'               => 'student-nav',
                'aria_label_nav'          => 'Navegación del portal estudiantil',
                'grupos_navegacion'       => [],
            ],

            // =========================================================================
            // ROL 4: JEFATURA (Estructura desacoplada para futura integración, sin permisos ni rutas ficticias)
            // =========================================================================
            MENU_ROL_JEFATURA => [
                'id_rol'                  => MENU_ROL_JEFATURA,
                'nombre_rol'              => 'Jefatura',
                'habilitado'              => false, // Deshabilitado hasta que se autorice e implemente el portal jefatura/
                'modo_layout'             => 'sidebar',
                'clase_rol'               => 'sidebar--role-jefatura',
                'aria_label_aside'        => 'Navegación principal de jefatura',
                'aria_label_nav'          => 'Navegación principal',
                'marca_titulo'            => 'Asistencia QR',
                'marca_subtitulo'         => 'Jefatura de Carrera',
                'cookie_colapsado'        => 'asistencia_qr_jefatura_sidebar_colapsado',
                'mostrar_perfil_sidebar'  => true,
                'clase_perfil_sidebar'    => 'teacher-profile',
                'nombre_fallback'         => 'Jefatura',
                'iniciales_fallback'      => 'JF',
                'uid_fallback_tema'       => 'jefatura',
                'ruta_logout'             => 'config/logout.php',
                'etiqueta_logout'         => 'Cerrar sesión',
                'tooltip_logout'          => 'Cerrar sesión',
                'modal_ajustes'           => [
                    'habilitado' => false,
                ],
                'grupos_navegacion'       => [],
            ],
        ];
    }
}

if (!function_exists('menuGlobalObtenerConfiguracionRol')) {
    /**
     * Obtiene la configuración normalizada para un rol específico si está registrado.
     *
     * @return array<string, mixed>|null
     */
    function menuGlobalObtenerConfiguracionRol(int $idRol): ?array
    {
        $catalogo = menuGlobalObtenerCatalogoRoles();
        if (!isset($catalogo[$idRol]) || !is_array($catalogo[$idRol])) {
            return null;
        }

        $config = $catalogo[$idRol];
        if (!empty($config['grupos_navegacion']) && is_array($config['grupos_navegacion'])) {
            foreach ($config['grupos_navegacion'] as $gIdx => $grupo) {
                $itemsNormalizados = [];
                if (isset($grupo['items']) && is_array($grupo['items'])) {
                    foreach ($grupo['items'] as $item) {
                        if (is_array($item)) {
                            $normalizado = menuGlobalNormalizarItem($item, $idRol);
                            // Garantizar que ningún ítem de otro rol se filtre
                            if ((int) $normalizado['rol'] === $idRol) {
                                $itemsNormalizados[] = $normalizado;
                            }
                        }
                    }
                }
                $config['grupos_navegacion'][$gIdx]['items'] = $itemsNormalizados;
            }
        }

        return $config;
    }
}
