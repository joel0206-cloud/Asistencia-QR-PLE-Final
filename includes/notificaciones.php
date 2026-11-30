<?php
/**
 * ASISTENCIA QR - Sistema Central de Notificaciones y Mensajes Flash (PRG)
 * Archivo: includes/notificaciones.php
 * Responsabilidad: Gestión de notificaciones temporales en sesión con soporte para el patrón POST/Redirect/GET (PRG),
 *                  estandarización de mensajes y colores de acuerdo a las directrices de la aplicación.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

const CLAVE_MENSAJES_FLASH = 'asistencia_qr_flash_messages';

/**
 * Registra un mensaje flash en la sesión para ser consumido en la siguiente petición GET.
 *
 * @param string $tipo      Tipo visual: 'success' (verde), 'warning' (amarillo), 'danger' (rojo), 'info' (azul)
 * @param string $mensaje   Texto del mensaje (se escapará de forma segura en la renderización)
 * @param array  $detalles  Detalles adicionales u opciones (errores, sección, etc.)
 */
function agregarMensajeFlash(string $tipo, string $mensaje, array $detalles = []): void
{
    iniciarSesionSegura();

    if (!isset($_SESSION[CLAVE_MENSAJES_FLASH]) || !is_array($_SESSION[CLAVE_MENSAJES_FLASH])) {
        $_SESSION[CLAVE_MENSAJES_FLASH] = [];
    }

    $_SESSION[CLAVE_MENSAJES_FLASH][] = [
        'tipo'     => $tipo,
        'mensaje'  => $mensaje,
        'detalles' => $detalles,
    ];
}

/**
 * Obtiene y vacía todos los mensajes flash pendientes en la sesión (consumo único).
 *
 * @return array Lista de mensajes consumidos.
 */
function consumirMensajesFlash(): array
{
    iniciarSesionSegura();

    if (!isset($_SESSION[CLAVE_MENSAJES_FLASH]) || !is_array($_SESSION[CLAVE_MENSAJES_FLASH])) {
        return [];
    }

    $mensajes = $_SESSION[CLAVE_MENSAJES_FLASH];
    unset($_SESSION[CLAVE_MENSAJES_FLASH]);

    return $mensajes;
}

/**
 * Verifica si hay mensajes flash en cola.
 */
function hayMensajesFlash(): bool
{
    iniciarSesionSegura();
    return !empty($_SESSION[CLAVE_MENSAJES_FLASH]) && is_array($_SESSION[CLAVE_MENSAJES_FLASH]);
}

/**
 * Notificación: Creación Exitosa
 * Regla: Color verde.
 * Mensaje: "Se ha creado correctamente [tipo y nombre del registro]."
 */
function notificarCreacionExitosa(string $tipoRegistro, string $nombreRegistro, array $detalles = []): void
{
    $msg = "Se ha creado correctamente {$tipoRegistro} {$nombreRegistro}.";
    agregarMensajeFlash('success', $msg, $detalles);
}

/**
 * Notificación: Habilitación o Activación Exitosa
 * Regla: Color verde.
 * Clase: toast-success.
 * Mensaje: "Se ha activado correctamente [tipo y nombre del registro]."
 */
function notificarActivacionExitosa(string $tipoRegistro, string $nombreRegistro, array $detalles = []): void
{
    $msg = "Se ha activado correctamente {$tipoRegistro} {$nombreRegistro}.";
    agregarMensajeFlash('success', $msg, $detalles);
}

/**
 * Notificación: Actualización / Edición Exitosa
 * Regla: Color amarillo.
 * Mensaje: "Se ha actualizado correctamente [tipo y nombre del registro]."
 */
function notificarActualizacionExitosa(string $tipoRegistro, string $nombreRegistro, array $detalles = []): void
{
    $msg = "Se ha actualizado correctamente {$tipoRegistro} {$nombreRegistro}.";
    agregarMensajeFlash('warning', $msg, $detalles);
}

/**
 * Notificación: Finalización Exitosa
 * Regla: Color verde.
 * Clase: toast-success.
 * Mensaje: "Se ha finalizado correctamente [tipo y nombre del registro]."
 */
function notificarFinalizacionExitosa(string $tipoRegistro = '', string $nombreRegistro = '', array $detalles = []): void
{
    $sufijo = trim($tipoRegistro . ' ' . $nombreRegistro);
    $msg = $sufijo !== ''
        ? "Pase de lista finalizada ({$sufijo})."
        : "Pase de lista finalizada.";
    agregarMensajeFlash('success', $msg, $detalles);
}

/**
 * Notificación: Desactivación Exitosa
 * Regla: Color rojo.
 * Mensaje: "Se ha desactivado correctamente [tipo y nombre del registro]."
 */
function notificarDesactivacionExitosa(string $tipoRegistro, string $nombreRegistro, array $detalles = []): void
{
    $msg = "Se ha desactivado correctamente {$tipoRegistro} {$nombreRegistro}.";
    agregarMensajeFlash('danger', $msg, $detalles);
}

/**
 * Notificación: Eliminación Exitosa (si aplica)
 * Regla: Color rojo.
 * Mensaje: "Se ha eliminado correctamente [tipo y nombre del registro]."
 */
function notificarEliminacionExitosa(string $tipoRegistro, string $nombreRegistro, array $detalles = []): void
{
    $msg = "Se ha eliminado correctamente {$tipoRegistro} {$nombreRegistro}.";
    agregarMensajeFlash('danger', $msg, $detalles);
}

/**
 * Notificación: Error
 * Regla: Color rojo.
 * Mensaje explicativo sin trazas de BD ni código interno.
 */
function notificarError(string $mensaje, array $detalles = []): void
{
    agregarMensajeFlash('danger', $mensaje, $detalles);
}

/**
 * Ejecuta una redirección HTTP 303 (See Other) para completar el patrón PRG
 * y termina la ejecución inmediatamente.
 *
 * @param string $url URL de destino seguro.
 */
function redirigirPRG(string $url): void
{
    // Garantizar que la sesión se guarde antes de redirigir
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    if (!headers_sent()) {
        header('Location: ' . $url, true, 303);
    } else {
        echo "<script>window.location.replace(" . json_encode($url) . ");</script>";
    }
    exit;
}

/**
 * Renderiza el contenedor HTML flotante con los mensajes flash disponibles.
 * Diseñado con SVG accesibles, cierre manual y clases CSS semánticas.
 *
 * @return string HTML seguro del contenedor de notificaciones.
 */
function renderizarContenedorNotificaciones(): string
{
    $mensajes = consumirMensajesFlash();
    if (empty($mensajes)) {
        return '<div class="toast-container" id="globalToastContainer" aria-live="polite"></div>';
    }

    $html = '<div class="toast-container" id="globalToastContainer" aria-live="polite">' . "\n";

    foreach ($mensajes as $item) {
        $tipo = in_array($item['tipo'], ['success', 'warning', 'danger', 'info'], true) ? $item['tipo'] : 'info';
        $mensajeSeguro = htmlspecialchars((string) $item['mensaje'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Íconos SVG según tipo
        if ($tipo === 'success') {
            $svgIcono = '<svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>';
        } elseif ($tipo === 'warning') {
            $svgIcono = '<svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
        } elseif ($tipo === 'danger') {
            $svgIcono = '<svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>';
        } else {
            $svgIcono = '<svg width="20" height="20" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>';
        }

        $titulo = !empty($item['detalles']['titulo'])
            ? htmlspecialchars((string) $item['detalles']['titulo'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            : '';
        $textoFormateado = nl2br($mensajeSeguro);

        $html .= '    <div class="toast-popup toast-' . $tipo . ' show" role="alert">' . "\n";
        $html .= '        <div class="toast-popup-icon">' . $svgIcono . '</div>' . "\n";
        $html .= '        <div class="toast-popup-content">' . "\n";
        if ($titulo !== '') {
            $html .= '            <div class="toast-popup-title">' . $titulo . '</div>' . "\n";
        }
        $html .= '            <div class="toast-popup-text">' . $textoFormateado . '</div>' . "\n";
        $html .= '        </div>' . "\n";
        $html .= '        <button type="button" class="toast-popup-close" data-dismiss-alert aria-label="Cerrar mensaje">' . "\n";
        $html .= '            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>' . "\n";
        $html .= '        </button>' . "\n";
        $html .= '    </div>' . "\n";
    }

    $html .= '</div>' . "\n";
    return $html;
}
