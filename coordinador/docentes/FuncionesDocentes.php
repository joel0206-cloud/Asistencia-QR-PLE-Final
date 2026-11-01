<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: FuncionesDocentes.php
 * Responsabilidad: Constantes, validaciones y funciones auxiliares del módulo de docentes.
 */

declare(strict_types=1);

if (!defined('ID_ROL_DOCENTE')) {
    define('ID_ROL_DOCENTE', 2);
}
if (!defined('NOMBRE_ROL_DOCENTE')) {
    define('NOMBRE_ROL_DOCENTE', 'Docente');
}
if (!defined('CSRF_CLAVE_ALTA')) {
    define('CSRF_CLAVE_ALTA', 'csrf_alta_docente');
}

/** Escapa texto para salida HTML. */
if (!function_exists('e')) {
    function e(?string $valor): string
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/** Lee un campo de $_POST garantizando que sea una cadena. */
if (!function_exists('campoPost')) {
    function campoPost(string $clave, string $predeterminado = ''): string
    {
        $valor = $_POST[$clave] ?? $predeterminado;
        return is_string($valor) ? $valor : $predeterminado;
    }
}

/**
 * Devuelve el mensaje de validación del número de docente o null si es válido.
 */
if (!function_exists('obtenerErrorNumeroDocente')) {
    function obtenerErrorNumeroDocente(string $numeroDocente): ?string
    {
        $longitud = mb_strlen($numeroDocente, 'UTF-8');
        if ($numeroDocente === '' || $longitud < 3 || $longitud > 30) {
            return 'El número de docente debe tener entre 3 y 30 caracteres.';
        }

        if (preg_match('/^[A-Z0-9_-]+$/', $numeroDocente) !== 1) {
            return 'Use solo letras sin acento, números, guion (-) o guion bajo (_).';
        }

        return null;
    }
}

/** Recorta extremos y colapsa espacios internos repetidos. */
if (!function_exists('limpiarTexto')) {
    function limpiarTexto(string $valor): string
    {
        return (string) preg_replace('/\s+/u', ' ', trim($valor));
    }
}

/** Valida nombres y apellidos (letras Unicode, espacios, apóstrofo, punto y guion). */
if (!function_exists('textoPersonaValido')) {
    function textoPersonaValido(string $valor, int $min = 2, int $max = 80): bool
    {
        $longitud = mb_strlen($valor, 'UTF-8');
        return $longitud >= $min
            && $longitud <= $max
            && preg_match("/^\\p{L}[\\p{L}\\p{M}' .-]*$/u", $valor) === 1;
    }
}

/**
 * Valida número de teléfono o celular: exactamente 10 dígitos, sin código de país +52.
 */
if (!function_exists('validarTelefono')) {
    function validarTelefono(string $valor): bool
    {
        $limpio = trim($valor);
        if (str_starts_with($limpio, '+')) {
            return false;
        }
        if (preg_match('/^[0-9 \(\)\-]+$/', $limpio) !== 1) {
            return false;
        }
        $digitos = preg_replace('/\D+/', '', $limpio) ?? '';
        return strlen($digitos) === 10;
    }
}

/**
 * Formatea un teléfono de 10 dígitos al estándar visual XXX XXX XXXX.
 */
if (!function_exists('formatearTelefonoDocente')) {
    function formatearTelefonoDocente(string $valor): string
    {
        $digitos = preg_replace('/\D+/', '', $valor) ?? '';
        if (strlen($digitos) === 10) {
            return substr($digitos, 0, 3) . ' ' . substr($digitos, 3, 3) . ' ' . substr($digitos, 6, 4);
        }
        return trim($valor);
    }
}

/**
 * Genera una contraseña provisional segura con random_int().
 */
if (!function_exists('generarContrasenaProvisional')) {
    function generarContrasenaProvisional(int $longitud = 12): string
    {
        $grupos = [
            'ABCDEFGHJKLMNPQRSTUVWXYZ',
            'abcdefghijkmnpqrstuvwxyz',
            '23456789',
            '!@#$%*?-_',
        ];

        $caracteres = [];
        foreach ($grupos as $grupo) {
            $caracteres[] = $grupo[random_int(0, strlen($grupo) - 1)];
        }

        $todos = implode('', $grupos);
        while (count($caracteres) < $longitud) {
            $caracteres[] = $todos[random_int(0, strlen($todos) - 1)];
        }

        for ($i = count($caracteres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
        }

        return implode('', $caracteres);
    }
}

/**
 * Retorna el atributo aria-invalid si existe error en el campo.
 */
if (!function_exists('estadoCampo')) {
    function estadoCampo(array $errores, string $campo): string
    {
        return isset($errores[$campo]) ? ' aria-invalid="true"' : '';
    }
}
